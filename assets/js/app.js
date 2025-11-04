// 토스트, 모달, 탭, 카트 배지 등 전역 UX 유틸
(function(){
  // Toast
  const stack = document.createElement('div');
  stack.className = 'fixed top-4 right-4 z-50 space-y-2';
  document.addEventListener('DOMContentLoaded', ()=> document.body.appendChild(stack));

  window.toast = function(msg, type='info', ms=2200){
    const colors = {
      info: 'bg-gray-900 text-white',
      success: 'bg-emerald-600 text-white',
      error: 'bg-rose-600 text-white',
      warn: 'bg-amber-500 text-black'
    };
    const el = document.createElement('div');
    el.className = `px-4 py-2 rounded-xl shadow-lg ${colors[type]||colors.info}`;
    el.textContent = msg;
    stack.appendChild(el);
    setTimeout(()=>{ el.classList.add('opacity-0','translate-y-1','transition'); }, ms-300);
    setTimeout(()=> el.remove(), ms);
  };

  // Tabs (data-tab-target="[id]")
  document.addEventListener('click', (e)=>{
    const btn = e.target.closest('[data-tab-target]');
    if (!btn) return;
    const target = btn.getAttribute('data-tab-target');
    const group = btn.closest('[data-tab-group]') || document;
    group.querySelectorAll('[data-tab-target]').forEach(b=>b.classList.remove('active','text-indigo-700','bg-indigo-50'));
    btn.classList.add('active','text-indigo-700','bg-indigo-50');
    group.querySelectorAll('[data-tab-pane]').forEach(p=>p.classList.add('hidden'));
    const pane = document.getElementById(target);
    if (pane) pane.classList.remove('hidden');
  });

  // 카트 배지 갱신
  window.setCartCount = function(n){
    const el = document.querySelector('a[href="/cart.php"] span');
    if (el) el.textContent = n ?? 0;
  };
})();