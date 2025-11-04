<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
  set_flash('error','잘못된 접근입니다.');
  redirect('/admin/orders.php');
}

// 상태 변경 POST 처리
if ($_SERVER['REQUEST_METHOD']==='POST') {
  require_csrf();
  $new_status = $_POST['status'] ?? '';
  $allow = ['pending','paid','cancelled'];
  if (!in_array($new_status,$allow,true)) {
    set_flash('error','잘못된 상태입니다.');
    redirect("/admin/order_view.php?id={$order_id}");
  }
  $st = $pdo->prepare("UPDATE orders SET status=? WHERE id=?");
  $st->execute([$new_status, $order_id]);
  set_flash('success','주문 상태가 변경되었습니다.');
  redirect("/admin/order_view.php?id={$order_id}");
  exit;
}

// 주문 정보
$sql = "SELECT o.*, u.email, u.name
        FROM orders o
        JOIN users u ON u.id=o.user_id
        WHERE o.id=? LIMIT 1";
$st = $pdo->prepare($sql);
$st->execute([$order_id]);
$order = $st->fetch();
if (!$order) {
  set_flash('error','주문을 찾을 수 없습니다.');
  redirect('/admin/orders.php');
}

// 아이템
$sql2 = "SELECT oi.*, s.title, st.name AS tier_name, sc.starts_at
         FROM order_items oi
         JOIN shows s ON s.id=oi.show_id
         JOIN seat_tiers st ON st.id=oi.seat_tier_id
         JOIN show_schedules sc ON sc.id=oi.schedule_id
         WHERE oi.order_id=?
         ORDER BY sc.starts_at ASC";
$sti = $pdo->prepare($sql2);
$sti->execute([$order_id]);
$items = $sti->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between">
    <h1 class="text-2xl sm:text-3xl font-extrabold">주문 상세 #<?= (int)$order['id'] ?></h1>
    <a href="/admin/orders.php" class="text-sm underline">← 목록으로</a>
  </div>
</section>

<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6 space-y-6">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
      <div class="text-sm text-gray-500">회원 이메일</div>
      <div class="font-semibold"><?= h($order['email']) ?></div>
    </div>
    <div class="text-sm text-gray-500">
      주문일: <?= h(date('Y.m.d H:i', strtotime($order['created_at']))) ?>
    </div>
  </div>

  <div class="border-t pt-4">
    <div class="flex items-center justify-between">
      <div class="text-gray-600">현재 상태:</div>
      <div class="font-semibold"><?= h($order['status']) ?></div>
    </div>
    <form method="post" class="mt-3 flex items-center gap-3">
      <?= csrf_input() ?>
      <select name="status" class="rounded-lg border px-3 py-2 text-sm">
        <option value="pending"   <?= $order['status']==='pending'?'selected':''; ?>>입금대기</option>
        <option value="paid"      <?= $order['status']==='paid'?'selected':''; ?>>입금확인</option>
        <option value="cancelled" <?= $order['status']==='cancelled'?'selected':''; ?>>취소</option>
      </select>
      <button class="rounded-lg bg-indigo-600 text-white px-4 py-2 text-sm hover:bg-indigo-700">상태 변경</button>
    </form>
  </div>

  <div class="border-t pt-4">
    <h2 class="font-semibold mb-3">주문 상품</h2>
    <div class="divide-y">
      <?php foreach ($items as $it): ?>
        <div class="py-3 flex items-start justify-between">
          <div>
            <div class="font-medium"><?= h($it['title']) ?></div>
            <div class="text-xs text-gray-500 mt-0.5"><?= date('Y.m.d (D) H:i', strtotime($it['starts_at'])) ?> · <?= h($it['tier_name']) ?></div>
            <div class="text-xs text-gray-500 mt-0.5">타입: <?= h($it['ticket_type']) ?> / 수량: <?= (int)$it['qty'] ?></div>
          </div>
          <div class="text-right font-semibold"><?= format_price((int)$it['unit_price'] * (int)$it['qty']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="border-t mt-3 pt-3 flex justify-end text-lg font-bold">
      총액: <?= format_price((int)$order['total_amount']) ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>