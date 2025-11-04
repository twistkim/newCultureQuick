<?php
/**
 * 대량 업로드 - 커밋
 * METHOD: POST (application/json or form)
 * IN:
 *   token (string, required) → dry_run에서 받은 토큰
 *   csrf_token (optional)
 * OUT:
 *   { ok, inserted:{tiers,schedules,inventory}, updated:{tiers,schedules}, adjusted_inventory, message? }
 */
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (is_admin()) {
        // ok
    } elseif (is_partner()) {
        require_partner();
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    // 입력
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    if (!empty($in['csrf_token'])) verify_csrf($in['csrf_token']);

    $token = trim($in['token'] ?? '');
    if ($token==='') throw new InvalidArgumentException('token이 필요합니다.');

    // bulk_jobs 로드
    $st = $pdo->prepare("SELECT * FROM bulk_jobs WHERE token=? AND status='pending' LIMIT 1");
    $st->execute([$token]);
    $job = $st->fetch();
    if (!$job) throw new RuntimeException('유효하지 않거나 사용된 토큰입니다.');

    // 권한/소유권
    $show_id = (int)$job['show_id'];
    $q = $pdo->prepare("SELECT id, partner_id FROM shows WHERE id=? LIMIT 1");
    $q->execute([$show_id]);
    $show = $q->fetch();
    if (!$show) throw new RuntimeException('공연을 찾을 수 없습니다.');

    if (!is_admin()) {
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $my_partner_id = (int)$sp->fetchColumn();
        if (!$my_partner_id || (int)$show['partner_id'] !== $my_partner_id) {
            throw new RuntimeException('본인 소유 공연만 커밋할 수 있습니다.');
        }
    }

    // 만료 체크
    if (!empty($job['expires_at']) && strtotime($job['expires_at']) < time()) {
        throw new RuntimeException('토큰이 만료되었습니다. 드라이런을 다시 수행해 주세요.');
    }

    $payload = json_decode($job['payload_json'], true) ?: ['tiers'=>[], 'schedules'=>[], 'inventory'=>[]];

    $pdo->beginTransaction();

    $insT=0; $upT=0; $insS=0; $upS=0; $insI=0; $adjI=0;

    // ---- SEAT TIERS UPSERT ----
    // 현 등급
    $cur = [];
    $qs = $pdo->prepare("SELECT id FROM seat_tiers WHERE show_id=?");
    $qs->execute([$show_id]);
    while ($r=$qs->fetch()) $cur[$r['id']] = true;

    // insert/update
    $ins = $pdo->prepare("INSERT INTO seat_tiers (id, show_id, name, price, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)");
    $up  = $pdo->prepare("UPDATE seat_tiers SET name=?, price=?, sort_order=?, is_active=? WHERE show_id=? AND id=?");
    foreach ($payload['tiers'] as $t) {
        $id   = strtolower($t['tier_key']);
        $name = $t['name'];
        $price= (int)$t['price'];
        $sort = (int)$t['sort_order'];
        $act  = (int)$t['is_active'];

        if (isset($cur[$id])) {
            $up->execute([$name,$price,$sort,$act,$show_id,$id]);
            $upT += $up->rowCount()?1:0;
        } else {
            $ins->execute([$id,$show_id,$name,$price,$sort,$act]);
            $insT++;
        }
    }

    // ---- SCHEDULES UPSERT ----
    $curS = [];
    $qs2 = $pdo->prepare("SELECT id, starts_at FROM show_schedules WHERE show_id=?");
    $qs2->execute([$show_id]);
    while ($r=$qs2->fetch()) $curS[$r['starts_at']] = $r['id'];

    $insSth = $pdo->prepare("INSERT INTO show_schedules (show_id, starts_at, status, cutoff_general_minutes, cutoff_invite_time) VALUES (?, ?, ?, ?, ?)");
    $upSth  = $pdo->prepare("UPDATE show_schedules SET status=?, cutoff_general_minutes=?, cutoff_invite_time=? WHERE show_id=? AND starts_at=?");

    foreach ($payload['schedules'] as $s) {
        $starts = $s['starts_at'];
        $status = $s['status'];
        $cutg   = (int)$s['cutoff_general_minutes'];
        $cuti   = $s['cutoff_invite_time'] ?? null;

        if (isset($curS[$starts])) {
            $upSth->execute([$status,$cutg,$cuti,$show_id,$starts]);
            $upS += $upSth->rowCount()?1:0;
        } else {
            $insSth->execute([$show_id,$starts,$status,$cutg,$cuti]);
            $insS++;
        }
    }

    // schedule_id 맵 다시 로드
    $qs3 = $pdo->prepare("SELECT id, starts_at FROM show_schedules WHERE show_id=?");
    $qs3->execute([$show_id]);
    $mapSched = [];
    while ($r=$qs3->fetch()) $mapSched[$r['starts_at']] = (int)$r['id'];

    // ---- INVENTORY UPSERT ----
    // existing inv per schedule
    $selInv = $pdo->prepare("SELECT seat_tier_id, capacity, sold FROM inventory WHERE schedule_id=? FOR UPDATE");
    $upInv  = $pdo->prepare("UPDATE inventory SET capacity=? WHERE schedule_id=? AND seat_tier_id=?");
    $insInv = $pdo->prepare("INSERT INTO inventory (schedule_id, seat_tier_id, capacity, sold) VALUES (?, ?, ?, 0)");

    foreach ($payload['inventory'] as $iv) {
        $starts = $iv['starts_at'];
        $tier   = strtolower($iv['tier_key']);
        $cap    = (int)$iv['capacity'];

        if (!isset($mapSched[$starts])) continue; // 방금 insert된 스케줄도 포함
        $schedule_id = $mapSched[$starts];

        $existing = [];
        $selInv->execute([$schedule_id]);
        while ($r=$selInv->fetch()) $existing[$r['seat_tier_id']] = ['capacity'=>(int)$r['capacity'], 'sold'=>(int)$r['sold']];

        if (isset($existing[$tier])) {
            $sold = $existing[$tier]['sold'];
            $cap = max($cap, $sold); // sold 보전
            if ($cap !== $existing[$tier]['capacity']) {
                $upInv->execute([$cap, $schedule_id, $tier]);
                $adjI += $upInv->rowCount()?1:0;
            }
        } else {
            $insInv->execute([$schedule_id, $tier, max(0,$cap)]);
            $insI++;
        }
    }

    // bulk_jobs 상태 업데이트
    $pdo->prepare("UPDATE bulk_jobs SET status='used' WHERE id=?")->execute([(int)$job['id']]);

    $pdo->commit();

    echo json_encode([
        'ok'=>true,
        'inserted'=>['tiers'=>$insT, 'schedules'=>$insS, 'inventory'=>$insI],
        'updated'=> ['tiers'=>$upT,  'schedules'=>$upS],
        'adjusted_inventory'=>$adjI
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}