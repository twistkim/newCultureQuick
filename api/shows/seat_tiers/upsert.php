<?php
/**
 * 좌석등급 업서트 API
 * METHOD: POST (application/json 또는 form)
 * IN:
 *   show_id (int, required)
 *   tiers (array, required):
 *     - tier_key (string, required; 예: vip/r/s)  // seat_tiers.id 로 저장
 *     - name (string, required)
 *     - price (int, >=0)
 *     - sort_order (int, default 0)
 *     - is_active (bool/int 0|1, default 1)
 *   prune_missing (0|1, optional)  // 1이면 전달하지 않은 tier_key들은 is_active=0 처리
 *   csrf_token (optional)
 * OUT: { ok, inserted, updated, pruned? , message? }
 */

require_once __DIR__ . '/../../../inc/_bootstrap.php';
require_once __DIR__ . '/../../../inc/auth.php';
require_once __DIR__ . '/../../../inc/helpers.php';
require_once __DIR__ . '/../../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 or 파트너(승인)
    if (is_admin()) {
        // ok
    } elseif (is_partner()) {
        require_partner();
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    // 입력 파싱(JSON 우선)
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    if (!empty($in['csrf_token'])) verify_csrf($in['csrf_token']);

    $show_id = (int)($in['show_id'] ?? 0);
    $tiers   = $in['tiers'] ?? [];
    $prune   = isset($in['prune_missing']) ? (int)$in['prune_missing'] : 0;

    if ($show_id <= 0 || !is_array($tiers) || empty($tiers)) {
        echo json_encode(['ok'=>false,'message'=>'show_id 또는 tiers가 올바르지 않습니다.']); exit;
    }

    // 공연 로드 + 소유권 확인 (파트너는 본인 공연만)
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

    // tiers 정규화/검증
    $norm = [];
    foreach ($tiers as $i => $t) {
        $tier_key  = strtolower(trim($t['tier_key'] ?? ''));
        $name      = trim($t['name'] ?? '');
        $price     = isset($t['price']) ? (int)$t['price'] : 0;
        $sort      = isset($t['sort_order']) ? (int)$t['sort_order'] : 0;
        $is_active = isset($t['is_active']) ? (int)!!$t['is_active'] : 1;

        if ($tier_key === '' || $name === '') {
            echo json_encode(['ok'=>false,'message'=>"tiers[$i]: tier_key와 name은 필수입니다."]); exit;
        }
        if (!preg_match('/^[a-z0-9_-]{1,32}$/', $tier_key)) {
            echo json_encode(['ok'=>false,'message'=>"tiers[$i]: tier_key 형식이 올바르지 않습니다. (영소문자/숫자/_/-, 최대32)"]); exit;
        }
        if ($price < 0) {
            echo json_encode(['ok'=>false,'message'=>"tiers[$i]: price는 0 이상이어야 합니다."]); exit;
        }

        $norm[$tier_key] = [
            'tier_key'  => $tier_key,
            'name'      => $name,
            'price'     => $price,
            'sort'      => $sort,
            'is_active' => $is_active,
        ];
    }

    if (count($norm) > 50) {
        echo json_encode(['ok'=>false,'message'=>'한 번에 50개를 초과하여 처리할 수 없습니다.']); exit;
    }

    // 현 등급 키 조회
    $curKeys = [];
    $qs = $pdo->prepare("SELECT id, name, price, sort_order, is_active FROM seat_tiers WHERE show_id=?");
    $qs->execute([$show_id]);
    while ($row = $qs->fetch()) {
        $curKeys[$row['id']] = $row;
    }

    $inserted = 0; $updated = 0; $pruned = 0;

    $pdo->beginTransaction();

    // UPSERT 루프
    foreach ($norm as $k => $v) {
        if (isset($curKeys[$k])) {
            // UPDATE
            $up = $pdo->prepare("UPDATE seat_tiers
                                 SET name=?, price=?, sort_order=?, is_active=?
                                 WHERE show_id=? AND id=?");
            $up->execute([$v['name'], $v['price'], $v['sort'], $v['is_active'], $show_id, $k]);
            $updated += $up->rowCount() ? 1 : 0;
        } else {
            // INSERT
            $ins = $pdo->prepare("INSERT INTO seat_tiers (id, show_id, name, price, sort_order, is_active)
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$k, $show_id, $v['name'], $v['price'], $v['sort'], $v['is_active']]);
            $inserted += 1;
        }
    }

    // prune_missing: 전달되지 않은 tier_key 비활성화
    if ($prune === 1) {
        if (!empty($curKeys)) {
            $keep = array_keys($norm); // 유지할 키
            $placeholders = implode(',', array_fill(0, count($keep), '?'));
            $params = $keep;
            array_unshift($params, $show_id);

            // keep에 없는 기존 키들 is_active=0
            $sql = "UPDATE seat_tiers SET is_active=0
                    WHERE show_id=? AND id NOT IN ($placeholders)";
            $up2 = $pdo->prepare($sql);
            $up2->execute($params);
            $pruned = $up2->rowCount();
        }
    }

    $pdo->commit();

    echo json_encode([
        'ok'       => true,
        'inserted' => $inserted,
        'updated'  => $updated,
        'pruned'   => $prune ? $pruned : 0,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}