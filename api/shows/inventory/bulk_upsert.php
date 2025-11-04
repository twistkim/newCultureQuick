<?php
/**
 * 재고(Inventory) 대량 업서트 API
 * METHOD: POST (application/json or form)
 *
 * IN:
 *   schedule_id (int, required)
 *   items (array, required unless prune_missing=1):
 *     - tier_key (string, required; seat_tiers.id 값, 예: vip/r/s)
 *     - capacity (int, >=0)
 *   prune_missing (0|1, optional)
 *     - 1이면 전달되지 않은 tier_key의 capacity를 0으로 낮추려고 시도
 *       (단, sold가 더 크면 capacity=sold 로 보정)
 *   csrf_token (optional)
 *
 * OUT: { ok, inserted, updated, adjusted, warnings[], message? }
 */

require_once __DIR__ . '/../../../inc/_bootstrap.php';
require_once __DIR__ . '/../../../inc/auth.php';
require_once __DIR__ . '/../../../inc/helpers.php';
require_once __DIR__ . '/../../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 또는 승인 파트너(본인 공연만)
    if (is_admin()) {
        // ok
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

    $schedule_id = (int)($in['schedule_id'] ?? 0);
    $rows        = $in['items'] ?? [];
    $prune       = isset($in['prune_missing']) ? (int)$in['prune_missing'] : 0;

    if ($schedule_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'schedule_id가 올바르지 않습니다.']); exit;
    }
    if ((!is_array($rows) || empty($rows)) && $prune !== 1) {
        echo json_encode(['ok'=>false,'message'=>'items가 비어있습니다.']); exit;
    }

    // 회차/쇼 로드
    $qs = $pdo->prepare("SELECT sc.id, sc.show_id, s.partner_id
                         FROM show_schedules sc
                         JOIN shows s ON s.id = sc.show_id
                         WHERE sc.id=? LIMIT 1");
    $qs->execute([$schedule_id]);
    $sch = $qs->fetch();
    if (!$sch) { echo json_encode(['ok'=>false,'message'=>'회차를 찾을 수 없습니다.']); exit; }

    // 소유권 확인(파트너)
    if (!is_admin()) {
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $my_partner_id = (int)$sp->fetchColumn();
        if (!$my_partner_id || (int)$sch['partner_id'] !== $my_partner_id) {
            echo json_encode(['ok'=>false,'message'=>'본인 소유 공연만 수정할 수 있습니다.']); exit;
        }
    }

    $show_id = (int)$sch['show_id'];

    // 좌석등급 맵 (tier_key => exists)
    $qt = $pdo->prepare("SELECT id, is_active FROM seat_tiers WHERE show_id=?");
    $qt->execute([$show_id]);
    $tierMap = [];
    while ($r = $qt->fetch()) {
        $tierMap[$r['id']] = (int)$r['is_active'];
    }
    if (empty($tierMap)) {
        echo json_encode(['ok'=>false,'message'=>'해당 공연에 좌석등급이 없습니다.']); exit;
    }

    // 요청 정규화/검증
    $norm = [];
    $warnings = [];
    if (is_array($rows)) {
        foreach ($rows as $i => $r) {
            $tier_key = strtolower(trim($r['tier_key'] ?? ''));
            $capacity = isset($r['capacity']) ? (int)$r['capacity'] : -1;

            if ($tier_key === '' || $capacity < 0) {
                echo json_encode(['ok'=>false,'message'=>"items[$i]: tier_key/capacity가 올바르지 않습니다."]); exit;
            }
            if (!isset($tierMap[$tier_key])) {
                echo json_encode(['ok'=>false,'message'=>"items[$i]: 존재하지 않는 좌석등급(tier_key={$tier_key})입니다."]); exit;
            }

            $norm[$tier_key] = $capacity;
        }
    }

    $pdo->beginTransaction();

    // 기존 인벤토리 조회 (모두 잠금)
    $qi = $pdo->prepare("SELECT seat_tier_id, capacity, sold FROM inventory WHERE schedule_id=? FOR UPDATE");
    $qi->execute([$schedule_id]);
    $existing = [];
    while ($r = $qi->fetch()) {
        $existing[$r['seat_tier_id']] = ['capacity'=>(int)$r['capacity'], 'sold'=>(int)$r['sold']];
    }

    $inserted = 0; $updated = 0; $adjusted = 0;

    // 업서트: 전달된 tiers 처리
    $up = $pdo->prepare("UPDATE inventory SET capacity=? WHERE schedule_id=? AND seat_tier_id=?");
    $ins = $pdo->prepare("INSERT INTO inventory (schedule_id, seat_tier_id, capacity, sold) VALUES (?, ?, ?, 0)");

    foreach ($norm as $tier_key => $cap) {
        if (isset($existing[$tier_key])) {
            $sold = $existing[$tier_key]['sold'];
            if ($cap < $sold) {
                // 줄이려는 capacity가 sold보다 작으면 sold로 보정
                $warnings[] = "tier {$tier_key}: capacity를 sold({$sold}) 미만으로 설정할 수 없어 {$sold}로 보정했습니다.";
                $cap = $sold;
            }
            if ($cap !== $existing[$tier_key]['capacity']) {
                $up->execute([$cap, $schedule_id, $tier_key]);
                $updated += $up->rowCount() ? 1 : 0;
            }
        } else {
            $ins->execute([$schedule_id, $tier_key, $cap]);
            $inserted++;
        }
    }

    // prune_missing: 전달되지 않은 tier의 capacity를 0으로 낮추되, sold가 있으면 capacity=sold
    if ($prune === 1) {
        foreach ($tierMap as $tier_key => $_active) {
            if (isset($norm[$tier_key])) continue; // 이번에 처리됨
            // 존재하지 않으면 새로 0으로 생성
            if (!isset($existing[$tier_key])) {
                $ins->execute([$schedule_id, $tier_key, 0]);
                $inserted++;
                continue;
            }
            $sold = $existing[$tier_key]['sold'];
            $targetCap = ($sold > 0) ? $sold : 0;
            if ($targetCap !== $existing[$tier_key]['capacity']) {
                $up->execute([$targetCap, $schedule_id, $tier_key]);
                $adjusted += $up->rowCount() ? 1 : 0;
            }
        }
    }

    $pdo->commit();

    echo json_encode([
        'ok'       => true,
        'inserted' => $inserted,
        'updated'  => $updated,
        'adjusted' => $adjusted,
        'warnings' => $warnings,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}