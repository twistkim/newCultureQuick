<?php
require_once __DIR__ . '/../inc/header.php';
require_partner();

$st = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
$st->execute([ user()['id'] ]);
$my_partner_id = (int)$st->fetchColumn();

$shows = $pdo->prepare("SELECT id, title FROM shows WHERE partner_id=? ORDER BY id DESC");
$shows->execute([$my_partner_id]);
$list = $shows->fetchAll();
?>
<section class="py-8">
  <div class="max-w-4xl mx-auto space-y-6">
    <h1 class="text-2xl font-extrabold">대량 업로드 (CSV)</h1>

    <form id="frmBulk" class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 space-y-3" enctype="multipart/form-data">
      <?= csrf_input() ?>
      <label class="block">
        <span class="text-sm font-medium">공연 선택</span>
        <select name="show_id" class="mt-1 w-full rounded-xl border px-3 py-2">
          <?php foreach($list as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= h($s['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <div class="grid sm:grid-cols-3 gap-3">
        <label class="block">
          <span class="text-sm font-medium">seat_tiers.csv</span>
          <input type="file" name="seat_tiers" accept=".csv" class="mt-1 block w-full">
        </label>
        <label class="block">
          <span class="text-sm font-medium">schedules.csv</span>
          <input type="file" name="schedules" accept=".csv" class="mt-1 block w-full">
        </label>
        <label class="block">
          <span class="text-sm font-medium">inventory.csv</span>
          <input type="file" name="inventory" accept=".csv" class="mt-1 block w-full">
        </label>
      </div>

      <div class="flex items-center gap-2">
        <button id="btnDry" type="button" class="rounded-xl bg-gray-900 text-white px-4 py-2 text-sm hover:opacity-90">드라이런</button>
        <button id="btnCommit" type="button" class="rounded-xl bg-indigo-600 text-white px-4 py-2 text-sm hover:bg-indigo-700" disabled>커밋</button>
      </div>
    </form>

    <div id="report" class="hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4"></div>
  </div>
</section>

<!-- 미리보기 패널 -->
<section id="preview-wrap" class="hidden mt-6 space-y-6">
  <div class="rounded-2xl border bg-white p-4">
    <div class="text-sm font-semibold mb-3">미리보기 · Seat Tiers</div>
    <div id="preview-tiers" class="overflow-x-auto"></div>
  </div>
  <div class="rounded-2xl border bg-white p-4">
    <div class="text-sm font-semibold mb-3">미리보기 · Schedules</div>
    <div id="preview-schedules" class="overflow-x-auto"></div>
  </div>
  <div class="rounded-2xl border bg-white p-4">
    <div class="text-sm font-semibold mb-3">미리보기 · Inventory</div>
    <div id="preview-inventory" class="overflow-x-auto"></div>
  </div>
</section>

<!-- 외부 스크립트: 공통 + 업로드 전용 -->
<script src="/assets/js/api.js" defer></script>
<script src="/assets/js/app.js" defer></script>
<script src="/assets/js/bulk_upload.js" defer></script>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>