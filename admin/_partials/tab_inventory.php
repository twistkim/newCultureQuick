<?php
// 상위 shows_edit.php에서 $show['id'] 존재 가정
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/csrf.php';

$SHOW_ID = (int)$show['id'];

// 회차 목록(미래 우선 + 과거 포함)
$sch = $pdo->prepare("SELECT id, starts_at, status FROM show_schedules WHERE show_id=? ORDER BY starts_at ASC");
$sch->execute([$SHOW_ID]);
$schedules = $sch->fetchAll();

// 좌석등급 목록(활성 우선)
$tiersStmt = $pdo->prepare("SELECT id AS tier_key, name FROM seat_tiers WHERE show_id=? ORDER BY sort_order ASC, id ASC");
$tiersStmt->execute([$SHOW_ID]);
$tiers = $tiersStmt->fetchAll();
?>
<div class="space-y-4">
  <div class="flex items-center justify-between">
    <div>
      <h3 class="text-base font-semibold">재고 관리</h3>
      <p class="text-sm text-gray-500">회차를 선택하고 좌석등급별 <b>수량(capacity)</b>을 입력하세요. 판매된 수량(sold) 이하는 줄일 수 없습니다.</p>
    </div>
    <div class="flex items-center gap-2">
      <button type="button" id="btnSyncInv" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">스켈레톤 생성</button>
    </div>
  </div>

  <div class="grid sm:grid-cols-2 gap-3">
    <label class="block">
      <span class="text-sm font-medium">회차 선택</span>
      <select id="scheduleSelect" class="w-full rounded-xl border px-3 py-2 text-sm">
        <?php if (empty($schedules)): ?>
          <option value="">회차가 없습니다 (먼저 회차를 추가하세요)</option>
        <?php else: ?>
          <?php foreach ($schedules as $sc): 
            $label = (new DateTime($sc['starts_at']))->format('Y-m-d H:i') . " · {$sc['status']}";
          ?>
            <option value="<?= (int)$sc['id'] ?>"><?= h($label) ?></option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </label>
  </div>

  <div id="invBox" class="overflow-hidden rounded-xl border <?= empty($schedules)?'opacity-60 pointer-events-none':'' ?>">
    <table class="w-full text-sm">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 text-left">좌석등급</th>
          <th class="px-3 py-2 text-right w-40">capacity(수량)</th>
          <th class="px-3 py-2 text-right w-32">sold</th>
        </tr>
      </thead>
      <tbody id="invBody">
        <?php if (empty($tiers)): ?>
          <tr><td colspan="3" class="px-3 py-6 text-center text-gray-500">좌석등급이 없습니다. 먼저 좌석등급을 추가하세요.</td></tr>
        <?php else: ?>
          <?php foreach ($tiers as $t): ?>
            <tr data-tier="<?= h($t['tier_key']) ?>">
              <td class="px-3 py-2"><?= h($t['name']) ?> <span class="text-xs text-gray-400">(<?= h($t['tier_key']) ?>)</span></td>
              <td class="px-3 py-2 text-right">
                <input type="number" class="cap w-full rounded-lg border px-2 py-1 text-right" value="0" min="0">
              </td>
              <td class="px-3 py-2 text-right">
                <span class="sold text-gray-600">0</span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="flex items-center justify-between">
    <label class="inline-flex items-center gap-2 text-sm">
      <input type="checkbox" id="pruneMissingInv" class="rounded">
      <span>이번에 전송하지 않은 등급은 <b>0(또는 sold)</b>로 낮추기</span>
    </label>
    <button type="button" id="btnSaveInv" class="rounded-xl bg-indigo-600 text-white px-5 py-2.5 font-semibold hover:bg-indigo-700 <?= empty($schedules)||empty($tiers)?'opacity-60 pointer-events-none':'' ?>">재고 저장</button>
  </div>
</div>

<script>
(function(){
  const SHOW_ID = <?= $SHOW_ID ?>;
  const CSRF = '<?= csrf_token() ?>';
  const sel = document.getElementById('scheduleSelect');
  const body = document.getElementById('invBody');
  const btnSave = document.getElementById('btnSaveInv');
  const btnSync = document.getElementById('btnSyncInv');
  const prune = document.getElementById('pruneMissingInv');

  async function fetchInventory(schedule_id){
    // 간단 조회용 엔드포인트 없이 서버 테이블을 직접 조인해서 그리려면
    // 임시로 inventory 현황을 페이지에서 불러오자: 커스텀 미니 API
    const res = await fetch('/api/debug/get_inventory.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ schedule_id })
    });
    return res.json();
  }

  async function loadSchedule(){
    const scid = parseInt(sel.value || '0', 10);
    if (!scid) return;
    try {
      const data = await fetchInventory(scid);
      if (!data.ok) { alert(data.message || '조회 실패'); return; }
      // rows: [{tier_key, capacity, sold}]
      data.rows.forEach(row=>{
        const tr = body.querySelector('tr[data-tier="'+row.tier_key+'"]');
        if (tr) {
          tr.querySelector('.cap').value = row.capacity ?? 0;
          tr.querySelector('.sold').textContent = row.sold ?? 0;
        }
      });
    } catch(e){
      console.error(e);
      alert('서버 오류');
    }
  }

  sel?.addEventListener('change', loadSchedule);

  btnSave?.addEventListener('click', async ()=>{
    const scid = parseInt(sel.value || '0', 10);
    if (!scid) { alert('회차를 선택하세요.'); return; }
    const items = [];
    body.querySelectorAll('tr[data-tier]').forEach(tr=>{
      const key = tr.dataset.tier;
      const cap = parseInt(tr.querySelector('.cap')?.value || '0', 10);
      if (key) items.push({ tier_key: key, capacity: Math.max(0, cap) });
    });

    try {
      btnSave.disabled = true;
      btnSave.textContent = '저장 중...';

      const res = await fetch('/api/shows/inventory/bulk_upsert.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
          schedule_id: scid,
          prune_missing: prune.checked ? 1 : 0,
          items,
          csrf_token: CSRF
        })
      });
      const data = await res.json();
      if (!data.ok) { alert(data.message || '저장 실패'); return; }
      if (data.warnings?.length) alert(data.warnings.join('\n'));
      alert(`완료! 추가 ${data.inserted}, 수정 ${data.updated}, 조정 ${data.adjusted}`);
      await loadSchedule();
    } catch(e){
      console.error(e);
      alert('서버 오류가 발생했습니다.');
    } finally {
      btnSave.disabled = false;
      btnSave.textContent = '재고 저장';
    }
  });

  btnSync?.addEventListener('click', async ()=>{
    if (!confirm('미래 회차 × 활성 좌석등급 조합의 재고(0)를 생성합니다. 진행할까요?')) return;
    try {
      const res = await fetch('/api/shows/sync_inventory.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ show_id: SHOW_ID, csrf_token: CSRF })
      });
      const data = await res.json();
      if (!data.ok) { alert(data.message || '실패'); return; }
      alert(`스켈레톤 생성 완료: 생성 ${data.created}, 건너뜀 ${data.skipped}`);
      if (sel.value) loadSchedule();
    } catch(e){
      console.error(e);
      alert('서버 오류');
    }
  });

  // 초기 로드
  if (sel && sel.value) loadSchedule();
})();
</script>