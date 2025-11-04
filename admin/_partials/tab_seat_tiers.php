<?php
// 상위 shows_edit.php에서 $show['id'] 존재 가정
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/csrf.php';

// 기존 좌석등급 로드
$tiersStmt = $pdo->prepare("SELECT id AS tier_key, name, price, sort_order, is_active
                            FROM seat_tiers
                            WHERE show_id=?
                            ORDER BY sort_order ASC, id ASC");
$tiersStmt->execute([(int)$show['id']]);
$tiersData = $tiersStmt->fetchAll();
?>
<div class="space-y-4">
  <div class="flex items-center justify-between">
    <div>
      <h3 class="text-base font-semibold">좌석등급 관리</h3>
      <p class="text-sm text-gray-500">VIP/R/S 등 좌석등급을 추가하고 가격·정렬·활성여부를 설정하세요.</p>
    </div>
    <div class="flex items-center gap-2">
      <button type="button" id="btnAddDefault" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">기본(VIP/R/S) 추가</button>
      <button type="button" id="btnAddRow" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">행 추가</button>
    </div>
  </div>

  <div class="overflow-hidden rounded-xl border">
    <table class="w-full text-sm">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 text-left w-36">tier_key</th>
          <th class="px-3 py-2 text-left">이름</th>
          <th class="px-3 py-2 text-right w-40">가격</th>
          <th class="px-3 py-2 text-right w-28">정렬</th>
          <th class="px-3 py-2 text-center w-24">활성</th>
          <th class="px-3 py-2 text-center w-20">삭제</th>
        </tr>
      </thead>
      <tbody id="tiersBody">
        <?php if (empty($tiersData)): ?>
          <!-- 비어있으면 한 줄 기본 -->
          <tr>
            <td class="px-3 py-2">
              <input type="text" class="tier_key w-full rounded-lg border px-2 py-1" placeholder="vip/r/s">
            </td>
            <td class="px-3 py-2">
              <input type="text" class="tier_name w-full rounded-lg border px-2 py-1" placeholder="예: VIP">
            </td>
            <td class="px-3 py-2 text-right">
              <input type="number" class="tier_price w-full rounded-lg border px-2 py-1 text-right" value="0" min="0">
            </td>
            <td class="px-3 py-2 text-right">
              <input type="number" class="tier_sort w-full rounded-lg border px-2 py-1 text-right" value="0">
            </td>
            <td class="px-3 py-2 text-center">
              <input type="checkbox" class="tier_active" checked>
            </td>
            <td class="px-3 py-2 text-center">
              <button type="button" class="btnRowDel text-rose-600 underline text-xs">삭제</button>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($tiersData as $r): ?>
            <tr>
              <td class="px-3 py-2">
                <input type="text" class="tier_key w-full rounded-lg border px-2 py-1" value="<?= h($r['tier_key']) ?>" placeholder="vip/r/s">
              </td>
              <td class="px-3 py-2">
                <input type="text" class="tier_name w-full rounded-lg border px-2 py-1" value="<?= h($r['name']) ?>">
              </td>
              <td class="px-3 py-2 text-right">
                <input type="number" class="tier_price w-full rounded-lg border px-2 py-1 text-right" value="<?= (int)$r['price'] ?>" min="0">
              </td>
              <td class="px-3 py-2 text-right">
                <input type="number" class="tier_sort w-full rounded-lg border px-2 py-1 text-right" value="<?= (int)$r['sort_order'] ?>">
              </td>
              <td class="px-3 py-2 text-center">
                <input type="checkbox" class="tier_active" <?= ((int)$r['is_active']===1)?'checked':''; ?>>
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
      <input type="checkbox" id="pruneMissing" class="rounded" />
      <span>전달 안 된 등급은 <b>비활성화</b> 처리(prune)</span>
    </label>
    <div class="flex items-center gap-2">
      <button type="button" id="btnSaveTiers" class="rounded-xl bg-indigo-600 text-white px-5 py-2.5 font-semibold hover:bg-indigo-700">좌석등급 저장</button>
    </div>
  </div>
</div>

<script>
(function(){
  const tbody = document.getElementById('tiersBody');
  const btnAddRow = document.getElementById('btnAddRow');
  const btnAddDefault = document.getElementById('btnAddDefault');
  const btnSave = document.getElementById('btnSaveTiers');
  const pruneMissing = document.getElementById('pruneMissing');
  const SHOW_ID = <?= (int)$show['id'] ?>;
  const CSRF = '<?= csrf_token() ?>';

  function addRow(v = {tier_key:'', name:'', price:0, sort_order:0, is_active:1}) {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="px-3 py-2">
        <input type="text" class="tier_key w-full rounded-lg border px-2 py-1" placeholder="vip/r/s" value="${v.tier_key||''}">
      </td>
      <td class="px-3 py-2">
        <input type="text" class="tier_name w-full rounded-lg border px-2 py-1" value="${v.name||''}">
      </td>
      <td class="px-3 py-2 text-right">
        <input type="number" class="tier_price w-full rounded-lg border px-2 py-1 text-right" value="${v.price??0}" min="0">
      </td>
      <td class="px-3 py-2 text-right">
        <input type="number" class="tier_sort w-full rounded-lg border px-2 py-1 text-right" value="${v.sort_order??0}">
      </td>
      <td class="px-3 py-2 text-center">
        <input type="checkbox" class="tier_active" ${v.is_active? 'checked':''}>
      </td>
      <td class="px-3 py-2 text-center">
        <button type="button" class="btnRowDel text-rose-600 underline text-xs">삭제</button>
      </td>
    `;
    tbody.appendChild(tr);
  }

  function gatherRows(){
    const rows = [];
    tbody.querySelectorAll('tr').forEach(tr=>{
      const tier_key = tr.querySelector('.tier_key')?.value.trim().toLowerCase();
      const name     = tr.querySelector('.tier_name')?.value.trim();
      const price    = parseInt(tr.querySelector('.tier_price')?.value||'0',10);
      const sort     = parseInt(tr.querySelector('.tier_sort')?.value||'0',10);
      const active   = tr.querySelector('.tier_active')?.checked ? 1 : 0;
      if (tier_key && name) {
        rows.push({ tier_key, name, price: Math.max(0,price), sort_order: sort, is_active: active });
      }
    });
    return rows;
  }

  function bindRowEvents(){
    tbody.querySelectorAll('.btnRowDel').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const tr = btn.closest('tr');
        tr?.remove();
      });
    });
  }

  btnAddRow?.addEventListener('click', ()=>{
    addRow();
    bindRowEvents();
  });

  btnAddDefault?.addEventListener('click', ()=>{
    // 중복 키 방지: 이미 존재하면 추가하지 않음
    const exists = Array.from(tbody.querySelectorAll('.tier_key')).map(i=>i.value.trim().toLowerCase());
    const presets = [
      {tier_key:'vip', name:'VIP', price:80000, sort_order:1, is_active:1},
      {tier_key:'r',   name:'R석', price:60000, sort_order:2, is_active:1},
      {tier_key:'s',   name:'S석', price:40000, sort_order:3, is_active:1},
    ];
    presets.forEach(p=>{
      if (!exists.includes(p.tier_key)) {
        addRow(p);
      }
    });
    bindRowEvents();
  });

  btnSave?.addEventListener('click', async ()=>{
    const tiers = gatherRows();
    if (!tiers.length) { alert('최소 1개 이상의 등급을 입력하세요.'); return; }

    try {
      btnSave.disabled = true;
      btnSave.textContent = '저장 중...';

      const res = await fetch('/api/shows/seat_tiers/upsert.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
          show_id: SHOW_ID,
          prune_missing: pruneMissing.checked ? 1 : 0,
          tiers: tiers,
          csrf_token: CSRF
        })
      });
      const data = await res.json();
      if (!data.ok) {
        alert(data.message || '저장 실패'); 
        return;
      }
      alert(`완료! 추가 ${data.inserted}, 수정 ${data.updated}` + (pruneMissing.checked?`, 비활성화 ${data.pruned}`:''));
      // 저장 후 새로고침하여 서버 값 기준으로 정렬/표시 동기화
      location.reload();
    } catch (e) {
      console.error(e);
      alert('서버 오류가 발생했습니다.');
    } finally {
      btnSave.disabled = false;
      btnSave.textContent = '좌석등급 저장';
    }
  });

  // 초기 바인딩
  bindRowEvents();
})();
</script>