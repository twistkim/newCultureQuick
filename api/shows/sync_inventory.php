<?php
/**
 * 재고 스켈레톤 생성
 * - 미래 회차 × 활성 좌석등급 조합에서 inventory가 없으면 capacity=0, sold=0으로 생성
 * METHOD: POST (application/json or form)
 * IN:
 *   show_id (int, required)
 *   csrf_token (optional)
 * OUT: { ok, created, skipped, message? }
 */
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 또는 승인된 파트너(본인 공연만)
    if (is_admin()) {
        // pass
    } elseif (is_partner()) {
        require_partner(); // 승인 여부 내부 체크 가정
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    // 입력 파싱 (JSON 우선)
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    if (!empty($in['csrf_token'])) verify_csrf($in['csrf_token']);

    $show_id = (int)($in['show_id'] ?? 0);
    if ($show_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'show_id가 올바르지 않습니다.']); exit;
    }

    // 쇼 존재 + 소유권 확인
    $st = $pdo->prepare("SELECT id, partner_id FROM shows WHERE id=? LIMIT 1");
    $st->execute([$show_id]);
    $show = $st->fetch();
    if (!$show) { echo json_encode(['ok'=>false,'message'=>'공연을 찾을 수 없습니다.']); exit; }

    if (!is_admin()) {
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $my_partner_id = (int)$sp->fetchColumn();
        if (!$my_partner_id || (int)$show['partner_id'] !== $my_partner_id) {
            echo json_encode(['ok'=>false,'message'=>'본인 소유 공연만 처리할 수 있습니다.']); exit;
        }
    }

    // 활성 좌석등급
    $qt = $pdo->prepare("SELECT id FROM seat_tiers WHERE show_id=? AND is_active=1");
    $qt->execute([$show_id]);
    $tiers = $qt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($tiers)) {
        echo json_encode(['ok'=>false,'message'=>'활성화된 좌석등급이 없습니다.']); exit;
    }

    // 미래 회차
    $qs = $pdo->prepare("SELECT id FROM show_schedules WHERE show_id=? AND starts_at >= NOW()");
    $qs->execute([$show_id]);
    $schedules = $qs->fetchAll(PDO::FETCH_COLUMN);
    if (empty($schedules)) {
        echo json_encode(['ok'=>false,'message'=>'미래 회차가 없습니다.']); exit;
    }

    $pdo->beginTransaction();

    $created = 0; $skipped = 0;
    $chk = $pdo->prepare("SELECT 1 FROM inventory WHERE schedule_id=? AND seat_tier_id=? LIMIT 1");
    $ins = $pdo->prepare("INSERT INTO inventory (schedule_id, seat_tier_id, capacity, sold) VALUES (?, ?, 0, 0)");

    foreach ($schedules as $scid) {
        $scid = (int)$scid;
        foreach ($tiers as $tier_id) {
            $chk->execute([$scid, $tier_id]);
            if ($chk->fetchColumn()) {
                $skipped++;
            } else {
                $ins->execute([$scid, $tier_id]);
                $created++;
            }
        }
    }

    $pdo->commit();

    echo json_encode(['ok'=>true, 'created'=>$created, 'skipped'=>$skipped]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false, 'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}