<?php
/**
 * 회차 대량 업서트 API
 * METHOD: POST (application/json or form)
 * IN:
 *   show_id (int, required)
 *   schedules (array, required):
 *     - starts_at (datetime string, required)
 *     - status (on_sale/sold_out/closed, default 'on_sale')
 *     - cutoff_general_minutes (int, default 60)
 *     - cutoff_invite_time (HH:MM, optional)
 *   prune_missing (0|1, optional) → 1이면 전달되지 않은 회차는 status='closed'
 *   csrf_token (optional)
 * OUT: { ok, inserted, updated, pruned?, message? }
 */

require_once __DIR__ . '/../../../inc/_bootstrap.php';
require_once __DIR__ . '/../../../inc/auth.php';
require_once __DIR__ . '/../../../inc/helpers.php';
require_once __DIR__ . '/../../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 또는 승인 파트너(본인 공연)
    if (is_admin()) {
        // pass
    } elseif (is_partner()) {
        require_partner();
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    // 입력 파싱
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    if (!empty($in['csrf_token'])) verify_csrf($in['csrf_token']);

    $show_id = (int)($in['show_id'] ?? 0);
    $rows    = $in['schedules'] ?? [];
    $prune   = isset($in['prune_missing']) ? (int)$in['prune_missing'] : 0;

    if ($show_id <= 0 || !is_array($rows) || empty($rows)) {
        echo json_encode(['ok'=>false,'message'=>'show_id 또는 schedules가 올바르지 않습니다.']); exit;
    }

    // 공연 로드 + 소유권 확인
    $st = $pdo->prepare("SELECT id, partner_id FROM shows WHERE id=? LIMIT 1");
    $st->execute([$show_id]);
    $show = $st->fetch();
    if (!$show) { echo json_encode(['ok'=>false,'message'=>'공연을 찾을 수 없습니다.']); exit; }

    if (!is_admin()) {
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $my_partner_id = (int)$sp->fetchColumn();
        if (!$my_partner_id || (int)$show['partner_id'] !== $my_partner_id) {
            echo json_encode(['ok'=>false,'message'=>'본인 소유 공연만 수정할 수 있습니다.']); exit;
        }
    }

    // 유효성 검증
    $norm = [];
    foreach ($rows as $i => $r) {
        $starts_at = trim($r['starts_at'] ?? '');
        $status = trim($r['status'] ?? 'on_sale');
        $cutoff_general = isset($r['cutoff_general_minutes']) ? (int)$r['cutoff_general_minutes'] : 60;
        $cutoff_invite = trim($r['cutoff_invite_time'] ?? '');

        if ($starts_at === '') {
            echo json_encode(['ok'=>false,'message'=>"schedules[$i]: starts_at이 필요합니다."]); exit;
        }
        if (!in_array($status, ['on_sale','sold_out','closed'], true)) {
            echo json_encode(['ok'=>false,'message'=>"schedules[$i]: status 값이 올바르지 않습니다."]); exit;
        }

        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $starts_at);
        if (!$dt) $dt = DateTime::createFromFormat('Y-m-d\TH:i', $starts_at);
        if (!$dt) {
            echo json_encode(['ok'=>false,'message'=>"schedules[$i]: starts_at 형식이 올바르지 않습니다. (Y-m-d H:i:s)"]); exit;
        }

        $norm[] = [
            'starts_at' => $dt->format('Y-m-d H:i:s'),
            'status' => $status,
            'cutoff_general' => max(0, $cutoff_general),
            'cutoff_invite' => $cutoff_invite ?: null,
        ];
    }

    $pdo->beginTransaction();

    $inserted = 0; $updated = 0; $pruned = 0;

    // 기존 회차 조회
    $qExist = $pdo->prepare("SELECT id, starts_at FROM show_schedules WHERE show_id=?");
    $qExist->execute([$show_id]);
    $existing = [];
    while ($r = $qExist->fetch()) {
        $existing[$r['starts_at']] = $r['id'];
    }

    // UPSERT
    foreach ($norm as $r) {
        if (isset($existing[$r['starts_at']])) {
            // update
            $up = $pdo->prepare("UPDATE show_schedules
                                 SET status=?, cutoff_general_minutes=?, cutoff_invite_time=?
                                 WHERE show_id=? AND starts_at=?");
            $up->execute([$r['status'], $r['cutoff_general'], $r['cutoff_invite'], $show_id, $r['starts_at']]);
            $updated += $up->rowCount();
        } else {
            // insert
            $ins = $pdo->prepare("INSERT INTO show_schedules
                (show_id, starts_at, status, cutoff_general_minutes, cutoff_invite_time)
                VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$show_id, $r['starts_at'], $r['status'], $r['cutoff_general'], $r['cutoff_invite']]);
            $inserted++;
        }
    }

    // prune_missing: 전달되지 않은 회차를 closed로 변경
    if ($prune === 1 && !empty($existing)) {
        $keep = array_column($norm, 'starts_at');
        $ph = implode(',', array_fill(0, count($keep), '?'));
        $params = array_merge([$show_id], $keep);
        $sql = "UPDATE show_schedules SET status='closed' WHERE show_id=? AND starts_at NOT IN ($ph)";
        $pstmt = $pdo->prepare($sql);
        $pstmt->execute($params);
        $pruned = $pstmt->rowCount();
    }

    $pdo->commit();

    echo json_encode([
        'ok'=>true,
        'inserted'=>$inserted,
        'updated'=>$updated,
        'pruned'=>$pruned
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false, 'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}