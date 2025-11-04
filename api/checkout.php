<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_login();

    // 입력
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    // CSRF (옵션)
    if (!empty($in['csrf_token'])) {
        verify_csrf($in['csrf_token']);
    }

    // 아이템포턴시 토큰 (1회용)
    $order_nonce = $in['order_nonce'] ?? null;
    if (!$order_nonce || empty($_SESSION['order_nonce']) || !hash_equals($_SESSION['order_nonce'], $order_nonce)) {
        echo json_encode(['ok'=>false,'message'=>'잘못된 요청입니다. 다시 시도해 주세요.']); exit;
    }
    // 사용 후 즉시 폐기 → 새로고침/뒤로가기 재전송 방지
    unset($_SESSION['order_nonce']);

    $buyer_name   = trim($in['name']  ?? '');
    $buyer_phone  = trim($in['phone'] ?? '');
    $coupon_code  = trim($in['coupon_code'] ?? '');
    $use_invite   = isset($in['use_invite']) ? (bool)$in['use_invite'] : true;

    // invite_codes: 배열 또는 쉼표 문자열
    $invite_codes = $in['invite_codes'] ?? [];
    if (is_string($invite_codes)) {
        $invite_codes = array_filter(array_map('trim', explode(',', $invite_codes)));
    } elseif (!is_array($invite_codes)) {
        $invite_codes = [];
    }

    if ($buyer_name === '' || $buyer_phone === '') {
        echo json_encode(['ok'=>false,'message'=>'주문자 정보를 입력해 주세요.']); exit;
    }

    $user_id = (int)user()['id'];

    // 최신 카트
    $st = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $st->execute([$user_id]);
    $cart_id = (int)$st->fetchColumn();
    if (!$cart_id) { echo json_encode(['ok'=>false,'message'=>'장바구니가 비어 있습니다.']); exit; }

    // 카트 아이템
    $sql = "SELECT ci.show_id, ci.schedule_id, ci.seat_tier_id, ci.qty, ci.unit_price,
                   sc.starts_at, sc.status AS schedule_status, sc.cutoff_general_minutes,
                   sh.is_active, sh.admin_hide
            FROM cart_items ci
            JOIN show_schedules sc ON sc.id = ci.schedule_id AND sc.show_id = ci.show_id
            JOIN shows sh          ON sh.id = ci.show_id
            WHERE ci.cart_id=?";
    $sti = $pdo->prepare($sql);
    $sti->execute([$cart_id]);
    $cart_items = $sti->fetchAll();
    if (!$cart_items) { echo json_encode(['ok'=>false,'message'=>'장바구니가 비어 있습니다.']); exit; }

    // 유효성(노출/상태/마감)
    $now = new DateTime('now', new DateTimeZone('Asia/Seoul'));
    foreach ($cart_items as $it) {
        if ((int)$it['is_active'] !== 1 || (int)$it['admin_hide'] === 1) {
            echo json_encode(['ok'=>false,'message'=>'해당 공연은 현재 구매할 수 없습니다.']); exit;
        }
        if ($it['schedule_status'] !== 'on_sale') {
            echo json_encode(['ok'=>false,'message'=>'판매 중이 아닌 회차가 포함되어 있습니다.']); exit;
        }
        $starts = new DateTime($it['starts_at'], new DateTimeZone('Asia/Seoul'));
        $cut_general = (int)($it['cutoff_general_minutes'] ?? 0);
        if ($cut_general > 0) {
            $limit = (clone $starts)->modify("-{$cut_general} minutes");
            if ($now > $limit) { echo json_encode(['ok'=>false,'message'=>'마감되어 구매할 수 없습니다']); exit; }
        }
    }

    // 합계: unit 펼쳐서 리스트 작성
    $subtotal = 0;
    $unit_list = []; // 모든 티켓 단위 가격
    $locks = [];     // 재고 잠금 키
    foreach ($cart_items as $it) {
        $unit = (int)$it['unit_price'];
        $qty  = (int)$it['qty'];
        $subtotal += $unit * $qty;
        for ($i=0; $i<$qty; $i++) $unit_list[] = $unit;

        $locks[$it['schedule_id'].'|'.$it['seat_tier_id']] = [$it['schedule_id'], $it['seat_tier_id']];
    }

    // 초대권 코드 검증 (초대권 사용 시)
    $codes_invite = [];
    if ($use_invite && !empty($invite_codes)) {
        $invite_codes = array_values(array_unique($invite_codes));
        $inQ = implode(',', array_fill(0, count($invite_codes), '?'));
        $sel = $pdo->prepare("SELECT id, code, type, status, expires_at, assigned_user_id
                              FROM invite_codes
                              WHERE code IN ($inQ)
                              FOR UPDATE");
        $sel->execute($invite_codes);
        $rows = $sel->fetchAll();

        $byCode = [];
        foreach ($rows as $r) $byCode[strtolower($r['code'])] = $r;

        foreach ($invite_codes as $c) {
            $k = strtolower($c);
            if (!isset($byCode[$k])) { echo json_encode(['ok'=>false,'message'=>"유효하지 않은 초대권 코드: {$c}"]); exit; }
            $r = $byCode[$k];
            if ($r['status'] !== 'unused') { echo json_encode(['ok'=>false,'message'=>"이미 사용된 코드: {$c}"]); exit; }
            if (!empty($r['expires_at']) && strtotime($r['expires_at']) < time()) {
                echo json_encode(['ok'=>false,'message'=>"만료된 코드: {$c}"]); exit;
            }
            if (!empty($r['assigned_user_id']) && (int)$r['assigned_user_id'] !== $user_id) {
                echo json_encode(['ok'=>false,'message'=>"해당 계정에서 사용할 수 없는 코드: {$c}"]); exit;
            }
            // 새 정책: type은 INVITE 만 사용
            if ($r['type'] !== 'INVITE') {
                echo json_encode(['ok'=>false,'message'=>"사용할 수 없는 코드 타입: {$c}"]); exit;
            }
            $codes_invite[] = $r;
        }
    }

    // 초대권 할인: 단가 낮은 순 N장 무료
    $free_count = $use_invite ? min(count($codes_invite), count($unit_list)) : 0;
    $invite_discount = 0;
    if ($free_count > 0) {
        sort($unit_list, SORT_NUMERIC); // 낮은 가격부터 무료
        $invite_discount = array_sum(array_slice($unit_list, 0, $free_count));
    }

    // 쿠폰(정액)
    $coupon_amount = 0;
    if ($coupon_code !== '') {
        try {
            $cs = $pdo->prepare("SELECT discount_amount FROM coupons WHERE code=? AND is_active=1 LIMIT 1");
            $cs->execute([$coupon_code]);
            $coupon_amount = max(0, (int)$cs->fetchColumn());
        } catch (Throwable $e) {
            $coupon_amount = 0; $coupon_code = '';
        }
    }

    $total_amount = max(0, $subtotal - $invite_discount - $coupon_amount);

    // 직전 중복 생성 방지: 같은 유저의 최근 20초 내 pending 주문이 이미 있으면 그 주문으로 리다이렉트
    $chk = $pdo->prepare("SELECT id FROM orders WHERE user_id=? AND status='pending' AND created_at >= (NOW() - INTERVAL 20 SECOND) ORDER BY id DESC LIMIT 1");
    $chk->execute([$user_id]);
    $recent_order_id = (int)$chk->fetchColumn();
    if ($recent_order_id) {
        // 카트는 비워주되, 기존 주문으로 보낸다 (중복 생성 회피)
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cart_id]);
        echo json_encode([
            'ok'=>true,
            'order_id'=>$recent_order_id,
            'redirect'=>'/order_done.php?no='.$recent_order_id
        ]);
        return;
    }

    // 트랜잭션 시작: 주문/아이템/재고/카트 비우기까지 원자화
    $pdo->beginTransaction();

    // 주문 생성
    $oi = $pdo->prepare("INSERT INTO orders (user_id, status, total_amount, coupon_code, coupon_amount, created_at)
                         VALUES (?, 'pending', ?, ?, ?, NOW())");
    $oi->execute([$user_id, $total_amount, ($coupon_code!==''?$coupon_code:null), $coupon_amount]);
    $order_id = (int)$pdo->lastInsertId();

    // 아이템 생성 + 재고 sold 증가
    $insItem = $pdo->prepare("INSERT INTO order_items
        (order_id, show_id, schedule_id, seat_tier_id, qty, ticket_type, unit_price)
        VALUES (?, ?, ?, ?, ?, 'GENERAL', ?)");
    $updInv  = $pdo->prepare("UPDATE inventory SET sold = sold + ? WHERE schedule_id=? AND seat_tier_id=?");

    foreach ($cart_items as $it) {
        $insItem->execute([
            $order_id, (int)$it['show_id'], (int)$it['schedule_id'], $it['seat_tier_id'],
            (int)$it['qty'], (int)$it['unit_price'],
        ]);
        $updInv->execute([(int)$it['qty'], (int)$it['schedule_id'], $it['seat_tier_id']]);
    }

    // 코드 사용 처리 (free_count 개)
    if ($free_count > 0) {
        $toUse = array_slice($codes_invite, 0, $free_count);
        $upd = $pdo->prepare("UPDATE invite_codes
                              SET status='used', used_by_user_id=?, used_order_id=?, used_at=NOW()
                              WHERE id=?");
        foreach ($toUse as $r) {
            $upd->execute([$user_id, $order_id, (int)$r['id']]);
        }
    }

    // 카트 비우기
    $pdo->prepare("DELETE FROM cart_items WHERE cart_id=?")->execute([$cart_id]);

    if ($pdo->inTransaction()) { $pdo->commit(); }

    echo json_encode([
        'ok'=>true,
        'order_id'=>$order_id,
        'redirect'=>'/order_done.php?no='.$order_id
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}