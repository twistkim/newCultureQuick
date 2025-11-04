<?php
// 상위 shows_edit.php에서 $show['id'] 존재 가정
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/csrf.php';

// 기존 회차 로드
$stmt = $pdo->prepare("SELECT id, starts_at, status, cutoff_general_minutes, cutoff_invite_time
                       FROM show_schedules
                       WHERE show_id=?
                       ORDER BY starts_at ASC");
$stmt->execute([(int)$show['id']]);
$rows = $stmt->fetchAll();
?>
<div class="space-y-4">
  <div class="flex items-center justify-between">
    <div>
      <h3 class="text-base font-semibold">회차 관리</h3>
      <p class="text-sm text-gray-500">날짜·시간과 판매상태, 마감 시간을 한 번에 관리하세요.</p>
    </div>
    <div class="flex items-center gap-2">
      <button type="button" id="btnAddPreset" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">오늘+7일 프리셋</button>
      <button type="button" id="btnAddRow" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">행 추가</button>
    </div>
  </div>

  <div class="overflow-hidden rounded-xl border">
    <table class="w-full text-sm">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 text-left w-[220px]">시작일시</th>
          <th class="px-3 py-2 text-left w-40">상태</th>
          <th class="px-3 py-2 text-right w-48">일반 마감(분)</th>
          <th class="px-3 py-2 text-left w-40">초대권 마감(HH:MM)</th>
          <th class="px-3 py-2 text-center w-20">삭제</th>
        </tr>
      </thead>
      <tbody id="schedBody">
        <?php if (empty($rows)): ?>
          <tr>
            <td class="px-3 py-2">
              <input type="datetime-local" class="sc_starts w-full rounded-lg border px-2 py-1" />
            </td>
            <td class="px-3 py-2">
              <select class="sc_status w-full rounded-lg border px-2 py-1">
                <option value="on_sale">on_sale</option>
                <option value="sold_out">sold_out</option>
                <option value="closed">closed</option>
              </select>
            </td>
            <td class="px-3 py-2 text-right">
              <input type="number" class="sc_cutg w-full rounded-lg border px-2 py-1 text-right" value="60" min="0" />
            </td>
            <td class="px-3 py-2">
              <input type="time" class="sc_cuti w-full rounded-lg border px-2 py-1" placeholder="예: 17:00" />
            </td>
            <td class="px-3 py-2 text-center">
              <button type="button" class="btnRowDel text-rose-600 underline text-xs">삭제</button>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r): 
            // datetime-local 포맷으로 변환
            $dt = (new DateTime($r['starts_at']))->format('Y-m-d\TH:i');
          ?>
            <tr>
              <td class="px-3 py-2">
                <input type="datetime-local" class="sc_starts w-full rounded-lg border px-2 py-1" value="<?= h($dt) ?>" />
              </td>
              <td class="px-3 py-2">
                <select class="sc_status w-full rounded-lg border px-2 py-1">
                  <option value="on_sale"   <?= $r['status']==='on_sale'?'selected':''; ?>>on_sale</option>
                  <option value="sold_out"  <?= $r['status']==='sold_out'?'selected':''; ?>>sold_out</option>
                  <option value="closed"    <?= $r['status']==='closed'?'selected':''; ?>>closed</option>
                </select>
              </td>
              <td class="px-3 py-2 text-right">
                <input type="number" class="sc_cutg w-full rounded-lg border px-2 py-1 text-right" value="<?= (int)$r['cutoff_general_minutes'] ?>" min="0" />
              </td>
              <td class="px-3 py-2">
                <input type="time" class="sc_cuti w-full rounded-lg border px-2 py-1" value="<?= h($r['cutoff_invite_time']) ?>" />
              </td>
              <td class="px-3 py-2 text-center">
                <button type="button" class="btnRowDel text-rose-600 underline text-xs">삭제</button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="flex items-center justify-between">
    <label class="inline-flex items-center gap-2 text-sm">
      <input type="checkbox" id="pruneMissingSch" class="rounded" />
      <span>전달 안 된 회차는 <b>closed</b> 처리(prune)</span>
    </label>
    <div class="flex items-center gap-2">
      <button type="button" id="btnSaveSchedules" class="rounded-xl bg-indigo-600 text-white px-5 py-2.5 font-semibold hover:bg-indigo-700">회차 저장</button>
    </div>
  </div>
</div>

<script>
(function(){
  const body = document.getElementById('schedBody');
  const btnAddRow = document.getElementById('btnAddRow');
  const btnAddPreset = document.getElementById('btnAddPreset');
  const btnSave = document.getElementById('btnSaveSchedules');
  const pruneMissing = document.getElementById('pruneMissingSch');
  const SHOW_ID = <?= (int)$show['id'] ?>;
  const CSRF = '<?= csrf_token() ?>';

  function addRow(v = {starts_at:'', status:'on_sale', cutoff_general_minutes:60, cutoff_invite_time:''}) {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="px-3 py-2">
        <input type="datetime-local" class="sc_starts w-full rounded-lg border px-2 py-1" value="${v.starts_at||''}" />
      </td>
      <td class="px-3 py-2">
        <select class="sc_status w-full rounded-lg border px-2 py-1">
          <option value="on_sale"  ${v.status==='on_sale'?'selected':''}>on_sale</option>
          <option value="sold_out" ${v.status==='sold_out'?'selected':''}>sold_out</option>
          <option value="closed"   ${v.status==='closed'?'selected':''}>closed</option>
        </select>
      </td>
      <td class="px-3 py-2 text-right">
        <input type="number" class="sc_cutg w-full rounded-lg border px-2 py-1 text-right" value="${v.cutoff_general_minutes ?? 60}" min="0" />
      </td>
      <td class="px-3 py-2">
        <input type="time" class="sc_cuti w-full rounded-lg border px-2 py-1" value="${v.cutoff_invite_time || ''}" />
      </td>
      <td class="px-3 py-2 text-center">
        <button type="button" class="btnRowDel text-rose-600 underline text-xs">삭제</button>
      </td>
    `;
    body.appendChild(tr);
  }

  function bindRowEvents(){
    body.querySelectorAll('.btnRowDel').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        btn.closest('tr')?.remove();
      });
    });
  }

  btnAddRow?.addEventListener('click', ()=>{
    addRow();
    bindRowEvents();
  });

  // 오늘 기준 7일 프리셋 (매일 19:00 on_sale)
  btnAddPreset?.addEventListener('click', ()=>{
    const base = new Date();
    for (let i=0;i<7;i++){
      const d = new Date(base.getFullYear(), base.getMonth(), base.getDate()+i, 19, 0, 0);
      const iso = d.toISOString().slice(0,16); // 'YYYY-MM-DDTHH:MM'
      addRow({ starts_at: iso, status:'on_sale', cutoff_general_minutes:120, cutoff_invite_time:'' });
    }
    bindRowEvents();
  });

  function gather(){
    const rows = [];
    body.querySelectorAll('tr').forEach(tr=>{
      const starts = tr.querySelector('.sc_starts')?.value;
      const status = tr.querySelector('.sc_status')?.value;
      const cutg   = parseInt(tr.querySelector('.sc_cutg')?.value || '60',10);
      const cuti   = tr.querySelector('.sc_cuti')?.value || '';
      if (starts) rows.push({
        starts_at: starts, status,
        cutoff_general_minutes: Math.max(0, cutg),
        cutoff_invite_time: cuti || null
      });
    });
    return rows;
  }

  btnSave?.addEventListener('click', async ()=>{
    const schedules = gather();
    if (!schedules.length) { alert('최소 1개 이상의 회차를 입력하세요.'); return; }

    try {
      btnSave.disabled = true;
      btnSave.textContent = '저장 중...';

      const res = await fetch('/api/shows/schedules/bulk_upsert.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
          show_id: SHOW_ID,
          prune_missing: pruneMissing.checked ? 1 : 0,
          schedules: schedules,
          csrf_token: CSRF
        })
      });
      const data = await res.json();
      if (!data.ok) { alert(data.message || '저장 실패'); return; }
      alert(`완료! 추가 ${data.inserted}, 수정 ${data.updated}` + (pruneMissing.checked?`, closed 처리 ${data.pruned}`:''));
      location.reload();
    } catch (e) {
      console.error(e);
      alert('서버 오류가 발생했습니다.');
    } finally {
      btnSave.disabled = false;
      btnSave.textContent = '회차 저장';
    }
  });

  // 초기 바인딩
  bindRowEvents();
})();
</script>