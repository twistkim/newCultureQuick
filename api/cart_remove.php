<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/helpers.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_login();

    // JSON or form
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    $show_id     = (int)($in['show_id'] ?? 0);
    $schedule_id = (int)($in['schedule_id'] ?? 0);
    $seat_tier_id= trim($in['seat_tier_id'] ?? '');

    if ($show_id<=0 || $schedule_id<=0 || $seat_tier_id==='') {
        echo json_encode(['ok'=>false,'message'=>'잘못된 요청입니다.']); exit;
    }

    // 내 최신 카트 찾기
    $st = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $st->execute([ user()['id'] ]);
    $cart_id = (int)$st->fetchColumn();
    if (!$cart_id) { echo json_encode(['ok'=>false,'message'=>'장바구니가 비어 있습니다.']); exit; }

    // 해당 라인 삭제
    $del = $pdo->prepare("DELETE FROM cart_items 
                          WHERE cart_id=? AND show_id=? AND schedule_id=? AND seat_tier_id=?");
    $del->execute([$cart_id, $show_id, $schedule_id, $seat_tier_id]);

    echo json_encode(['ok'=>true, 'cart_count'=>get_cart_count()]);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}