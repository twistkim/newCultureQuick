<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/helpers.php';

if (!function_exists('debug_log')) {
    function debug_log($label, $data = null) {
        $dir = __DIR__ . '/../storage/logs';
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
        $line = '['.date('Y-m-d H:i:s')."] ".$label;
        if ($data !== null) {
            $line .= ' | '.(is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE));
        }
        $line .= PHP_EOL;
        @file_put_contents($dir.'/debug.log', $line, FILE_APPEND);
    }
}

header('Content-Type: application/json; charset=utf-8');

try {
    require_login();

    debug_log('cart_add: user', user()['id'] ?? null);

    // ---- 입력(JSON 우선, 폼 fallback) ----
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    debug_log('cart_add: raw', $raw);
    debug_log('cart_add: parsed', $in);

    $show_id     = (int)($in['show_id'] ?? 0);
    $schedule_id = (int)($in['schedule_id'] ?? 0);
    $items       = $in['items'] ?? []; // [{tier_key, qty}]

    if ($show_id<=0 || $schedule_id<=0 || !is_array($items) || empty($items)) {
        echo json_encode(['ok'=>false,'message'=>'필수 값이 누락되었습니다.']); exit;
    }

    // items 정규화
    $normItems = [];
    foreach ($items as $it) {
        $tier_key = isset($it['tier_key']) ? strtolower(trim($it['tier_key'])) : '';
        $qty = (int)($it['qty'] ?? 0);
        if ($tier_key === '' || $qty <= 0) continue;
        $normItems[] = ['tier_key'=>$tier_key, 'qty'=>$qty];
    }
    if (empty($normItems)) { echo json_encode(['ok'=>false,'message'=>'수량을 선택해 주세요.']); exit; }

    debug_log('cart_add: normItems', $normItems);

    // ---- 스케줄/상태/마감 체크 ----
    $st = $pdo->prepare("SELECT sc.id, sc.show_id, sc.starts_at, sc.status, sc.cutoff_general_minutes,
                                s.is_active, s.admin_hide
                         FROM show_schedules sc
                         JOIN shows s ON s.id = sc.show_id
                         WHERE sc.id=? AND sc.show_id=? LIMIT 1");
    $st->execute([$schedule_id, $show_id]);
    $sch = $st->fetch();
    if (!$sch || (int)$sch['is_active']!==1 || (int)$sch['admin_hide']===1) {
        echo json_encode(['ok'=>false,'message'=>'해당 공연은 현재 구매할 수 없습니다.']); exit;
    }
    if ($sch['status'] !== 'on_sale') {
        echo json_encode(['ok'=>false,'message'=>'판매 중이 아닙니다.']); exit;
    }

    // 마감(일반): starts_at - cutoff_general_minutes
    $now = new DateTime('now', new DateTimeZone('Asia/Seoul'));
    $starts = new DateTime($sch['starts_at'], new DateTimeZone('Asia/Seoul'));
    $cut_general = (int)($sch['cutoff_general_minutes'] ?? 0);
    if ($cut_general > 0) {
        $limit = (clone $starts)->modify("-{$cut_general} minutes");
        if ($now > $limit) {
            echo json_encode(['ok'=>false,'message'=>'마감되어 구매할 수 없습니다.']); exit;
        }
    }

    debug_log('cart_add: schedule', ['show_id'=>$show_id, 'schedule_id'=>$schedule_id]);

    // ---- 좌석등급/가격/재고 로드 ----
    $tierKeys = array_map(fn($x)=>$x['tier_key'], $normItems);
    $inQ = implode(',', array_fill(0, count($tierKeys), '?'));
    $ps = $pdo->prepare("SELECT id AS tier_key, name, price, is_active
                         FROM seat_tiers WHERE show_id=? AND id IN ($inQ)");
    $bind = [$show_id]; foreach ($tierKeys as $tk) $bind[] = $tk;
    $ps->execute($bind);
    $tiers = [];
    while ($row = $ps->fetch()) $tiers[$row['tier_key']] = $row;

    $linePlans = [];
    foreach ($normItems as $it) {
        $tk = $it['tier_key'];
        $qty = (int)$it['qty'];
        if (!isset($tiers[$tk]) || (int)$tiers[$tk]['is_active'] !== 1) {
            echo json_encode(['ok'=>false,'message'=>"선택한 좌석등급({$tk})을 구매할 수 없습니다."]); exit;
        }
        $unit = (int)$tiers[$tk]['price'];

        // 기존 카트 수량
        $existingQty = 0;
        $stc = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1");
        $stc->execute([ user()['id'] ]);
        $cartId = (int)$stc->fetchColumn();
        if ($cartId) {
            $qe = $pdo->prepare("SELECT COALESCE(SUM(qty),0) FROM cart_items 
                                 WHERE cart_id=? AND schedule_id=? AND seat_tier_id=?");
            $qe->execute([$cartId, $schedule_id, $tk]);
            $existingQty = (int)$qe->fetchColumn();
        }

        // 재고 확인
        $qi = $pdo->prepare("SELECT capacity, sold FROM inventory WHERE schedule_id=? AND seat_tier_id=? LIMIT 1");
        $qi->execute([$schedule_id, $tk]);
        $inv = $qi->fetch();

        $capacity = (int)($inv['capacity'] ?? 0);
        $sold     = (int)($inv['sold'] ?? 0);
        $remain   = max(0, $capacity - $sold);
        $need     = $existingQty + $qty;
        debug_log('cart_add: stock_check', [
            'tier'=>$tk, 'capacity'=>$capacity, 'sold'=>$sold, 'remain'=>$remain,
            'existing_in_cart'=>$existingQty, 'adding'=>$qty, 'need_total'=>$need
        ]);
        if ($remain < $need) {
            echo json_encode(['ok'=>false,'message'=>'좌석 재고가 부족합니다']); exit;
        }

        $linePlans[] = ['seat_tier_id'=>$tk, 'qty'=>$qty, 'unit_price'=>$unit];
    }

    debug_log('cart_add: linePlans', $linePlans);

    // ---- 카트 확보/업서트 (항상 일반가) ----
    $pdo->beginTransaction();

    $stc = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $stc->execute([ user()['id'] ]);
    $cart_id = (int)$stc->fetchColumn();
    if (!$cart_id) {
        $ci = $pdo->prepare("INSERT INTO carts(user_id, created_at) VALUES(?, NOW())");
        $ci->execute([ user()['id'] ]);
        $cart_id = (int)$pdo->lastInsertId();
    }

    foreach ($linePlans as $lp) {
        $sel = $pdo->prepare("SELECT qty FROM cart_items 
                              WHERE cart_id=? AND show_id=? AND schedule_id=? AND seat_tier_id=? LIMIT 1");
        $sel->execute([$cart_id, $show_id, $schedule_id, $lp['seat_tier_id']]);
        $existQty = $sel->fetchColumn();

        if ($existQty !== false) {
            $nu = $pdo->prepare("UPDATE cart_items
                                 SET qty = qty + :add, unit_price=:price, ticket_type='GENERAL'
                                 WHERE cart_id=:cid AND show_id=:sid AND schedule_id=:scid AND seat_tier_id=:tid");
            $nu->execute([
                ':add'=>(int)$lp['qty'], ':price'=>(int)$lp['unit_price'],
                ':cid'=>$cart_id, ':sid'=>$show_id, ':scid'=>$schedule_id, ':tid'=>$lp['seat_tier_id']
            ]);
        } else {
            $ins = $pdo->prepare("INSERT INTO cart_items
                (cart_id, show_id, schedule_id, seat_tier_id, qty, ticket_type, unit_price)
                VALUES (:cid, :sid, :scid, :tid, :qty, 'GENERAL', :price)");
            $ins->execute([
                ':cid'=>$cart_id, ':sid'=>$show_id, ':scid'=>$schedule_id, ':tid'=>$lp['seat_tier_id'],
                ':qty'=>(int)$lp['qty'], ':price'=>(int)$lp['unit_price']
            ]);
        }
    }

    $pdo->commit();

    $cc = get_cart_count();
    debug_log('cart_add: committed', ['cart_count'=>$cc]);

    echo json_encode(['ok'=>true, 'cart_count'=>$cc]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}