// 장바구니: 수량 변경/삭제
(function(){
  const wrap = document.getElementById('cart-root');
  if (!wrap) return;

  async function updateQty(item_id, show_id, schedule_id, seat_tier_id, qty){
    return apiFetch('/api/cart_update_qty.php', { data: { item_id, show_id, schedule_id, seat_tier_id, qty }});
  }
  async function removeLine(item_id, show_id, schedule_id, seat_tier_id){
    return apiFetch('/api/cart_remove.php', { data: { item_id, show_id, schedule_id, seat_tier_id }});
  }

  // 증감 버튼
  wrap.addEventListener('click', async (e)=>{
    const btn = e.target.closest('.btn-qty');
    if (!btn) return;
    const row = btn.closest('[data-line]');
    const input = row.querySelector('input.qty');
    let val = parseInt(input.value||'0',10);
    val += (btn.dataset.type === 'inc' ? 1 : -1);
    val = Math.max(0, val);
    input.value = val;
    const r = await updateQty(
      parseInt(btn.dataset.itemId,10),
      parseInt(btn.dataset.showId,10),
      parseInt(btn.dataset.scheduleId,10),
      btn.dataset.tierId,
      val
    );
    if (r.ok) location.reload();
  });

  // 직접 입력
  wrap.addEventListener('change', async (e)=>{
    const input = e.target.closest('input.qty');
    if (!input) return;
    const btn = input; // dataset 동일
    const val = Math.max(0, parseInt(input.value||'0',10));
    input.value = val;
    const r = await updateQty(
      parseInt(btn.dataset.itemId,10),
      parseInt(btn.dataset.showId,10),
      parseInt(btn.dataset.scheduleId,10),
      btn.dataset.tierId,
      val
    );
    if (r.ok) location.reload();
  });

  // 삭제
  wrap.addEventListener('click', async (e)=>{
    const btn = e.target.closest('.btn-remove');
    if (!btn) return;
    if (!confirm('이 항목을 삭제할까요?')) return;
    const r = await removeLine(
      parseInt(btn.dataset.itemId,10),
      parseInt(btn.dataset.showId,10),
      parseInt(btn.dataset.scheduleId,10),
      btn.dataset.tierId
    );
    if (r.ok) location.reload();
  });
})();