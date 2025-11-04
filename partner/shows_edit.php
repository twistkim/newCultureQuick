<?php
require_once __DIR__ . '/../inc/header.php';
require_partner();

$show_id = (int)($_GET['id'] ?? 0);
if ($show_id <= 0) { set_flash('error','잘못된 접근'); redirect('/partner/shows_list.php'); }

// 소유권 확인
$own = $pdo->prepare("
  SELECT s.*, p.id AS my_pid
  FROM shows s 
  JOIN partners p ON p.user_id=? AND p.status='approved'
  WHERE s.id=? AND s.partner_id=p.id LIMIT 1
");
$own->execute([ user()['id'], $show_id ]);
$show = $own->fetch();
if (!$show){ set_flash('error','본인 소유 공연만 수정할 수 있습니다.'); redirect('/partner/shows_list.php'); }
?>
<section class="py-8">
  <div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-extrabold">공연 수정</h1>
      <a href="/partner/shows_list.php" class="text-sm text-gray-600 hover:underline">목록</a>
    </div>

    <!-- 기본정보 카드 -->
    <form id="frmBasic" method="post" action="/api/shows/save.php" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-6">
      <?= csrf_input() ?>
      <input type="hidden" name="id" value="<?= (int)$show['id'] ?>">
      <input type="hidden" name="is_partner_mode" value="1">

      <div class="lg:col-span-2 rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 space-y-3">
        <div>
          <label class="block text-sm font-medium">제목</label>
          <input name="title" value="<?= h($show['title']) ?>" class="mt-1 w-full rounded-xl border px-3 py-2" />
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
          <label class="block">
            <span class="text-sm font-medium">장소</span>
            <input name="venue" value="<?= h($show['venue']) ?>" class="mt-1 w-full rounded-xl border px-3 py-2" />
          </label>
          <label class="block">
            <span class="text-sm font-medium">연령</span>
            <input name="age_limit" value="<?= h($show['age_limit']) ?>" class="mt-1 w-full rounded-xl border px-3 py-2" />
          </label>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
          <label class="block">
            <span class="text-sm font-medium">러닝타임</span>
            <input name="running_time" value="<?= h($show['running_time']) ?>" class="mt-1 w-full rounded-xl border px-3 py-2" />
          </label>
          <label class="inline-flex items-center gap-2 mt-6">
            <input type="checkbox" name="is_active" value="1" class="rounded" <?= $show['is_active']?'checked':''; ?>>
            <span class="text-sm">노출(활성)</span>
          </label>
        </div>
      </div>

      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 space-y-3">
        <div>
          <div class="text-sm font-medium mb-1">포스터 교체</div>
          <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp" class="block w-full">
          <?php if ($show['poster_url']): ?>
            <img src="<?= h($show['poster_url']) ?>" class="mt-2 w-full rounded-lg border">
          <?php endif; ?>
        </div>
        <div>
          <div class="text-sm font-medium mb-1">상세 이미지 교체</div>
          <input type="file" name="detail_image" accept=".jpg,.jpeg,.png,.webp" class="block w-full">
          <?php if ($show['detail_image_url']): ?>
            <img src="<?= h($show['detail_image_url']) ?>" class="mt-2 w-full rounded-lg border">
          <?php endif; ?>
        </div>
        <button class="w-full rounded-xl bg-indigo-600 text-white px-5 py-2.5 font-semibold hover:bg-indigo-700">기본정보 저장</button>
      </div>
    </form>

    <!-- 탭: 좌석등급 / 회차 / 재고 -->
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
          <?php $show = $show ?? ['id'=>$show_id]; include __DIR__.'/_partials/tab_seat_tiers.php'; ?>
        </div>
        <div id="tab-content-schedules" class="hidden">
          <?php $show = $show ?? ['id'=>$show_id]; include __DIR__.'/_partials/tab_schedules.php'; ?>
        </div>
        <div id="tab-content-inventory" class="hidden">
          <?php $show = $show ?? ['id'=>$show_id]; include __DIR__.'/_partials/tab_inventory.php'; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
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
      btns.forEach(b=>{
        b.classList.remove('active','text-indigo-700','bg-indigo-50','hover:bg-indigo-100');
        b.classList.add('text-gray-700','hover:bg-gray-50');
      });
      btn.classList.add('active','text-indigo-700','bg-indigo-50');
      btn.classList.remove('text-gray-700');
      Object.keys(panes).forEach(k=>{
        panes[k].classList.toggle('hidden', k!==key);
      });
    });
  });
})();
</script>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>