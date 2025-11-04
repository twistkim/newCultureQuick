<?php require_once __DIR__ . '/inc/header.php'; ?>
<?php
// ------------------------
// 입력/기본 로드
// ------------------------
$show_id = (int)($_GET['id'] ?? 0);
if ($show_id <= 0) {
  set_flash('error', '잘못된 접근입니다.');
  redirect('/catalog.php');
}

// 공연 로드 (노출 조건)
$stmt = $pdo->prepare("SELECT id, partner_id, title, poster_url, detail_image_url, venue, age_limit, running_time, is_active, admin_hide, created_at
                       FROM shows
                       WHERE id = :id AND is_active=1 AND admin_hide=0
                       LIMIT 1");
$stmt->execute([':id' => $show_id]);
$show = $stmt->fetch();
if (!$show) {
  set_flash('error', '해당 공연을 찾을 수 없습니다.');
  redirect('/catalog.php');
}

// 좌석등급
$stmt = $pdo->prepare("SELECT id AS tier_key, name, price, sort_order, is_active
                       FROM seat_tiers
                       WHERE show_id = :sid AND is_active=1
                       ORDER BY sort_order ASC, price DESC");
$stmt->execute([':sid' => $show['id']]);
$tiers = $stmt->fetchAll();

// 회차 (오늘 00:00 이후 것만 노출 추천)
$stmt = $pdo->prepare("SELECT sc.id, sc.show_id, sc.starts_at, sc.status, sc.cutoff_general_minutes, sc.cutoff_invite_time
                       FROM show_schedules sc
                       WHERE sc.show_id = :sid
                       ORDER BY sc.starts_at ASC");
$stmt->execute([':sid' => $show['id']]);
$schedules = $stmt->fetchAll();

// 회차별 잔여좌석(= capacity - sold)
$inv_stmt = $pdo->prepare("SELECT i.schedule_id, i.seat_tier_id, (i.capacity - i.sold) AS remain
                           FROM inventory i
                           WHERE i.schedule_id IN (
                             SELECT id FROM show_schedules WHERE show_id=:sid
                           )");
$inv_stmt->execute([':sid' => $show['id']]);
$inv_rows = $inv_stmt->fetchAll();

$inventory = []; // [schedule_id][tier_key] = remain
foreach ($inv_rows as $r) {
  $inventory[$r['schedule_id']][$r['seat_tier_id']] = max(0, (int)$r['remain']);
}

// 초대권 잔액(로그인 유저)
$invite_balance = 0;
if (is_logged_in()) {
  $st = $pdo->prepare("SELECT balance FROM invite_tokens WHERE user_id=?");
  $st->execute([user()['id']]);
  $invite_balance = (int)$st->fetchColumn();
}

// 프론트용 데이터 가공
function groupSchedulesByDate(array $schedules): array {
  $g = [];
  foreach ($schedules as $sc) {
    $date = substr($sc['starts_at'], 0, 10); // YYYY-MM-DD
    $g[$date][] = $sc;
  }
  ksort($g);
  return $g;
}
$grouped = groupSchedulesByDate($schedules);
?>

<!-- 상단 정보 -->
<section class="grid gap-8 lg:grid-cols-2">
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    <img src="<?= h($show['poster_url'] ?: '/assets/no_image.webp') ?>" alt="<?= h($show['title']) ?>" class="w-full aspect-[3/4] object-cover">
  </div>

  <div>
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-3"><?= h($show['title']) ?></h1>
    <div class="space-y-2 text-gray-700">
      <p><span class="text-gray-500">장소</span> · <?= h($show['venue']) ?></p>
      <?php if ($show['age_limit']): ?>
        <p><span class="text-gray-500">연령</span> · <?= h($show['age_limit']) ?></p>
      <?php endif; ?>
      <?php if ($show['running_time']): ?>
        <p><span class="text-gray-500">러닝타임</span> · <?= (int)$show['running_time'] ?>분</p>
      <?php endif; ?>
    </div>

    <?php if (!empty($show['detail_image_url'])): ?>
      <div class="mt-6 bg-white rounded-2xl shadow-sm overflow-hidden">
        <img src="<?= h($show['detail_image_url']) ?>" alt="상세 이미지" class="w-full object-cover">
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- 선택 플로우 -->
<section class="mt-10">
  <div class="grid gap-8 lg:grid-cols-3">
    <!-- 좌: Step 1~3 -->
    <div class="lg:col-span-2 space-y-6">

      <!-- Step 1: 날짜 선택 (달력) -->
      <div class="rounded-2xl bg-white shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-semibold text-lg">Step 1) 날짜 선택</h2>
          <span class="text-xs text-gray-500">회차가 있는 날짜만 선택 가능</span>
        </div>

        <div class="flex items-center justify-between mb-3">
          <button id="calPrev" type="button" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-gray-50">‹ 이전</button>
          <div id="calLabel" class="text-sm font-semibold"></div>
          <button id="calNext" type="button" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-gray-50">다음 ›</button>
        </div>

        <!-- 요일 헤더 -->
        <div class="grid grid-cols-7 text-center text-xs text-gray-500 mb-1">
          <div>일</div><div>월</div><div>화</div><div>수</div><div>목</div><div>금</div><div>토</div>
        </div>

        <!-- 달력 그리드 -->
        <div id="calGrid" class="grid grid-cols-7 gap-1"></div>
      </div>

      <!-- Step 2: 회차 선택 -->
      <div class="rounded-2xl bg-white shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-semibold text-lg">Step 2) 회차 선택</h2>
          <span class="text-xs text-gray-500">상태/잔여 좌석을 확인하세요</span>
        </div>
        <div id="timeList" class="grid sm:grid-cols-2 gap-3">
          <!-- 날짜 선택 시 채워짐 -->
          <p class="text-sm text-gray-500 col-span-full" id="timeEmpty">날짜를 먼저 선택하세요.</p>
        </div>
      </div>

      <!-- Step 3: 좌석 선택 -->
      <div class="rounded-2xl bg-white shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-semibold text-lg">Step 3) 좌석 선택</h2>
          <span class="text-xs text-gray-500">티어별 수량을 선택하세요</span>
        </div>
        <div id="seatList" class="space-y-2">
          <?php if (empty($tiers)): ?>
            <p class="text-sm text-gray-500">좌석등급 정보가 없습니다.</p>
          <?php else: ?>
            <?php foreach ($tiers as $t): ?>
              <div class="tier-row flex items-center justify-between rounded-xl border px-3 py-2"
                   data-tier="<?= h($t['tier_key']) ?>"
                   data-price="<?= (int)$t['price'] ?>">
                <div class="flex items-center gap-3">
                  <span class="inline-flex w-10 justify-center rounded-md bg-gray-100 text-gray-700 text-xs py-1"><?= strtoupper(h($t['tier_key'])) ?></span>
                  <div>
                    <div class="font-semibold"><?= h($t['name']) ?></div>
                    <div class="text-xs text-gray-500"><?= format_price((int)$t['price']) ?></div>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <span class="text-xs text-gray-500">잔여 <b class="remain">-</b></span>
                  <div class="inline-flex items-center rounded-lg border">
                    <button class="qty-minus px-2 py-1 text-sm">−</button>
                    <input class="qty w-10 text-center text-sm border-l border-r py-1" type="number" value="0" min="0">
                    <button class="qty-plus px-2 py-1 text-sm">＋</button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <p class="text-right text-sm text-gray-600 mt-2">소계: <b id="subtotal" class="font-semibold">0원</b></p>
      </div>
    </div>

    <!-- 우: 액션 -->
    <div class="space-y-6">
      <div class="rounded-2xl bg-white shadow-sm p-5">
        <div class="space-y-2 text-sm text-gray-600">
          <p>선택 공연: <b><?= h($show['title']) ?></b></p>
          <p>선택 날짜/회차: <span id="summaryDT" class="font-semibold text-gray-800">-</span></p>
          <p>예상 합계(클라이언트 추정): <span id="summaryTotal" class="font-bold">0원</span></p>
        </div>
        <button id="btnAddCart" class="w-full mt-4 rounded-xl bg-indigo-600 text-white py-3 font-semibold hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed">
          장바구니 담기
        </button>
        <p class="text-xs text-gray-500 mt-2">※ 실제 재고/마감은 서버에서 최종 검증됩니다.</p>
      </div>
    </div>
  </div>
</section>

<script>
// ------------------------
// 프론트 상태
// ------------------------
const SHOW_ID = <?= (int)$show['id'] ?>;
const SCHEDULES = <?= json_encode($schedules, JSON_UNESCAPED_UNICODE) ?>;
const INVENTORY = <?= json_encode($inventory, JSON_UNESCAPED_UNICODE) ?>;
const TIERS = <?= json_encode(array_map(fn($t)=>['tier_key'=>$t['tier_key'],'name'=>$t['name'],'price'=>(int)$t['price']], $tiers), JSON_UNESCAPED_UNICODE) ?>;

let selectedDate = null;
let selectedScheduleId = null;

// ------------------------
// 날짜 → 회차 채우기
// ------------------------
const timeList = document.getElementById('timeList');
const timeEmpty = document.getElementById('timeEmpty');

// ===== 캘린더 유틸 =====
const todayStr = new Date().toISOString().slice(0,10); // YYYY-MM-DD
const scheduleDateSet = new Set(SCHEDULES.map(s => s.starts_at.slice(0,10)));

function ymd(d){ return d.toISOString().slice(0,10); }
function fmtMonthLabel(y, m){ return `${y}년 ${String(m+1).padStart(2,'0')}월`; }
function daysInMonth(y, m){ return new Date(y, m+1, 0).getDate(); } // m: 0-11

// 초기 월: 오늘 기준 혹은 최초 가용 날짜
let initDate = new Date();
const futureDates = [...scheduleDateSet].filter(d => d >= todayStr).sort();
if (futureDates.length) {
  const [y,m,dd] = futureDates[0].split('-').map(n=>parseInt(n,10));
  initDate = new Date(y, m-1, dd);
}
let calYear  = initDate.getFullYear();
let calMonth = initDate.getMonth(); // 0-11

const calLabel = document.getElementById('calLabel');
const calGrid  = document.getElementById('calGrid');
const calPrev  = document.getElementById('calPrev');
const calNext  = document.getElementById('calNext');

function renderCalendar(year, month){
  calLabel.textContent = fmtMonthLabel(year, month);
  calGrid.innerHTML = '';

  const first = new Date(year, month, 1);
  const startWeekday = first.getDay(); // 0=Sun
  const totalDays = daysInMonth(year, month);

  // 앞 여백(이전달 비움칸)
  for (let i=0;i<startWeekday;i++){
    const empty = document.createElement('div');
    empty.className = 'h-10 sm:h-12';
    calGrid.appendChild(empty);
  }

  for (let d=1; d<=totalDays; d++){
    const dateObj = new Date(year, month, d);
    const dStr = ymd(dateObj);
    const hasSchedule = scheduleDateSet.has(dStr);
    const isPast = (dStr < todayStr);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.dataset.date = dStr;

    btn.className = [
      'h-10 sm:h-12 w-full rounded-lg border text-sm',
      'flex items-center justify-center',
      hasSchedule ? 'border-gray-200 hover:border-indigo-400' : 'border-dashed border-gray-200',
      (isPast || !hasSchedule) ? 'opacity-40 cursor-not-allowed' : '',
      (selectedDate === dStr) ? 'border-indigo-500 bg-indigo-50' : ''
    ].join(' ');

    // 점 표시 (스케줄 있음)
    const dot = hasSchedule ? '<span class="absolute right-1.5 top-1.5 inline-block h-1.5 w-1.5 rounded-full bg-indigo-500"></span>' : '';

    btn.innerHTML = `<span class="relative">${d}${dot}</span>`;
    btn.disabled = (isPast || !hasSchedule);

    btn.addEventListener('click', ()=>{
      // 선택 상태 토글
      calGrid.querySelectorAll('button').forEach(b => b.classList.remove('border-indigo-500','bg-indigo-50'));
      btn.classList.add('border-indigo-500','bg-indigo-50');
      selectedDate = dStr;
      renderTimes(selectedDate);  // 기존 Step 2 렌더 함수 재사용
    });

    calGrid.appendChild(btn);
  }
}

// 초기 렌더 + 초기 선택(가능하면 첫 가용날짜)
renderCalendar(calYear, calMonth);
if (futureDates.length){
  selectedDate = futureDates[0];
  // 초기 강조
  const initiallySelected = [...calGrid.querySelectorAll('button')].find(b => b.dataset.date === selectedDate);
  if (initiallySelected){
    initiallySelected.classList.add('border-indigo-500','bg-indigo-50');
  }
  renderTimes(selectedDate);
}

// 이전/다음 월 이동
calPrev.addEventListener('click', ()=>{
  if (calMonth === 0){ calMonth = 11; calYear--; } else { calMonth--; }
  renderCalendar(calYear, calMonth);
});
calNext.addEventListener('click', ()=>{
  if (calMonth === 11){ calMonth = 0; calYear++; } else { calMonth++; }
  renderCalendar(calYear, calMonth);
});

function renderTimes(dateStr){
  timeList.innerHTML = '';
  selectedScheduleId = null;
  document.getElementById('summaryDT').textContent = '-';
  // 해당 날짜의 회차만
  const filtered = SCHEDULES.filter(s => s.starts_at.startsWith(dateStr));
  if (filtered.length === 0) {
    timeEmpty.classList.remove('hidden');
    timeEmpty.textContent = '선택한 날짜의 회차가 없습니다.';
    return;
  }
  timeEmpty.classList.add('hidden');

  filtered.forEach(sc=>{
    const dt = new Date(sc.starts_at.replace(' ','T'));
    const hm = dt.toTimeString().slice(0,5);
    const inv = INVENTORY[sc.id] || {};
    let remainTotal = 0;
    TIERS.forEach(t=>{ remainTotal += (inv[t.tier_key] || 0); });

    const statusBadge = (()=>{
      if (sc.status === 'sold_out') return '<span class="ml-2 text-xs rounded-full bg-gray-200 px-2 py-0.5">매진</span>';
      if (sc.status === 'closed') return '<span class="ml-2 text-xs rounded-full bg-rose-100 text-rose-700 px-2 py-0.5">마감</span>';
      return '<span class="ml-2 text-xs rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5">판매중</span>';
    })();

    const disabled = (sc.status !== 'on_sale' || remainTotal <= 0);

    const el = document.createElement('button');
    el.className = 'time-btn flex items-center justify-between rounded-xl border px-3 py-3 text-sm hover:border-indigo-400 ' +
                   (disabled ? 'opacity-40 cursor-not-allowed' : '');
    el.disabled = disabled;
    el.dataset.sid = sc.id;
    el.innerHTML = `
      <div class="text-left">
        <div class="font-semibold">${hm} ${statusBadge}</div>
        <div class="text-xs text-gray-500">잔여 ${remainTotal}석</div>
      </div>
      <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor"><path d="M7 5l5 5-5 5"/></svg>
    `;
    el.addEventListener('click', ()=>{
      document.querySelectorAll('.time-btn').forEach(x=>x.classList.remove('border-indigo-500','bg-indigo-50'));
      el.classList.add('border-indigo-500','bg-indigo-50');
      selectedScheduleId = parseInt(el.dataset.sid);
      const label = `${dateStr} ${hm}`;
      document.getElementById('summaryDT').textContent = label;
      updateRemainForSchedule(selectedScheduleId);
      updateTotals();
    });

    timeList.appendChild(el);
  });
}

// ------------------------
// 좌석 수량/잔여/합계
// ------------------------
const seatRows = document.querySelectorAll('.tier-row');
seatRows.forEach(row=>{
  const minus = row.querySelector('.qty-minus');
  const plus  = row.querySelector('.qty-plus');
  const input = row.querySelector('.qty');

  minus.addEventListener('click', ()=>{ input.value = Math.max(0, parseInt(input.value||'0')-1); updateTotals(); });
  plus.addEventListener('click',  ()=>{ input.value = Math.max(0, parseInt(input.value||'0')+1); updateTotals(); });
  input.addEventListener('input', ()=>{ input.value = Math.max(0, parseInt(input.value||'0')); updateTotals(); });
});

function updateRemainForSchedule(sid){
  seatRows.forEach(row=>{
    const tier = row.dataset.tier;
    const remain = (INVENTORY[sid] && INVENTORY[sid][tier]) ? INVENTORY[sid][tier] : 0;
    row.querySelector('.remain').textContent = remain;
    // 선택 수량이 잔여 초과면 잘라냄
    const input = row.querySelector('.qty');
    if (parseInt(input.value||'0') > remain) input.value = remain;
  });
}

// 합계 (클라이언트 추정)
function updateTotals(){
  let subtotal = 0;
  const items = getSelectedItems();
  items.forEach(it => { subtotal += it.price * it.qty; });
  document.getElementById('subtotal').textContent = toKRW(subtotal);
  document.getElementById('summaryTotal').textContent = toKRW(subtotal);
}

function getSelectedItems(){
  const arr = [];
  seatRows.forEach(row=>{
    const qty = parseInt(row.querySelector('.qty').value||'0');
    if (qty > 0) {
      arr.push({
        tier_key: row.dataset.tier,
        qty: qty,
        price: parseInt(row.dataset.price || '0')
      });
    }
  });
  return arr;
}

function toKRW(n){
  return new Intl.NumberFormat('ko-KR').format(n) + '원';
}


// ------------------------
// 장바구니 담기
// ------------------------
document.getElementById('btnAddCart').addEventListener('click', async ()=>{
  const items = getSelectedItems().map(({tier_key, qty}) => ({tier_key, qty}));

  if (!selectedScheduleId) { alert('회차를 선택해주세요.'); return; }
  if (items.length === 0) { alert('수량을 선택해주세요.'); return; }

  const payload = {
    show_id: SHOW_ID,
    schedule_id: selectedScheduleId,
    items: items
  };

  try {
    const res = await fetch('/api/cart_add.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.ok) {
      alert(data.message || '장바구니 담기에 실패했습니다.');
      return;
    }
    // 카트 카운트 갱신 (헤더의 배지 숫자 반영)
    const cartLink = document.querySelector('a[href="/cart.php"] span');
    if (cartLink) cartLink.textContent = data.cart_count || 0;

    // ✅ 담기 성공 후 바로 장바구니로 이동
    window.location.href = '/cart.php';
  } catch (e) {
    console.error(e);
    alert('서버 오류가 발생했습니다.');
  }
});

</script>

<?php require_once __DIR__ . '/inc/footer.php'; ?>