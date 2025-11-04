<?php
/**
 * 대량 업로드 - 드라이런
 * METHOD: POST (multipart/form-data)
 * IN:
 *   show_id (int, required)
 *   seat_tiers (file, csv)      tier_key,tier_name,price,sort_order,is_active
 *   schedules  (file, csv)      starts_at,status,cutoff_general_minutes,cutoff_invite_time
 *   inventory  (file, csv)      starts_at,tier_key,capacity
 *   csrf_token (optional)
 * OUT:
 *   { ok, token, counts:{tiers,schedules,inventory}, errors:[] }
 * 설명: 검증만 수행하고 DB 반영은 하지 않음. payload를 임시 저장하고 token 발급.
 */
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 or 승인 파트너(본인 공연)
    if (is_admin()) {
        // ok
    } elseif (is_partner()) {
        require_partner();
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    if (!empty($_POST['csrf_token'])) verify_csrf($_POST['csrf_token']);

    $show_id = (int)($_POST['show_id'] ?? 0);
    if ($show_id <= 0) throw new InvalidArgumentException('show_id가 필요합니다.');

    // 쇼 소유권 확인 (파트너)
    $st = $pdo->prepare("SELECT id, partner_id FROM shows WHERE id=? LIMIT 1");
    $st->execute([$show_id]);
    $show = $st->fetch();
    if (!$show) throw new RuntimeException('공연을 찾을 수 없습니다.');

    if (!is_admin()) {
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $my_partner_id = (int)$sp->fetchColumn();
        if (!$my_partner_id || (int)$show['partner_id'] !== $my_partner_id) {
            throw new RuntimeException('본인 소유 공연만 업로드할 수 있습니다.');
        }
    }

    // CSV 파서
    function parse_csv_upload($field) {
        if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [];
        if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException("파일 업로드 실패: {$field}");

        $rows = [];
        if (($fh = fopen($_FILES[$field]['tmp_name'], 'r')) === false) {
            throw new RuntimeException("CSV 열기 실패: {$field}");
        }
        $header = null;
        while (($cols = fgetcsv($fh)) !== false) {
            if ($header === null) {
                // Header row: trim and strip BOM (avoid clobbering file handle)
                foreach ($cols as $i=>$__cell) {
                    $v = is_string($__cell) ? preg_replace('/^\xEF\xBB\xBF/', '', $__cell) : $__cell;
                    $cols[$i] = trim($v);
                }
                $header = $cols;
                continue;
            }
            if (count(array_filter($cols, fn($x)=>$x!==null && $x!=='') ) === 0) continue; // 빈 줄 스킵
            $row = [];
            foreach ($header as $i=>$key) {
                $row[trim($key)] = $cols[$i] ?? null;
            }
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

    $tiersCsv = parse_csv_upload('seat_tiers');
    $schCsv   = parse_csv_upload('schedules');
    $invCsv   = parse_csv_upload('inventory');

    $errors = [];

    // ---- Normalizers / helpers for tolerant parsing ----
    $STATUS_MAP = [
        'on_sale'=>'on_sale','onsale'=>'on_sale','open'=>'on_sale','sale'=>'on_sale',
        'sold_out'=>'sold_out','soldout'=>'sold_out',
        'closed'=>'closed','close'=>'closed'
    ];

    $stripBom = function($s){ return is_string($s) ? preg_replace('/^\xEF\xBB\xBF/', '', $s) : $s; };
    $normTier = function($k){ return strtolower(trim((string)$k)); };
    $toInt    = function($v){ return max(0, (int)preg_replace('/[^0-9]/','', (string)($v ?? '0'))); };
    $toBin    = function($v){ return in_array(strtolower(trim((string)$v)), ['1','y','yes','true'], true) ? 1 : 0; };
    $normStatus = function($s) use ($STATUS_MAP){ $k = strtolower(trim((string)$s)); return $STATUS_MAP[$k] ?? $k; };

    // Accepts: Y-m-d H:i[:s], Y/m/d H:i, Y.m.d H:i, or HTML5 local datetime `Y-m-dTH:i`
    $parseDt = function($s){
        $s = trim((string)$s);
        if ($s === '') return null;
        $s = preg_replace('/\s+/', ' ', $s);
        $fmts = ['Y-m-d H:i:s','Y-m-d H:i','Y/m/d H:i','Y.m.d H:i','Y-m-d\TH:i'];
        foreach ($fmts as $f) {
            $dt = DateTime::createFromFormat($f, $s);
            if ($dt) return $dt->format('Y-m-d H:i:00');
        }
        return null;
    };

    // TIME-only like HH:MM (or HH:MM:SS) → 'H:i:00'
    $parseTime = function($s){
        $s = trim((string)$s);
        if ($s === '') return null;
        if (preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?:[:][0-5][0-9])?$/', $s, $m)) {
            return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
        }
        return null;
    };

    // Accept HH:MM or full datetime → always return 'H:i:00'
    $toTimeFromAny = function($s) use ($parseTime, $parseDt) {
        $s = trim((string)$s);
        if ($s === '') return null;
        // First: try pure time
        $t = $parseTime($s);
        if ($t) return $t;
        // Fallback: try datetime then extract time part
        $dt = $parseDt($s);
        if ($dt) {
            $d = DateTime::createFromFormat('Y-m-d H:i:s', $dt);
            if ($d) return $d->format('H:i:00');
        }
        return null;
    };

    $norm = ['tiers'=>[], 'schedules'=>[], 'inventory'=>[]];

    // tiers 검증
    foreach ($tiersCsv as $i=>$r) {
        $tier_key  = $normTier($r['tier_key'] ?? '');
        $tier_name = trim((string)($r['tier_name'] ?? ''));
        $price     = $toInt($r['price'] ?? -1);
        $sort      = (int)($r['sort_order'] ?? 0);
        $is_active = $toBin($r['is_active'] ?? '1');

        if ($tier_key==='' || $tier_name==='') $errors[] = "seat_tiers[$i]: tier_key/tier_name 필요";
        if ($tier_key!=='' && !preg_match('/^[a-z0-9_-]{1,32}$/', $tier_key)) $errors[] = "seat_tiers[$i]: tier_key 형식 오류";

        $norm['tiers'][] = [
            'tier_key'=>$tier_key, 'name'=>$tier_name,
            'price'=>$price, 'sort_order'=>$sort, 'is_active'=>$is_active
        ];
    }

    // schedules 검증
    $statusAllow = ['on_sale','sold_out','closed'];
    foreach ($schCsv as $i=>$r) {
        $startsRaw = $stripBom($r['starts_at'] ?? '');
        $startsAt  = $parseDt($startsRaw);
        if (!$startsAt) { $errors[] = "schedules[$i]: starts_at 형식 오류"; continue; }

        $status = $normStatus($r['status'] ?? 'on_sale');
        if (!in_array($status, $statusAllow, true)) {
            $errors[] = "schedules[$i]: status 허용값 아님 (허용: on_sale/sold_out/closed)";
        }

        $cutmin = $toInt($r['cutoff_general_minutes'] ?? 60);
        $cutinvRaw = trim((string)($r['cutoff_invite_time'] ?? ''));
        $cutinv = null;
        if ($cutinvRaw !== '') {
            $t = $toTimeFromAny($cutinvRaw);
            if (!$t) { $errors[] = "schedules[$i]: cutoff_invite_time 형식 오류(HH:MM 또는 YYYY-MM-DD HH:MM)"; }
            else { $cutinv = $t; }
        }

        $norm['schedules'][] = [
            'starts_at' => $startsAt,
            'status'    => $status,
            'cutoff_general_minutes' => $cutmin,
            'cutoff_invite_time'     => $cutinv
        ];
    }

    // inventory 검증 (starts_at + tier_key + capacity)
    foreach ($invCsv as $i=>$r) {
        $startsAt = $parseDt($stripBom($r['starts_at'] ?? ''));
        if (!$startsAt) { $errors[] = "inventory[$i]: starts_at 형식 오류"; continue; }
        $tier = $normTier($r['tier_key'] ?? '');
        if ($tier==='') { $errors[] = "inventory[$i]: tier_key 필요"; continue; }
        if (!preg_match('/^[a-z0-9_-]{1,32}$/', $tier)) { $errors[] = "inventory[$i]: tier_key 형식 오류"; continue; }
        $cap = $toInt($r['capacity'] ?? -1);
        if ($cap < 0) { $errors[] = "inventory[$i]: capacity는 0 이상"; continue; }

        $norm['inventory'][] = [
            'starts_at'=>$startsAt,
            'tier_key'=>$tier,
            'capacity'=>$cap
        ];
    }

    if (count($norm['tiers'])===0 && count($norm['schedules'])===0 && count($norm['inventory'])===0) {
        $errors[] = '업로드된 CSV가 없습니다.';
    }

    // 결과 카운트
    $counts = [
        'tiers' => count($norm['tiers']),
        'schedules' => count($norm['schedules']),
        'inventory' => count($norm['inventory']),
    ];

    // 에러가 있으면 즉시 종료 (토큰/미리보기 생성하지 않음)
    if (!empty($errors)) {
        echo json_encode([
            'ok' => false,
            'errors' => $errors,
            'counts' => $counts,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 임시 저장용 테이블 준비
    $pdo->exec("CREATE TABLE IF NOT EXISTS bulk_jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        show_id INT NOT NULL,
        token VARCHAR(32) NOT NULL UNIQUE,
        payload_json MEDIUMTEXT NOT NULL,
        status ENUM('pending','used') NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL,
        expires_at DATETIME NULL,
        KEY idx_user_created (user_id, created_at),
        KEY idx_show_created (show_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 토큰 발급 및 payload 저장 (2시간 유효)
    $token = bin2hex(random_bytes(16));
    $payloadJson = json_encode($norm, JSON_UNESCAPED_UNICODE);
    $exp = (new DateTime('+2 hours', new DateTimeZone('Asia/Seoul')))->format('Y-m-d H:i:s');

    $ins = $pdo->prepare("INSERT INTO bulk_jobs(user_id, show_id, token, payload_json, status, created_at, expires_at)
                          VALUES (:uid, :sid, :tok, :json, 'pending', NOW(), :exp)");
    $ins->execute([
        ':uid'  => (int)user()['id'],
        ':sid'  => $show_id,
        ':tok'  => $token,
        ':json' => $payloadJson,
        ':exp'  => $exp,
    ]);

    // 성공 응답: 토큰 + 인라인 미리보기 데이터 동봉
    echo json_encode([
        'ok' => true,
        'token' => $token,
        'counts' => $counts,
        'data' => $norm,
    ], JSON_UNESCAPED_UNICODE);
    exit;
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}