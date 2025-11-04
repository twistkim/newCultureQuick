<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

// 파트너 목록 (승인된 파트너 우선)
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
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">공연 등록</h1>
      <p class="text-sm text-gray-500 mt-1">새 공연을 생성하고 파트너를 지정하세요.</p>
    </div>
    <a href="/admin/shows_list.php" class="text-sm underline">← 목록으로</a>
  </div>
</section>

<form id="showForm" class="grid gap-6 lg:grid-cols-3" enctype="multipart/form-data">
  <?= csrf_input() ?>

  <!-- 좌: 기본 정보 -->
  <div class="lg:col-span-2 space-y-6">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">기본 정보</h2>

      <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-sm font-medium mb-1">제목</label>
          <input type="text" name="title" required
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="연극 제목">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">파트너</label>
          <select name="partner_id" required
                  class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">— 파트너 선택 —</option>
            <?php foreach ($partners as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= h($p['name']) ?> (<?= h($p['email']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">장소</label>
          <input type="text" name="venue"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="극장명">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">관람 연령</label>
          <input type="number" name="age_limit" min="0"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="예: 15">
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">러닝타임(분)</label>
          <input type="number" name="running_time" min="1"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="예: 120">
        </div>

        <div class="sm:col-span-2 flex items-center gap-4">
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4">
            <span class="text-sm">노출</span>
          </label>
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="admin_hide" value="1" class="h-4 w-4">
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
          <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp"
                 class="w-full rounded-xl border px-3 py-2 text-sm">
          <div class="mt-2 text-xs text-gray-500">권장: JPG/PNG/WEBP, 2MB 이하</div>
          <img id="previewPoster" class="mt-3 rounded-xl border hidden max-h-60" alt="">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">상세 이미지</label>
          <input type="file" name="detail_image" accept=".jpg,.jpeg,.png,.webp"
                 class="w-full rounded-xl border px-3 py-2 text-sm">
          <div class="mt-2 text-xs text-gray-500">권장: JPG/PNG/WEBP, 3MB 이하</div>
          <img id="previewDetail" class="mt-3 rounded-xl border hidden max-h-60" alt="">
        </div>
      </div>
    </div>
  </div>

  <!-- 우: 액션/가이드 -->
  <div class="space-y-6">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">다음 단계</h2>
      <ol class="list-decimal list-inside text-sm text-gray-700 space-y-1">
        <li>등록 후 좌석등급, 회차, 재고를 설정하세요.</li>
        <li>필요 시 <span class="font-medium">대량 업로드</span>를 활용하세요.</li>
      </ol>
    </div>

    <button id="btnSave" type="submit"
            class="w-full rounded-xl bg-indigo-600 text-white py-3 font-semibold hover:bg-indigo-700">
      공연 등록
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
  // API 계약: /api/shows/save.php (id?, title, partner_id, venue, age_limit, running_time, is_active, admin_hide, poster?, detail_image?)
  try {
    const res = await fetch('/api/shows/save.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.ok) throw new Error(data.message || '저장 실패');

    window.location.href = `/admin/shows_edit.php?id=${encodeURIComponent(data.id)}`;
  } catch (err) {
    alert(err.message || '서버 오류가 발생했습니다.');
    btn.disabled = false; btn.textContent = '공연 등록';
  }
});
</script>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>