<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

$show_id = (int)($_GET['id'] ?? 0);
if ($show_id <= 0) {
  set_flash('error','잘못된 접근입니다.');
  redirect('/admin/shows_list.php');
}

// 공연 로드
$st = $pdo->prepare("SELECT id, partner_id, title, poster_url, detail_image_url, venue, age_limit, running_time, is_active, admin_hide, created_at, updated_at
                     FROM shows WHERE id=? LIMIT 1");
$st->execute([$show_id]);
$show = $st->fetch();
if (!$show) {
  set_flash('error','공연을 찾을 수 없습니다.');
  redirect('/admin/shows_list.php');
}

// 파트너 목록
$partners = $pdo->query("
  SELECT p.id, p.name, u.email
  FROM partners p
  JOIN users u ON u.id = p.user_id
  WHERE p.status='approved'
  ORDER BY p.name ASC
")->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">공연 수정 #<?= (int)$show['id'] ?></h1>
      <p class="text-sm text-gray-500 mt-1">기본 정보 변경 및 이미지 교체가 가능합니다.</p>
    </div>
    <a href="/admin/shows_list.php" class="text-sm underline">← 목록으로</a>
  </div>
</section>

<form id="showForm" class="grid gap-6 lg:grid-cols-3" enctype="multipart/form-data">
  <?= csrf_input() ?>
  <input type="hidden" name="id" value="<?= (int)$show['id'] ?>">

  <!-- 좌: 기본 정보 -->
  <div class="lg:col-span-2 space-y-6">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">기본 정보</h2>

      <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-sm font-medium mb-1">제목</label>
          <input type="text" name="title" value="<?= h($show['title']) ?>" required
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">파트너</label>
          <select name="partner_id" required
                  class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <?php foreach ($partners as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= ((int)$p['id'] === (int)$show['partner_id'])?'selected':''; ?>>
                <?= h($p['name']) ?> (<?= h($p['email']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">장소</label>
          <input type="text" name="venue" value="<?= h($show['venue']) ?>"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">관람 연령</label>
          <input type="number" name="age_limit" min="0" value="<?= (int)$show['age_limit'] ?>"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">러닝타임(분)</label>
          <input type="number" name="running_time" min="1" value="<?= (int)$show['running_time'] ?>"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="sm:col-span-2 flex items-center gap-4">
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4" <?= ((int)$show['is_active']===1)?'checked':''; ?>>
            <span class="text-sm">노출</span>
          </label>
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="admin_hide" value="1" class="h-4 w-4" <?= ((int)$show['admin_hide']===1)?'checked':''; ?>>
            <span class="text-sm">관리자 숨김</span>
          </label>
        </div>
      </div>
    </div>

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">이미지 업로드</h2>
      <div class="grid sm:grid-cols-2 gap-6">
        <div>
          <label class="block text-sm font-medium mb-1">포스터 이미지</label>
          <?php if (!empty($show['poster_url'])): ?>
            <img src="<?= h($show['poster_url']) ?>" class="rounded-xl border mb-2 max-h-60" alt="poster">
          <?php endif; ?>
          <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-xl border px-3 py-2 text-sm">
          <div class="mt-2 text-xs text-gray-500">업로드시 기존 이미지를 교체합니다.</div>
          <img id="previewPoster" class="mt-3 rounded-xl border hidden max-h-60" alt="">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">상세 이미지</label>
          <?php if (!empty($show['detail_image_url'])): ?>
            <img src="<?= h($show['detail_image_url']) ?>" class="rounded-xl border mb-2 max-h-60" alt="detail">
          <?php endif; ?>
          <input type="file" name="detail_image" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-xl border px-3 py-2 text-sm">
          <div class="mt-2 text-xs text-gray-500">업로드시 기존 이미지를 교체합니다.</div>
          <img id="previewDetail" class="mt-3 rounded-xl border hidden max-h-60" alt="">
        </div>
      </div>
    </div>
  </div>

  <!-- 좌: 좌석등급/회차 관리 탭 -->
  <div class="lg:col-span-2 space-y-6">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100">
      <div class="border-b px-4 sm:px-6 pt-4">
        <div class="flex items-center gap-2">
          <button type="button" data-tab="tiers" class="tab-btn active rounded-lg px-4 py-2 text-sm font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100">좌석등급</button>
          <button type="button" data-tab="schedules" class="tab-btn rounded-lg px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">회차</button>
          <button type="button" data-tab="inventory" class="tab-btn rounded-lg px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">재고</button>
        </div>
      </div>
      <div class="p-4 sm:p-6">
        <div id="tab-content-tiers">
          <?php
            // 좌석등급 탭 파셜 (관리자/파트너 공용)
            $show = $show ?? ['id'=>(int)($_GET['id']??0)];
            include __DIR__ . '/_partials/tab_seat_tiers.php';
          ?>
        </div>
        <div id="tab-content-schedules" class="hidden">
          <?php
            // 회차 탭 파셜 (관리자/파트너 공용)
            $show = $show ?? ['id'=>(int)($_GET['id']??0)];
            include __DIR__ . '/_partials/tab_schedules.php';
          ?>
        </div>
        <div id="tab-content-inventory" class="hidden">
          <?php
            // 재고 탭 파셜 (관리자/파트너 공용)
            $show = $show ?? ['id'=>(int)($_GET['id']??0)];
            include __DIR__ . '/_partials/tab_inventory.php';
          ?>
        </div>
      </div>
    </div>
  </div>

  <script>
  // 간단 탭 스위처
  (function(){
    const btns = document.querySelectorAll('.tab-btn');
    const panes = {
      tiers: document.getElementById('tab-content-tiers'),
      schedules: document.getElementById('tab-content-schedules'),
      inventory: document.getElementById('tab-content-inventory')
    };
    btns.forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const key = btn.dataset.tab;
        // 버튼 상태
        btns.forEach(b=>{
          b.classList.remove('active','text-indigo-700','bg-indigo-50','hover:bg-indigo-100');
          b.classList.add('text-gray-700','hover:bg-gray-50');
        });
        btn.classList.add('active','text-indigo-700','bg-indigo-50');
        btn.classList.remove('text-gray-700');

        // 패널 전환
        Object.keys(panes).forEach(k=>{
          if (k===key) panes[k].classList.remove('hidden');
          else panes[k].classList.add('hidden');
        });
      });
    });
  })();
  </script>

  <!-- 우: 액션/도구 -->
  <div class="space-y-6">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-3">도구</h2>
      <button id="btnSync" type="button"
              class="w-full rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">
        재고 스켈레톤 생성(미래 회차×티어 조합)
      </button>
      <p class="text-[11px] text-gray-500 mt-2">
        * 버튼 클릭 시 <code>/api/shows/sync_inventory.php</code>로 요청하여 미래 회차에 대한 모든 티어 조합(capacity=0)을 생성합니다.
      </p>
    </div>

    <button id="btnSave" type="submit"
            class="w-full rounded-xl bg-indigo-600 text-white py-3 font-semibold hover:bg-indigo-700">
      변경사항 저장
    </button>
  </div>
</form>

<script>
function bindPreview(input, imgEl){
  input.addEventListener('change', ()=>{
    const f = input.files && input.files[0];
    if (!f) { imgEl.classList.add('hidden'); return; }
    const url = URL.createObjectURL(f);
    imgEl.src = url; imgEl.classList.remove('hidden');
  });
}
bindPreview(document.querySelector('input[name="poster"]'), document.getElementById('previewPoster'));
bindPreview(document.querySelector('input[name="detail_image"]'), document.getElementById('previewDetail'));

const form = document.getElementById('showForm');
const btn  = document.getElementById('btnSave');

form.addEventListener('submit', async (e)=>{
  e.preventDefault();
  btn.disabled = true; btn.textContent = '저장 중…';

  const fd = new FormData(form);
  try {
    const res = await fetch('/api/shows/save.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.ok) throw new Error(data.message || '저장 실패');

    // 머무르며 새 데이터 반영
    window.location.href = `/admin/shows_edit.php?id=${encodeURIComponent(data.id)}`;
  } catch (err) {
    alert(err.message || '서버 오류가 발생했습니다.');
    btn.disabled = false; btn.textContent = '변경사항 저장';
  }
});

// 재고 스켈레톤 생성
document.getElementById('btnSync').addEventListener('click', async ()=>{
  if (!confirm('미래 회차 × 모든 티어 조합을 생성합니다. 진행할까요?')) return;
  try {
    const res = await fetch('/api/shows/sync_inventory.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ show_id: <?= (int)$show['id'] ?>, csrf_token: '<?= h(csrf_token()) ?>' })
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.message || '동기화 실패');
    alert('재고 스켈레톤을 생성했습니다.');
  } catch (e) {
    alert(e.message || '서버 오류가 발생했습니다.');
  }
});
</script>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>