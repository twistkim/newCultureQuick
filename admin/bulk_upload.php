<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

// 노출/숨김 무관 전체 공연 선택 가능 (관리 권한)
$shows = $pdo->query("
  SELECT s.id, s.title, p.name AS partner_name
  FROM shows s
  LEFT JOIN partners p ON p.id = s.partner_id
  ORDER BY s.id DESC
")->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">대량 업로드</h1>
      <p class="text-sm text-gray-500 mt-1">CSV 3종을 업로드하여 좌석등급/회차/재고를 일괄 반영합니다. (드라이런 → 커밋)</p>
    </div>
    <a href="/csv_templates/seat_tiers.csv" class="text-sm underline" download>템플릿 받기</a>
  </div>
</section>

<form id="frmBulk" class="grid gap-6 lg:grid-cols-3" enctype="multipart/form-data">
  <?= csrf_input() ?>

  <!-- 좌측: 입력 -->
  <div class="lg:col-span-2 space-y-6">
    <!-- 공연 선택 -->
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">대상 공연</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="block text-sm font-medium mb-1">공연 선택</label>
          <select name="show_id" id="show_id" required
                  class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">— 공연을 선택하세요 —</option>
            <?php foreach ($shows as $s): ?>
              <option value="<?= (int)$s['id'] ?>">
                #<?= (int)$s['id'] ?> · <?= h($s['title']) ?><?php if ($s['partner_name']): ?> (<?= h($s['partner_name']) ?>)<?php endif; ?>
              </option>
            <?php endforeach; ?>
          </select>
          <p class="text-xs text-gray-500 mt-2">
            * 관리자는 모든 공연에 업로드 가능합니다. (파트너는 자신의 공연만)
          </p>
        </div>
      </div>
    </div>

    <!-- CSV 업로드 -->
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-4">CSV 업로드</h2>
      <div class="grid gap-6 sm:grid-cols-3">
        <div>
          <label class="block text-sm font-medium mb-1">좌석등급 (seat_tiers.csv)</label>
          <input type="file" name="seat_tiers" accept=".csv" class="w-full rounded-xl border px-3 py-2 text-sm">
          <p class="text-[11px] text-gray-500 mt-1">컬럼: tier_key,tier_name,price,sort_order,is_active</p>
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">회차 (schedules.csv)</label>
          <input type="file" name="schedules" accept=".csv" class="w-full rounded-xl border px-3 py-2 text-sm">
          <p class="text-[11px] text-gray-500 mt-1">컬럼: starts_at,status,cutoff_general_minutes,cutoff_invite_time</p>
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">재고 (inventory.csv)</label>
          <input type="file" name="inventory" accept=".csv" class="w-full rounded-xl border px-3 py-2 text-sm">
          <p class="text-[11px] text-gray-500 mt-1">컬럼: starts_at,tier_key,capacity</p>
        </div>
      </div>
      <div class="mt-4 text-xs text-gray-500">
        * CSV는 UTF-8 권장, 첫 행은 헤더로 가정합니다. 빈 파일은 생략 가능(해당 항목 미반영).
      </div>
    </div>
  </div>

  <!-- 우측: 액션 -->
  <div class="space-y-6">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h2 class="font-semibold text-lg mb-3">단계</h2>
      <ol class="list-decimal list-inside text-sm text-gray-700 space-y-1">
        <li>CSV 3종 선택 후 <span class="font-medium">드라이런</span> 실행</li>
        <li>결과 리포트 확인</li>
        <li>문제 없으면 <span class="font-medium">커밋</span> 실행</li>
      </ol>
    </div>

    <button id="btnDry" type="button"
            class="w-full rounded-xl bg-indigo-600 text-white py-2.5 font-semibold hover:bg-indigo-700">
      드라이런 실행
    </button>

    <button id="btnCommit" type="button" disabled
            class="w-full rounded-xl bg-emerald-600 text-white py-2.5 font-semibold hover:bg-emerald-700 disabled:opacity-40">
      커밋 실행
    </button>
  </div>
</form>

<!-- 드라이런 리포트 -->
<section class="mt-8">
  <div id="report" class="hidden"></div>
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