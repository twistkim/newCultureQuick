<?php
require_once __DIR__ . '/../inc/header.php';
require_partner(); // 로그인 + 파트너 승인 가드

// 내 파트너 id
$st = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
$st->execute([ user()['id'] ]);
$my_partner_id = (int)$st->fetchColumn();
if (!$my_partner_id) { set_flash('error','파트너 승인이 필요합니다.'); redirect('/'); }

// 요약
$cntShows = (int)$pdo->query("SELECT COUNT(*) FROM shows WHERE partner_id={$my_partner_id}")->fetchColumn();

$cntOrdersToday = 0; $sumSalesToday = 0;
$q = $pdo->prepare("
  SELECT COUNT(DISTINCT o.id) AS cnt, COALESCE(SUM(oi.unit_price*oi.qty),0) AS amt
  FROM orders o
  JOIN order_items oi ON oi.order_id=o.id
  JOIN shows s ON s.id=oi.show_id
  WHERE s.partner_id=? AND o.status IN ('pending','paid') AND DATE(o.created_at)=CURDATE()
");
$q->execute([$my_partner_id]);
$row = $q->fetch(); if ($row){ $cntOrdersToday=(int)$row['cnt']; $sumSalesToday=(int)$row['amt']; }

// 최근 주문 10건 (상세 요약 포함)
$recent = $pdo->prepare("
  SELECT
    o.id,
    o.status,
    o.total_amount,
    o.created_at,
    u.name AS buyer_name,
    u.email AS buyer_email,
    COUNT(DISTINCT oi.id) AS line_count,
    MIN(sc.starts_at)     AS first_starts_at,
    GROUP_CONCAT(DISTINCT CONCAT(
      s.title, ' · ', DATE_FORMAT(sc.starts_at, '%m/%d %H:%i'), ' · ', st.name, '×', oi.qty
    ) ORDER BY sc.starts_at, st.sort_order, st.id SEPARATOR ' | ') AS items_summary
  FROM orders o
  JOIN users u ON u.id = o.user_id
  JOIN order_items oi ON oi.order_id = o.id
  JOIN shows s       ON s.id = oi.show_id
  JOIN show_schedules sc ON sc.id = oi.schedule_id
  JOIN seat_tiers st ON st.show_id = oi.show_id AND st.id = oi.seat_tier_id
  WHERE s.partner_id = ?
  GROUP BY o.id
  ORDER BY o.id DESC
  LIMIT 10
");
$recent->execute([$my_partner_id]);
$orders = $recent->fetchAll();
?>
<section class="py-8">
  <div class="max-w-5xl mx-auto space-y-6">
    <h1 class="text-2xl font-extrabold">파트너 대시보드</h1>

    <div class="grid sm:grid-cols-3 gap-4">
      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
        <div class="text-xs text-gray-500">내 공연 수</div>
        <div class="text-2xl font-extrabold"><?= $cntShows ?></div>
      </div>
      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
        <div class="text-xs text-gray-500">오늘 주문(건)</div>
        <div class="text-2xl font-extrabold"><?= $cntOrdersToday ?></div>
      </div>
      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
        <div class="text-xs text-gray-500">오늘 매출(원)</div>
        <div class="text-2xl font-extrabold"><?= format_price($sumSalesToday) ?></div>
      </div>
    </div>

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4">
      <div class="flex items-center justify-between">
        <h2 class="font-semibold">최근 주문</h2>
        <a href="/partner/shows_list.php" class="text-sm text-indigo-600 hover:underline">내 공연 관리</a>
      </div>
      <div class="mt-3 divide-y">
        <?php if (empty($orders)): ?>
          <div class="py-6 text-sm text-gray-500">최근 주문이 없습니다.</div>
        <?php else: foreach ($orders as $o): ?>
          <?php
            $status = $o['status'] ?? 'pending';
            $badge = 'bg-gray-100 text-gray-700';
            if ($status==='paid') $badge='bg-emerald-100 text-emerald-700';
            elseif ($status==='cancelled') $badge='bg-rose-100 text-rose-700';
          ?>
          <div class="py-3">
            <div class="flex items-center justify-between gap-4">
              <div class="text-sm flex items-center gap-2">
                <span class="font-semibold">#<?= (int)$o['id'] ?></span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs <?= $badge ?>">
                  <?= h(strtoupper($status)) ?>
                </span>
                <span class="text-gray-500"><?= h(date('Y.m.d H:i', strtotime($o['created_at']))) ?></span>
              </div>
              <div class="text-sm font-semibold">
                <?= format_price((int)$o['total_amount']) ?>
              </div>
            </div>
            <div class="mt-1 text-xs text-gray-700">
              주문자: <?= h($o['buyer_name'] ?? '') ?> (<span class="text-gray-500"><?= h($o['buyer_email'] ?? '') ?></span>)
            </div>
            <?php if (!empty($o['items_summary'])): ?>
              <div class="mt-1 text-xs text-gray-600 leading-relaxed">
                <?= h($o['items_summary']) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>