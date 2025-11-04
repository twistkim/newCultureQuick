<?php require_once __DIR__ . '/inc/header.php'; ?>

<section class="relative text-center">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-b from-indigo-50 to-white shadow-sm border-0 ring-0 outline-none">
      <div class="py-16 sm:py-24">
        <h1 class="text-3xl sm:text-5xl font-extrabold mb-6">
          오늘, <span class="text-indigo-600">어떤 공연</span>이 끌리시나요?
        </h1>
        <p class="text-gray-600 mb-10 max-w-2xl mx-auto">컬쳐퀵과 함께, 취향에 맞는 연극·뮤지컬을 쉽게 찾아보세요.</p>

        <button id="btnRecommend"
          class="rounded-full bg-indigo-600 text-white px-8 py-3 text-lg font-semibold shadow hover:bg-indigo-700 transition">
          🎭 AI로 공연 추천받기
        </button>
      </div>
    </div>
  </div>
</section>

<!-- Recommendation Result -->
<section id="recommendResult" class="hidden max-w-4xl mx-auto text-center my-12">
  <h2 class="text-xl font-bold text-gray-800 mb-4">AI 추천 결과</h2>
  <div id="recommendCard" class="inline-block"></div>
</section>

<!-- Latest Shows Grid -->
<section class="py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold">최신 공연</h2>
      <a href="/catalog.php" class="text-sm text-indigo-600 hover:underline">전체보기 →</a>
    </div>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <?php
      // 최신 공연 6개
      $stmt = $pdo->query("SELECT id, title, poster_url, venue FROM shows WHERE is_active=1 AND admin_hide=0 ORDER BY created_at DESC LIMIT 6");
      $shows = $stmt->fetchAll();
      foreach ($shows as $show): ?>
        <div class="bg-white rounded-2xl shadow-sm hover:shadow-md transition overflow-hidden">
          <a href="/show.php?id=<?= $show['id'] ?>">
            <img src="<?= h($show['poster_url']) ?>" alt="<?= h($show['title']) ?>" class="w-full h-64 object-cover"/>
            <div class="p-4 text-left">
              <h3 class="font-semibold text-lg mb-1 truncate"><?= h($show['title']) ?></h3>
              <p class="text-sm text-gray-500"><?= h($show['venue']) ?></p>
            </div>
          </a>
        </div>
      <?php endforeach; ?>

      <?php if (empty($shows)): ?>
        <p class="text-gray-500">등록된 공연이 아직 없습니다.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- AI 추천 모달 -->
<div id="modalRecommend" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40">
  <div class="bg-white rounded-2xl shadow-lg w-full max-w-lg p-6 relative">
    <button onclick="closeModal()" class="absolute right-4 top-4 text-gray-400 hover:text-gray-600">
      ✕
    </button>
    <h3 class="text-xl font-semibold mb-4">AI로 공연 추천받기</h3>
    <p class="text-sm text-gray-500 mb-4">요즘 관심 있는 키워드를 입력해 주세요. (예: 코미디, 감동, 가족)</p>
    <textarea id="inputPrompt" rows="3" class="w-full border rounded-lg p-3 text-sm" placeholder="키워드를 입력하세요..."></textarea>

    <div class="flex justify-end gap-3 mt-5">
      <button onclick="closeModal()" class="px-4 py-2 text-sm rounded border">취소</button>
      <button id="btnSendPrompt" class="px-5 py-2 text-sm rounded bg-indigo-600 text-white hover:bg-indigo-700">추천받기</button>
    </div>

    <div id="recommendLoading" class="hidden text-center mt-6 text-gray-500">AI가 공연을 찾는 중입니다...</div>
  </div>
</div>

<script>
const modal = document.getElementById('modalRecommend');
const btn = document.getElementById('btnRecommend');
const btnSend = document.getElementById('btnSendPrompt');
const loading = document.getElementById('recommendLoading');
const resultSection = document.getElementById('recommendResult');
const resultCard = document.getElementById('recommendCard');

btn.addEventListener('click', () => modal.classList.remove('hidden'));
function closeModal(){ modal.classList.add('hidden'); }

btnSend.addEventListener('click', async () => {
  const prompt = document.getElementById('inputPrompt').value.trim();
  if (!prompt) return alert('키워드를 입력해주세요!');
  loading.classList.remove('hidden');
  btnSend.disabled = true;

  try {
    const res = await fetch('/api/recommend.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({prompt})
    });
    const data = await res.json();
    loading.classList.add('hidden');
    btnSend.disabled = false;

    if (!data.ok) return alert(data.message || '추천 실패');
    const id = data.recommended_show_id;
    const title = data.title || '추천된 공연';
    const poster = data.poster_url || '/assets/no_image.webp';
    const venue = data.venue || '';

    resultCard.innerHTML = `
      <a href="/show.php?id=${id}" class="inline-block bg-white rounded-2xl shadow hover:shadow-lg transition overflow-hidden max-w-xs">
        <img src="${poster}" alt="${title}" class="w-full h-60 object-cover"/>
        <div class="p-4 text-left">
          <h3 class="font-semibold text-lg mb-1 truncate">${title}</h3>
          <p class="text-sm text-gray-500">${venue}</p>
        </div>
      </a>
    `;
    resultSection.classList.remove('hidden');
    closeModal();
    window.scrollTo({top: resultSection.offsetTop - 60, behavior:'smooth'});
  } catch(e) {
    console.error(e);
    loading.classList.add('hidden');
    btnSend.disabled = false;
    alert('서버 오류가 발생했습니다.');
  }
});
</script>

<?php require_once __DIR__ . '/inc/footer.php'; ?>