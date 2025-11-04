// 상세 페이지 상호작용(간단 버전): 수량 +/- , 장바구니 담기
(function(){
  const root = document.getElementById('show-detail-root');
  if (!root) return;

  // 수량 증감
  root.addEventListener('click', (e)=>{
    const btn = e.target.closest('[data-qty-btn]');
    if (!btn) return;
    const row = btn.closest('[data-tier-row]');
    const input = row?.querySelector('input[data-qty]');
    if (!input) return;
    const delta = btn.dataset.qtyBtn === 'inc' ? 1 : -1;
    const next = Math.max(0, (parseInt(input.value||'0',10) + delta));
    input.value = String(next);
  });

  // 장바구니 담기
  const btnAdd = document.getElementById('btnAddCart');
  if (btnAdd) {
    btnAdd.addEventListener('click', async ()=>{
      try {
        const show_id = parseInt(root.dataset.showId,10);
        const schedule_id = parseInt(document.querySelector('[name="schedule_id"]:checked')?.value||'0',10);
        if (!schedule_id) { toast('회차를 선택해주세요','warn'); return; }
        const items = [];
        document.querySelectorAll('[data-tier-row]').forEach(tr=>{
          const tier = tr.dataset.tierKey;
          const qty = parseInt(tr.querySelector('input[data-qty]')?.value||'0',10);
          if (qty>0) items.push({ tier_key: tier, qty });
        });
        if (items.length===0){ toast('좌석 수량을 선택해주세요','warn'); return; }

        const data = await apiFetch('/api/cart_add.php', { data: { show_id, schedule_id, items }});
        setCartCount(data.cart_count);
        window.location.href = '/cart.php';
      } catch (e) {
        // apiFetch가 토스트 띄움
      }
    });
  }
})();