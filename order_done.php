<?php require_once __DIR__ . '/inc/header.php'; ?>
<?php
require_login();

$user_id = (int)user()['id'];
$order_id = (int)($_GET['no'] ?? 0);
if ($order_id <= 0) {
  set_flash('error','잘못된 접근입니다.');
  redirect('/');
}

// 주문 로드 (본인 소유 검증)
$sql = "SELECT id, user_id, status, total_amount, coupon_code, coupon_amount, created_at
        FROM orders
        WHERE id = :id AND user_id = :uid
        LIMIT 1";
$st = $pdo->prepare($sql);
$st->execute([':id'=>$order_id, ':uid'=>$user_id]);
$order = $st->fetch();
if (!$order) {
  set_flash('error','주문을 찾을 수 없거나 접근 권한이 없습니다.');
  redirect('/my.php');
}

// 아이템 로드
$sqlItems = "SELECT 
               oi.show_id, oi.schedule_id, oi.seat_tier_id, oi.qty, oi.ticket_type, oi.unit_price,
               s.title, st.name AS tier_name, sc.starts_at
             FROM order_items oi
             JOIN shows s ON s.id = oi.show_id
             JOIN seat_tiers st ON st.show_id = oi.show_id AND st.id = oi.seat_tier_id
             JOIN show_schedules sc ON sc.id = oi.schedule_id
             WHERE oi.order_id = ?
             ORDER BY sc.starts_at ASC, st.sort_order ASC";
$sti = $pdo->prepare($sqlItems);
$sti->execute([$order_id]);
$items = $sti->fetchAll();

$created_at = date('Y.m.d H:i', strtotime($order['created_at']));
$coupon_label = '';
if (!empty($order['coupon_code']) && (int)$order['coupon_amount'] > 0) {
  $coupon_label = ' (쿠폰 '.h($order['coupon_code']).' -'.format_price((int)$order['coupon_amount']).')';
}

// 상태 배지 (간단 버전)
function status_badge_done($s) {
  switch ($s) {
    case 'paid':       return '<span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">입금확인</span>';
    case 'pending':    return '<span class="inline-flex items-center rounded-full bg-amber-100 text-amber-700 px-2 py-0.5 text-xs">입금대기</span>';
    case 'cancelled':  return '<span class="inline-flex items-center rounded-full bg-gray-200 text-gray-700 px-2 py-0.5 text-xs">취소</span>';
    default:           return '<span class="inline-flex items-center rounded-full bg-gray-100 text-gray-700 px-2 py-0.5 text-xs">'.h($s).'</span>';
  }
}
?>

<section class="text-center py-10">
  <div class="mx-auto max-w-2xl">
    <div class="mx-auto mb-5 inline-flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100">
      <svg class="h-7 w-7 text-emerald-600" viewBox="0 0 24 24" fill="none"><path d="M20 7L10 17l-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <h1 class="text-2xl sm:text-3xl font-extrabold">주문이 생성되었습니다</h1>
    <p class="text-sm text-gray-600 mt-2">아래 입금 안내에 따라 결제를 완료해주세요.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-3 text-left">
      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
        <div class="text-xs text-gray-500">주문번호</div>
        <div class="font-semibold">#<?= (int)$order['id'] ?></div>
      </div>
      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
        <div class="text-xs text-gray-500">주문상태</div>
        <div class="mt-0.5"><?= status_badge_done($order['status']) ?></div>
      </div>
      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
        <div class="text-xs text-gray-500">주문일시</div>
        <div class="font-semibold"><?= h($created_at) ?></div>
      </div>
    </div>

    <div class="mt-4 rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5 text-left">
      <div class="flex items-center justify-between">
        <div class="text-sm text-gray-600">최종 결제금액<?= $coupon_label ?></div>
        <div class="text-xl font-extrabold"><?= format_price((int)$order['total_amount']) ?></div>
      </div>
    </div>

    <!-- 무통장 입금 안내 -->
    <div class="mt-4 rounded-2xl bg-indigo-50/60 border border-indigo-100 p-5 text-left">
      <h2 class="font-semibold mb-2">무통장입금 안내</h2>
      <ul class="text-sm text-indigo-900 space-y-1">
        <li>입금계좌: <b>국민은행 123-456-789012 (예금주: 컬쳐퀵)</b></li>
        <li>입금자명: <b>주문번호 #<?= (int)$order['id'] ?></b> (동일하게 기재)</li>
        <li>입금기한: <b>24시간 이내</b> 미입금 시 주문이 자동 취소될 수 있습니다.</li>
      </ul>
      <p class="text-xs text-indigo-800 mt-2">입금 확인 후 상태가 ‘입금확인’으로 변경되며, 마이페이지에서 주문 내역을 확인할 수 있습니다.</p>
    </div>

    <!-- 아이템 목록 -->
    <div class="mt-6 text-left">
      <h2 class="font-semibold text-lg mb-3">주문 내역</h2>
      <div class="space-y-3">
        <?php foreach ($items as $it): ?>
          <?php
            $unit = (int)$it['unit_price'];
            $qty  = (int)$it['qty'];
            $line = ($it['ticket_type']==='INVITE') ? 0 : $unit * $qty;
            $dt_label = date('Y.m.d (D) H:i', strtotime($it['starts_at']));
          ?>
          <div class="rounded-xl border bg-white p-3">
            <div class="flex items-start justify-between gap-4">
              <div class="min-w-0">
                <a href="/show.php?id=<?= (int)$it['show_id'] ?>" class="font-medium hover:underline line-clamp-1">
                  <?= h($it['title']) ?>
                </a>
                <div class="text-xs text-gray-500 mt-0.5">회차 <?= h($dt_label) ?></div>
                <div class="text-xs text-gray-600">좌석 <?= h($it['tier_name']) ?> · <?= format_price($unit) ?> × <?= $qty ?></div>
                <div class="text-[11px] text-gray-500 mt-0.5">타입: <?= h($it['ticket_type']) ?></div>
              </div>
              <div class="text-right text-sm font-semibold"><?= format_price($line) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
      <a href="/my.php" class="inline-flex items-center justify-center rounded-xl border px-5 py-2.5 text-sm hover:bg-gray-50">
        마이페이지로 이동
      </a>
      <a href="/catalog.php" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 text-white px-5 py-2.5 text-sm font-semibold hover:bg-indigo-700">
        다른 공연 보러가기
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/inc/footer.php'; ?>