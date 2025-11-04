<?php require_once __DIR__ . '/inc/header.php'; ?>
<?php
require_login();

// 1) 카트 로드 (없으면 생성)
$user_id = user()['id'];
$pdo->beginTransaction();
try {
  $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE");
  $stmt->execute([$user_id]);
  $cart_id = (int)$stmt->fetchColumn();

  if (!$cart_id) {
    $pdo->prepare("INSERT INTO carts (user_id) VALUES (?)")->execute([$user_id]);
    $cart_id = (int)$pdo->lastInsertId();
  }
  $pdo->commit();
} catch (Throwable $e) {
  $pdo->rollBack();
  set_flash('error','장바구니를 불러오지 못했습니다.');
  redirect('/');
}

// 2) 라인 아이템 조회
$sql = "SELECT
          ci.id,
          ci.show_id, ci.schedule_id, ci.seat_tier_id, ci.qty, ci.ticket_type, ci.unit_price,
          s.title, s.venue,
          st.name AS tier_name, st.price AS tier_price,
          sc.starts_at
        FROM cart_items ci
        JOIN shows s ON s.id = ci.show_id
        JOIN seat_tiers st ON st.show_id = ci.show_id AND st.id = ci.seat_tier_id
        JOIN show_schedules sc ON sc.id = ci.schedule_id
        WHERE ci.cart_id = ?
        ORDER BY sc.starts_at ASC, st.sort_order ASC";
$st = $pdo->prepare($sql);
$st->execute([$cart_id]);
$items = $st->fetchAll();

// 3) 합계(간단): 라인 금액의 합
$subtotal = 0;
foreach ($items as $it) {
  $unit = (int)$it['unit_price'];
  $qty  = (int)$it['qty'];
  $subtotal += ($unit * $qty);
}
$estimated_total = $subtotal; // 할인은 체크아웃에서 코드 기준으로 반영
?>

<section class="mb-8">
  <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">장바구니</h1>
  <p class="text-gray-500 text-sm mt-1">예상 합계는 안내용이며, 실제 할인/마감/재고는 결제 단계에서 최종 검증됩니다.</p>
</section>

<?php if (empty($items)): ?>
  <div class="rounded-2xl border bg-white p-10 text-center text-gray-500">
    장바구니가 비어 있습니다.
    <div class="mt-3">
      <a href="/catalog.php" class="text-indigo-600 hover:underline text-sm">공연 보러가기</a>
    </div>
  </div>
<?php else: ?>
  <div class="grid gap-8 lg:grid-cols-3">
    <!-- 아이템 리스트 -->
    <div class="lg:col-span-2 space-y-4">
      <?php foreach ($items as $it): ?>
        <?php
          $unit = (int)$it['unit_price'];
          $qty  = (int)$it['qty'];
          $line_price = $unit * $qty;
          $dt_label = date('Y.m.d (D) H:i', strtotime($it['starts_at']));
        ?>
        <div class="rounded-2xl border bg-white p-4">
          <div class="flex items-start justify-between gap-4" data-row data-show-id="<?= (int)$it['show_id'] ?>" data-schedule-id="<?= (int)$it['schedule_id'] ?>" data-tier-id="<?= h($it['seat_tier_id']) ?>" data-item-id="<?= (int)$it['id'] ?>">
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <a href="/show.php?id=<?= (int)$it['show_id'] ?>" class="font-semibold hover:underline line-clamp-1"><?= h($it['title']) ?></a>
              </div>
              <div class="mt-1 text-sm text-gray-600">
                <span class="mr-2">회차</span><b><?= h($dt_label) ?></b>
              </div>
              <div class="text-sm text-gray-600">
                <span class="mr-2">좌석</span><?= h($it['tier_name']) ?> · <?= format_price($unit) ?>
              </div>
            </div>

            <div class="flex items-center gap-3">
              <div class="inline-flex items-center rounded-lg border">
                <button class="btn-qty px-2 py-1 text-sm"
                        data-show-id="<?= (int)$it['show_id'] ?>"
                        data-schedule-id="<?= (int)$it['schedule_id'] ?>"
                        data-tier-id="<?= h($it['seat_tier_id']) ?>"
                        data-item-id="<?= (int)$it['id'] ?>"
                        data-delta="-1">−</button>
                <input class="qty w-12 text-center text-sm border-l border-r py-1"
                       type="number"
                       value="<?= $qty ?>"
                       min="1"
                       data-show-id="<?= (int)$it['show_id'] ?>"
                       data-schedule-id="<?= (int)$it['schedule_id'] ?>"
                       data-tier-id="<?= h($it['seat_tier_id']) ?>"
                       data-item-id="<?= (int)$it['id'] ?>">
                <button class="btn-qty px-2 py-1 text-sm"
                        data-show-id="<?= (int)$it['show_id'] ?>"
                        data-schedule-id="<?= (int)$it['schedule_id'] ?>"
                        data-tier-id="<?= h($it['seat_tier_id']) ?>"
                        data-item-id="<?= (int)$it['id'] ?>"
                        data-delta="1">＋</button>
              </div>

              <div class="w-24 text-right">
                <div class="font-semibold"><?= format_price($unit * $qty) ?></div>
              </div>

              <button class="btn-remove text-rose-600 text-sm underline"
                      data-show-id="<?= (int)$it['show_id'] ?>"
                      data-schedule-id="<?= (int)$it['schedule_id'] ?>"
                      data-tier-id="<?= h($it['seat_tier_id']) ?>"
                      data-item-id="<?= (int)$it['id'] ?>">삭제</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 요약/결제 -->
    <div>
      <div class="rounded-2xl border bg-white p-5 space-y-3">
        <h2 class="font-semibold text-lg">주문 요약</h2>

        <div class="flex items-center justify-between text-sm">
          <span class="text-gray-600">상품 합계</span>
          <span class="font-medium"><?= format_price($subtotal) ?></span>
        </div>

        <div class="h-px bg-gray-200 my-2"></div>

        <div class="flex items-center justify-between">
          <span class="font-semibold">예상 결제금액</span>
          <span class="text-xl font-extrabold"><?= format_price($estimated_total) ?></span>
        </div>

        <a href="/checkout.php" class="block w-full text-center rounded-xl bg-indigo-600 text-white py-3 font-semibold hover:bg-indigo-700 mt-3">
          결제하기
        </a>

        <p class="text-[11px] text-gray-500">
          * 초대권/쿠폰/재고/마감은 <b>결제 단계</b>에서 코드 기준으로 최종 반영됩니다.
        </p>
      </div>

      <!-- (선택) 쿠폰 입력: 추후 API 연동 시 사용 -->
      <!--
      <div class="rounded-2xl border bg-white p-5 mt-4">
        <div class="flex gap-2">
          <input id="couponCode" type="text" class="flex-1 rounded-lg border px-3 py-2 text-sm" placeholder="쿠폰 코드 입력">
          <button id="btnApplyCoupon" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">적용</button>
        </div>
        <p id="couponMsg" class="text-[12px] text-gray-500 mt-2"></p>
      </div>
      -->
    </div>
  </div>
<?php endif; ?>

<script>
const cartId = <?= (int)$cart_id ?>;

async function apiUpdateQty(item_id, show_id, schedule_id, seat_tier_id, qty){
  const res = await fetch('/api/cart_update_qty.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ item_id, show_id, schedule_id, seat_tier_id, qty })
  });
  return res.json();
}

async function apiRemove(item_id, show_id, schedule_id, seat_tier_id){
  const res = await fetch('/api/cart_remove.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ item_id, show_id, schedule_id, seat_tier_id })
  });
  return res.json();
}

function refreshBadge(count){
  const badge = document.querySelector('a[href="/cart.php"] span');
  if (badge) badge.textContent = count || 0;
}

document.querySelectorAll('.btn-qty').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    const item_id = parseInt(btn.dataset.itemId,10);
    const show_id = parseInt(btn.dataset.showId,10);
    const schedule_id = parseInt(btn.dataset.scheduleId,10);
    const tier_id = btn.dataset.tierId;
    const delta = parseInt(btn.dataset.delta,10) || 0;

    const input = document.querySelector('.qty[data-show-id="'+show_id+'"][data-schedule-id="'+schedule_id+'"][data-tier-id="'+tier_id+'"]');
    let val = Math.max(1, (parseInt(input.value||'1',10) + delta));
    input.value = val;

    try {
      const data = await apiUpdateQty(item_id, show_id, schedule_id, tier_id, val);
      if (!data.ok) { alert(data.message||'수량 변경 실패'); return; }
      refreshBadge(data.cart_count);
      location.reload();
    } catch(e){ console.error(e); alert('서버 오류'); }
  });
});

document.querySelectorAll('.qty').forEach(input=>{
  input.addEventListener('change', async ()=>{
    const item_id = parseInt(input.dataset.itemId,10);
    const show_id = parseInt(input.dataset.showId,10);
    const schedule_id = parseInt(input.dataset.scheduleId,10);
    const tier_id = input.dataset.tierId;
    let val = Math.max(1, parseInt(input.value||'1',10));
    input.value = val;
    try {
      const data = await apiUpdateQty(item_id, show_id, schedule_id, tier_id, val);
      if (!data.ok) { alert(data.message||'수량 변경 실패'); return; }
      refreshBadge(data.cart_count);
      location.reload();
    } catch(e){ console.error(e); alert('서버 오류'); }
  });
});

document.querySelectorAll('.btn-remove').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    if (!confirm('해당 항목을 삭제하시겠습니까?')) return;
    const item_id = parseInt(btn.dataset.itemId,10);
    const show_id = parseInt(btn.dataset.showId,10);
    const schedule_id = parseInt(btn.dataset.scheduleId,10);
    const tier_id = btn.dataset.tierId;
    try {
      const data = await apiRemove(item_id, show_id, schedule_id, tier_id);
      if (!data.ok) { alert(data.message||'삭제 실패'); return; }
      refreshBadge(data.cart_count);
      location.reload();
    } catch(e){ console.error(e); alert('서버 오류'); }
  });
});
</script>

<?php require_once __DIR__ . '/inc/footer.php'; ?>