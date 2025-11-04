<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

// 오늘(Asia/Seoul 기준) 집계
// TZ는 _bootstrap에서 Asia/Seoul로 설정되어 있다고 가정
$todayCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();

$st = $pdo->prepare("
  SELECT
    SUM(CASE WHEN status='paid' THEN total_amount ELSE 0 END) AS paid_revenue,
    SUM(CASE WHEN status='pending' THEN total_amount ELSE 0 END) AS pending_amount,
    SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END)            AS paid_count,
    SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END)         AS pending_count
  FROM orders
  WHERE DATE(created_at)=CURDATE()
");
$st->execute();
$agg = $st->fetch() ?: [
  'paid_revenue'=>0,'pending_amount'=>0,'paid_count'=>0,'pending_count'=>0
];

function badge_status($s) {
  switch ($s) {
    case 'paid':      return '<span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">입금확인</span>';
    case 'pending':   return '<span class="inline-flex items-center rounded-full bg-amber-100 text-amber-700 px-2 py-0.5 text-xs">입금대기</span>';
    case 'cancelled': return '<span class="inline-flex items-center rounded-full bg-gray-200 text-gray-700 px-2 py-0.5 text-xs">취소</span>';
    default:          return '<span class="inline-flex items-center rounded-full bg-gray-100 text-gray-700 px-2 py-0.5 text-xs">'.h($s).'</span>';
  }
}

// 최근 주문 10건
$recent = $pdo->query("
  SELECT o.id, o.user_id, o.status, o.total_amount, o.created_at, u.name, u.email
  FROM orders o
  JOIN users u ON u.id=o.user_id
  ORDER BY o.id DESC
  LIMIT 10
")->fetchAll();

// 오늘 공연별 매출 TOP5 (paid만)
$topShows = $pdo->query("
  SELECT
    oi.show_id,
    s.title,
    SUM(CASE WHEN oi.ticket_type='INVITE' THEN 0 ELSE (oi.unit_price*oi.qty) END) AS revenue,
    SUM(oi.qty) AS qty
  FROM order_items oi
  JOIN orders o ON o.id=oi.order_id
  JOIN shows s ON s.id=oi.show_id
  WHERE o.status='paid' AND DATE(o.created_at)=CURDATE()
  GROUP BY oi.show_id, s.title
  ORDER BY revenue DESC
  LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between">
    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">관리자 대시보드</h1>
    <span class="text-sm text-gray-500"><?= h(date('Y.m.d (D)')) ?> 기준</span>
  </div>
</section>

<!-- KPI Cards -->
<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-8">
  <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="text-sm text-gray-500">오늘 주문수</div>
    <div class="mt-1 text-2xl font-extrabold"><?= number_format((int)$todayCount) ?></div>
  </div>
  <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="text-sm text-gray-500">오늘 결제완료(건)</div>
    <div class="mt-1 text-2xl font-extrabold text-emerald-700"><?= number_format((int)$agg['paid_count']) ?></div>
  </div>
  <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="text-sm text-gray-500">오늘 매출(입금확인)</div>
    <div class="mt-1 text-2xl font-extrabold"><?= format_price((int)$agg['paid_revenue']) ?></div>
  </div>
  <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="text-sm text-gray-500">입금대기 금액</div>
    <div class="mt-1 text-2xl font-extrabold text-amber-700"><?= format_price((int)$agg['pending_amount']) ?></div>
  </div>
</section>

<div class="grid gap-8 lg:grid-cols-3">
  <!-- 최근 주문 -->
  <section class="lg:col-span-2 rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="flex items-center justify-between mb-3">
      <h2 class="font-semibold text-lg">최근 주문</h2>
      <a href="/admin/orders.php" class="text-sm text-indigo-600 hover:underline">전체 보기</a>
    </div>

    <?php if (empty($recent)): ?>
      <div class="text-sm text-gray-500">최근 주문이 없습니다.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead>
            <tr class="text-left text-gray-500">
              <th class="py-2 pr-3">주문번호</th>
              <th class="py-2 pr-3">구매자</th>
              <th class="py-2 pr-3">상태</th>
              <th class="py-2 pr-3 text-right">금액</th>
              <th class="py-2 pr-0 text-right">일시</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <?php foreach ($recent as $r): ?>
              <tr class="hover:bg-gray-50">
                <td class="py-2 pr-3">
                  <a class="font-medium hover:underline" href="/admin/order_view.php?id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?></a>
                </td>
                <td class="py-2 pr-3">
                  <div class="max-w-[220px] truncate"><?= h($r['name'] ?: $r['email']) ?></div>
                  <div class="text-[11px] text-gray-400"><?= h($r['email']) ?></div>
                </td>
                <td class="py-2 pr-3"><?= badge_status($r['status']) ?></td>
                <td class="py-2 pr-3 text-right font-semibold"><?= format_price((int)$r['total_amount']) ?></td>
                <td class="py-2 pr-0 text-right text-gray-500"><?= h(date('Y.m.d H:i', strtotime($r['created_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <!-- 오늘 공연별 매출 TOP5 -->
  <section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <h2 class="font-semibold text-lg mb-3">오늘 공연별 매출 TOP5</h2>
    <?php if (empty($topShows)): ?>
      <div class="text-sm text-gray-500">데이터가 없습니다.</div>
    <?php else: ?>
      <div class="space-y-2">
        <?php foreach ($topShows as $i => $row): ?>
          <div class="rounded-xl border p-3">
            <div class="flex items-center justify-between gap-3">
              <div class="min-w-0">
                <div class="text-sm font-medium line-clamp-1"><?= h($row['title']) ?></div>
                <div class="text-[11px] text-gray-500">수량 <?= number_format((int)$row['qty']) ?>장</div>
              </div>
              <div class="text-right font-semibold"><?= format_price((int)$row['revenue']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <p class="text-[11px] text-gray-500 mt-3">* INVITE(초대권)는 0원으로 집계됩니다.</p>
  </section>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>