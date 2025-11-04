<?php require_once __DIR__ . '/inc/header.php'; ?>
<?php
require_login();

// One-time order nonce (idempotency for checkout)
if (empty($_SESSION['order_nonce'])) {
  $_SESSION['order_nonce'] = bin2hex(random_bytes(16));
}

$user = user();
$user_id = (int)$user['id'];

// 1) 카트 존재/가져오기
$pdo->beginTransaction();
try {
  $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE");
  $stmt->execute([$user_id]);
  $cart_id = (int)$stmt->fetchColumn();
  if (!$cart_id) {
    $pdo->commit();
    set_flash('error', '장바구니가 비어 있습니다.');
    redirect('/cart.php');
  }
  $pdo->commit();
} catch (Throwable $e) {
  $pdo->rollBack();
  set_flash('error', '장바구니를 불러오지 못했습니다.');
  redirect('/cart.php');
}

// 2) 라인아이템 조회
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

if (empty($items)) {
  set_flash('error', '결제할 항목이 없습니다.');
  redirect('/cart.php');
}

// 3) 초대권 잔여 (1+1 추정용)
$st2 = $pdo->prepare("SELECT balance FROM invite_tokens WHERE user_id=?");
$st2->execute([$user_id]);
$invite_balance = (int)$st2->fetchColumn();

// 4) 합계/예상 1+1 할인(안내용)
$subtotal = 0;
$one_plus_candidates = [];
foreach ($items as $it) {
  $unit = (int)$it['unit_price'];
  $qty  = (int)$it['qty'];
  if ($it['ticket_type'] === 'INVITE') {
    continue; // 초대권 0원
  }
  $subtotal += $unit * $qty;
  if ($it['ticket_type'] === 'ONE_PLUS_ONE') {
    for ($i=0; $i<$qty; $i++) $one_plus_candidates[] = $unit;
  }
}
$estimated_one_plus_discount = 0;
if (!empty($one_plus_candidates) && count($one_plus_candidates) >= 2 && $invite_balance >= 1) {
  sort($one_plus_candidates, SORT_NUMERIC);
  $estimated_one_plus_discount = $one_plus_candidates[0]; // 최저가 1장 무료
}
$estimated_total = max(0, $subtotal - $estimated_one_plus_discount);
?>

<section class="mb-8">
  <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">결제</h1>
  <p class="text-gray-500 text-sm mt-1">무통장입금으로 주문을 생성합니다. (입금 확인 후 확정)</p>
</section>

<div class="grid gap-8 lg:grid-cols-3">
  <!-- 좌: 주문자 정보 -->
  <div class="lg:col-span-2">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">주문자 정보</h2>
      <form id="checkoutForm" class="space-y-4">
        <?= csrf_input() ?>
        <input type="hidden" name="order_nonce" value="<?= h($_SESSION['order_nonce']) ?>">

        <!-- 초대권 사용 토글 & 코드 입력 -->
        <div class="rounded-2xl border p-4 space-y-3">
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" id="use_invite" name="use_invite" class="h-4 w-4">
            <span class="text-sm font-medium">초대권 사용</span>
          </label>
          <div id="inviteCodesWrap" class="hidden space-y-2">
            <label for="invite_codes" class="block text-sm font-medium text-gray-700">초대권 코드</label>
            <input type="text" name="invite_codes" id="invite_codes"
                   class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                   placeholder="예: AAA111, BBB222 (여러 개는 쉼표로 구분)">
            <p class="text-[11px] text-gray-500">
              • INVITE(초대권) 코드는 무료 티켓 수량만큼 필요합니다. · 1+1 적용은 <b>ONE_PLUS_ONE 코드 1개</b>가 필요합니다.<br>
              • 코드는 대소문자를 구분하지 않으며, 유효성/만료/배정 여부는 결제 생성 시 서버에서 검증됩니다.
            </p>
          </div>
        </div>

        <!-- 쿠폰 코드 (선택) -->
        <div>
          <label for="coupon_code" class="block text-sm font-medium text-gray-700 mb-1">쿠폰 코드 (선택)</label>
          <input type="text" name="coupon_code" id="coupon_code"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="예: COUPON2025">
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">이름</label>
            <input type="text" name="name" value="<?= h($user['name'] ?? '') ?>"
                   class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                   placeholder="홍길동" required>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">연락처</label>
            <input type="tel" name="phone" value=""
                   class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                   placeholder="010-0000-0000" required>
          </div>
        </div>

        <div class="rounded-xl bg-indigo-50/60 border border-indigo-100 p-3 text-[13px] text-indigo-800">
          ※ 무통장입금 안내: 주문번호와 동일한 입금자명으로 <b>24시간 이내</b> 입금해주세요. 입금 확인 시 ‘입금확인’ 상태로 변경됩니다.
        </div>

        <button id="btnSubmit" type="button"
                class="w-full rounded-xl bg-indigo-600 text-white py-3 font-semibold hover:bg-indigo-700">
          주문 생성하기
        </button>

        <p class="text-[11px] text-gray-500">
          * 실제 적용 할인(1+1/쿠폰/초대권), 재고, 마감 시간 등은 서버에서 최종 검증됩니다.
        </p>
      </form>
    </div>
  </div>

  <!-- 우: 주문 요약 -->
  <div>
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6 space-y-3">
      <h2 class="font-semibold text-lg">주문 요약</h2>

      <div class="space-y-3">
        <?php foreach ($items as $it): ?>
          <?php
            $unit = (int)$it['unit_price'];
            $qty  = (int)$it['qty'];
            $line = ($it['ticket_type']==='INVITE') ? 0 : $unit * $qty;
            $dt_label = date('Y.m.d (D) H:i', strtotime($it['starts_at']));
          ?>
          <div class="flex items-start justify-between gap-3 border rounded-xl p-3">
            <div class="min-w-0">
              <div class="font-medium line-clamp-1"><?= h($it['title']) ?></div>
              <div class="text-xs text-gray-500"><?= h($dt_label) ?></div>
              <div class="text-xs text-gray-600"><?= h($it['tier_name']) ?> · <?= format_price($unit) ?> × <?= $qty ?></div>
              <div class="text-[11px] text-gray-500 mt-0.5">타입: <?= h($it['ticket_type']) ?></div>
            </div>
            <div class="text-right text-sm font-semibold"><?= format_price($line) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="flex items-center justify-between text-sm">
        <span class="text-gray-600">상품 합계</span>
        <span class="font-medium"><?= format_price($subtotal) ?></span>
      </div>
      <div class="flex items-center justify-between text-sm">
        <span class="text-gray-600">예상 1+1 할인</span>
        <span class="font-medium <?= $estimated_one_plus_discount>0?'text-indigo-700':''; ?>">
          − <?= format_price($estimated_one_plus_discount) ?>
        </span>
      </div>

      <!-- (선택) 쿠폰 안내 라벨: 실제 적용은 서버에서 -->
      <div class="text-[11px] text-gray-500">
        * 초대권/1+1/쿠폰은 <b>주문 생성 시 서버에서 검증·반영</b>됩니다. (입력한 코드 기준)
      </div>

      <div class="h-px bg-gray-200 my-2"></div>

      <div class="flex items-center justify-between">
        <span class="font-semibold">예상 결제금액</span>
        <span class="text-xl font-extrabold"><?= format_price($estimated_total) ?></span>
      </div>

      <a href="/cart.php" class="block text-center text-sm text-gray-500 underline mt-1">← 장바구니로 돌아가기</a>
    </div>
  </div>
</div>

<script>
const form = document.getElementById('checkoutForm');
const btn  = document.getElementById('btnSubmit');

const chkInvite = document.getElementById('use_invite');
const wrapInvite = document.getElementById('inviteCodesWrap');
const inputInviteCodes = document.getElementById('invite_codes');
const inputCoupon = document.getElementById('coupon_code');

// 토글: 초대권 사용 켜면 코드 입력 필드 표시
if (chkInvite) {
  chkInvite.addEventListener('change', ()=>{
    if (chkInvite.checked) {
      wrapInvite.classList.remove('hidden');
    } else {
      wrapInvite.classList.add('hidden');
    }
  });
}

btn.addEventListener('click', async (e)=>{
  e.preventDefault();
  btn.disabled = true; btn.textContent = '주문 생성 중…';

  const fd = new FormData(form);
  const payload = {
    name:  (fd.get('name') || '').toString().trim(),
    phone: (fd.get('phone') || '').toString().trim(),
    coupon_code: (inputCoupon ? inputCoupon.value.trim() : ''),
    use_invite: !!(chkInvite && chkInvite.checked),
    invite_codes: (inputInviteCodes ? inputInviteCodes.value.trim() : ''),
    csrf_token: (fd.get('csrf_token') || '').toString(),
    order_nonce: (fd.get('order_nonce') || '').toString()
  };

  try {
    const res = await fetch('/api/checkout.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();

    if (!data.ok) {
      alert(data.message || '주문 생성에 실패했습니다.');
      btn.disabled = false; btn.textContent = '주문 생성하기';
      return;
    }

    const url = data.redirect || (`/order_done.php?no=${encodeURIComponent(data.order_id)}`);
    window.location.href = url;
  } catch (err) {
    console.error(err);
    alert('서버 오류가 발생했습니다.');
    btn.disabled = false; btn.textContent = '주문 생성하기';
  }
});
</script>

<?php require_once __DIR__ . '/inc/footer.php'; ?>