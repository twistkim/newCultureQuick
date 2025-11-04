<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/helpers.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_login();

    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    $show_id      = (int)($in['show_id'] ?? 0);
    $schedule_id  = (int)($in['schedule_id'] ?? 0);
    $seat_tier_id = trim($in['seat_tier_id'] ?? '');
    $qty          = (int)($in['qty'] ?? -1);

    if ($show_id<=0 || $schedule_id<=0 || $seat_tier_id==='' || $qty < 0) {
        echo json_encode(['ok'=>false,'message'=>'잘못된 요청입니다.']); exit;
    }

    // 내 최신 카트
    $st = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $st->execute([ user()['id'] ]);
    $cart_id = (int)$st->fetchColumn();
    if (!$cart_id) { echo json_encode(['ok'=>false,'message'=>'장바구니가 비어 있습니다.']); exit; }

    if ($qty === 0) {
        $del = $pdo->prepare("DELETE FROM cart_items 
                              WHERE cart_id=? AND show_id=? AND schedule_id=? AND seat_tier_id=?");
        $del->execute([$cart_id, $show_id, $schedule_id, $seat_tier_id]);
    } else {
        // 재고 체크: capacity - sold >= qty (기존 장바구니 내 같은 키의 합계를 qty로 맞추는 개념)
        $qinv = $pdo->prepare("SELECT capacity, sold FROM inventory WHERE schedule_id=? AND seat_tier_id=?");
        $qinv->execute([$schedule_id, $seat_tier_id]);
        $inv = $qinv->fetch();
        $remain = (int)($inv['capacity'] ?? 0) - (int)($inv['sold'] ?? 0);
        if ($remain < $qty) { echo json_encode(['ok'=>false,'message'=>'좌석 재고가 부족합니다']); exit; }

        $up = $pdo->prepare("UPDATE cart_items 
                             SET qty=? 
                             WHERE cart_id=? AND show_id=? AND schedule_id=? AND seat_tier_id=?");
        $up->execute([$qty, $cart_id, $show_id, $schedule_id, $seat_tier_id]);
    }

    echo json_encode(['ok'=>true, 'cart_count'=>get_cart_count()]);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}