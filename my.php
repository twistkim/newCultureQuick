<?php require_once __DIR__ . '/inc/header.php'; ?>
<?php
require_login();

$user = user();
$user_id = (int)$user['id'];

// 초대권 잔여
$st = $pdo->prepare("SELECT balance FROM invite_tokens WHERE user_id=?");
$st->execute([$user_id]);
$invite_balance = (int)$st->fetchColumn();

// 주문 페이징
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;

// 총 주문 수
$stc = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=?");
$stc->execute([$user_id]);
$total_orders = (int)$stc->fetchColumn();

$total_pages = max(1, (int)ceil($total_orders / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// 주문 리스트
$sqlOrders = "SELECT id, status, total_amount, coupon_code, coupon_amount, created_at
              FROM orders
              WHERE user_id = :user_id
              ORDER BY id DESC
              LIMIT :limit OFFSET :offset";
$sto = $pdo->prepare($sqlOrders);
$sto->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$sto->bindValue(':limit',  $per_page, PDO::PARAM_INT);
$sto->bindValue(':offset', $offset, PDO::PARAM_INT);
$sto->execute();
$orders = $sto->fetchAll();

$orderIds = array_map(fn($o)=> (int)$o['id'], $orders);

// 주문 아이템들 한 번에 로드 후 묶기
$itemsByOrder = [];
if (!empty($orderIds)) {
  $in = implode(',', array_fill(0, count($orderIds), '?'));
  $sqlItems = "SELECT 
                  oi.order_id, oi.show_id, oi.schedule_id, oi.seat_tier_id, oi.qty, oi.ticket_type, oi.unit_price,
                  s.title, st.name AS tier_name, sc.starts_at
               FROM order_items oi
               JOIN shows s ON s.id = oi.show_id
               JOIN seat_tiers st ON st.show_id = oi.show_id AND st.id = oi.seat_tier_id
               JOIN show_schedules sc ON sc.id = oi.schedule_id
               WHERE oi.order_id IN ($in)
               ORDER BY oi.order_id DESC, sc.starts_at ASC, st.sort_order ASC";
  $sti = $pdo->prepare($sqlItems);
  foreach ($orderIds as $i => $oid) $sti->bindValue($i+1, $oid, PDO::PARAM_INT);
  $sti->execute();
  while ($row = $sti->fetch()) {
    $itemsByOrder[$row['order_id']][] = $row;
  }
}

function status_badge($s) {
  switch ($s) {
    case 'paid':       return '<span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">입금확인</span>';
    case 'pending':    return '<span class="inline-flex items-center rounded-full bg-amber-100 text-amber-700 px-2 py-0.5 text-xs">입금대기</span>';
    case 'cancelled':  return '<span class="inline-flex items-center rounded-full bg-gray-200 text-gray-700 px-2 py-0.5 text-xs">취소</span>';
    default:           return '<span class="inline-flex items-center rounded-full bg-gray-100 text-gray-700 px-2 py-0.5 text-xs">'.h($s).'</span>';
  }
}

function qp_keep(array $override = []): string {
  $keep = $_GET;
  unset($keep['page']);
  $merged = array_merge($keep, $override);
  $qs = http_build_query($merged);
  return $qs ? '?'.$qs : '';
}
?>

<section class="mb-8">
  <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">마이 페이지</h1>
  <p class="text-gray-500 text-sm mt-1"><?= h($user['name']) ?>님의 계정 정보입니다.</p>
</section>

<!-- 상단 카드: 내 정보 / 초대권 잔여 -->
<section class="grid gap-4 sm:grid-cols-2 mb-8">
  <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="flex items-center justify-between">
      <div>
        <div class="text-sm text-gray-500">이메일</div>
        <div class="font-semibold"><?= h($user['email']) ?></div>
      </div>
      <div class="text-xs px-2 py-1 rounded-full bg-indigo-50 text-indigo-700"><?= h(strtoupper($user['role'])) ?></div>
    </div>
  </div>

  <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-5">
    <div class="flex items-center justify-between">
      <div>
        <div class="text-sm text-gray-500">초대권 잔여</div>
        <div class="text-xl font-extrabold text-indigo-700"><?= number_format($invite_balance) ?>장</div>
      </div>
      <div class="text-xs text-gray-400">※ 초대권 결제(INVITE)는 잔여 수량 내에서만 가능</div>
    </div>
  </div>
</section>

<!-- 주문 목록 -->
<section>
  <div class="flex items-center justify-between mb-3">
    <h2 class="text-lg font-semibold">내 주문 (<?= number_format($total_orders) ?>)</h2>
    <?php if ($total_pages > 1): ?>
      <div class="text-sm text-gray-500">페이지 <?= number_format($page) ?> / <?= number_format($total_pages) ?></div>
    <?php endif; ?>
  </div>

  <?php if (empty($orders)): ?>
    <div class="rounded-2xl border bg-white p-10 text-center text-gray-500">
      주문 내역이 없습니다.
      <div class="mt-3">
        <a href="/catalog.php" class="text-indigo-600 hover:underline text-sm">공연 보러가기</a>
      </div>
    </div>
  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($orders as $o): ?>
        <?php
          $oid = (int)$o['id'];
          $created = date('Y.m.d H:i', strtotime($o['created_at']));
          $total   = (int)$o['total_amount'];
          $coupon_label = '';
          if (!empty($o['coupon_code']) && (int)$o['coupon_amount'] > 0) {
            $coupon_label = ' (쿠폰 '.h($o['coupon_code']).' -'.format_price((int)$o['coupon_amount']).')';
          }
        ?>
        <div class="rounded-2xl border bg-white">
          <div class="p-4 flex items-center justify-between gap-4">
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <div class="font-semibold">주문번호 #<?= $oid ?></div>
                <?= status_badge($o['status']) ?>
              </div>
              <div class="text-xs text-gray-500 mt-1"><?= h($created) ?></div>
            </div>
            <div class="text-right">
              <div class="text-sm text-gray-500">합계<?= $coupon_label ?></div>
              <div class="text-lg font-bold"><?= format_price($total) ?></div>
            </div>
          </div>

          <!-- 상세 토글 -->
          <details class="px-4 pb-4">
            <summary class="cursor-pointer select-none text-sm text-indigo-600 hover:underline">상세 보기</summary>
            <div class="mt-3 space-y-2">
              <?php foreach (($itemsByOrder[$oid] ?? []) as $it): ?>
                <?php
                  $dt_label = date('Y.m.d (D) H:i', strtotime($it['starts_at']));
                  $unit = (int)$it['unit_price'];
                  $line = ($it['ticket_type']==='INVITE') ? 0 : $unit * (int)$it['qty'];
                ?>
                <div class="rounded-xl border p-3">
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <a href="/show.php?id=<?= (int)$it['show_id'] ?>" class="font-medium hover:underline line-clamp-1">
                        <?= h($it['title']) ?>
                      </a>
                      <div class="text-xs text-gray-500 mt-0.5">회차 <?= h($dt_label) ?></div>
                      <div class="text-xs text-gray-600">좌석 <?= h($it['tier_name']) ?> · <?= format_price($unit) ?> × <?= (int)$it['qty'] ?></div>
                      <div class="text-[11px] text-gray-500 mt-0.5">타입: <?= h($it['ticket_type']) ?></div>
                    </div>
                    <div class="text-right text-sm font-semibold"><?= format_price($line) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </details>

          <!-- 입금 안내 (pending일 때 노출 예시) -->
          <?php if ($o['status'] === 'pending'): ?>
            <div class="px-4 pb-4">
              <div class="mt-2 text-[13px] text-gray-600 bg-amber-50 border border-amber-100 rounded-xl p-3">
                ※ 무통장입금 안내: 주문번호와 동일한 입금자명으로 24시간 이내 입금해주세요. 입금 확인 후 티켓이 확정됩니다.
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 페이징 -->
    <?php if ($total_pages > 1): ?>
      <nav class="mt-6 flex items-center justify-between">
        <a class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm <?= $page<=1?'pointer-events-none opacity-40':''; ?>"
           href="<?= $page<=1 ? 'javascript:void(0)' : qp_keep(['page'=>$page-1]) ?>">‹ 이전</a>

        <div class="text-sm text-gray-500">Page <?= number_format($page) ?> / <?= number_format($total_pages) ?></div>

        <a class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm <?= $page>=$total_pages?'pointer-events-none opacity-40':''; ?>"
           href="<?= $page>=$total_pages ? 'javascript:void(0)' : qp_keep(['page'=>$page+1]) ?>">다음 ›</a>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/inc/footer.php'; ?>