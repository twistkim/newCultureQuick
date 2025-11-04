<?php
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/csrf.php';
$SHOW_ID = (int)$show['id'];
$rows = $pdo->prepare("SELECT id AS tier_key, name, price, sort_order, is_active
                       FROM seat_tiers WHERE show_id=? ORDER BY sort_order ASC, id ASC");
$rows->execute([$SHOW_ID]);
$tiers = $rows->fetchAll();
?>
<div class="space-y-3">
  <div class="flex items-center justify-between">
    <div>
      <h3 class="font-semibold">좌석등급</h3>
      <p class="text-sm text-gray-500">vip/r/s 키는 고정(소문자)</p>
    </div>
    <button type="button" id="btnSaveTiers" class="rounded-xl bg-indigo-600 text-white px-4 py-2 font-semibold hover:bg-indigo-700">저장</button>
  </div>

  <div class="rounded-xl border overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 w-32 text-left">tier_key</th>
          <th class="px-3 py-2 text-left">이름</th>
          <th class="px-3 py-2 w-32 text-right">가격</th>
          <th class="px-3 py-2 w-28 text-right">정렬</th>
          <th class="px-3 py-2 w-24 text-center">활성</th>
        </tr>
      </thead>
      <tbody id="tierBody">
        <?php
          $base = ['vip'=>'VIP','r'=>'R','s'=>'S'];
          foreach ($base as $k=>$nm) {
            $cur = null;
            foreach ($tiers as $t) if ($t['tier_key']===$k) { $cur=$t; break; }
        ?>
        <tr data-tier="<?= h($k) ?>">
          <td class="px-3 py-2 font-mono"><?= h($k) ?></td>
          <td class="px-3 py-2"><input class="nm w-full rounded-lg border px-2 py-1" value="<?= h($cur['name'] ?? $nm) ?>"></td>
          <td class="px-3 py-2 text-right"><input class="pr w-full rounded-lg border px-2 py-1 text-right" type="number" min="0" value="<?= (int)($cur['price'] ?? 0) ?>"></td>
          <td class="px-3 py-2 text-right"><input class="so w-full rounded-lg border px-2 py-1 text-right" type="number" value="<?= (int)($cur['sort_order'] ?? 0) ?>"></td>
          <td class="px-3 py-2 text-center"><input class="ac rounded" type="checkbox" <?= ($cur && $cur['is_active'])?'checked':''; ?>></td>
        </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function(){
  const SHOW_ID = <?= $SHOW_ID ?>;
  const CSRF = '<?= csrf_token() ?>';
  document.getElementById('btnSaveTiers')?.addEventListener('click', async ()=>{
    const rows = [];
    document.querySelectorAll('#tierBody tr').forEach(tr=>{
      const k = tr.dataset.tier;
      rows.push({
        tier_key: k,
        name: tr.querySelector('.nm').value.trim(),
        price: parseInt(tr.querySelector('.pr').value||'0',10),
        sort_order: parseInt(tr.querySelector('.so').value||'0',10),
        is_active: tr.querySelector('.ac').checked ? 1 : 0
      });
    });
    try{
      const res = await fetch('/api/shows/seat_tiers/upsert.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ show_id: SHOW_ID, tiers: rows, csrf_token: CSRF })
      });
      const data = await res.json();
      if (!data.ok) { alert(data.message||'저장 실패'); return; }
      alert('좌석등급을 저장했습니다.');
    }catch(e){ console.error(e); alert('서버 오류');}
  });
})();
</script>