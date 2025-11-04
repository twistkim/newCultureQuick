// CSV 드라이런/커밋 + 미리보기 스크립트 (관리자/파트너 공용)
(function(){
  const frm = document.getElementById('frmBulk');
  const rpt = document.getElementById('report');
  const btnDry = document.getElementById('btnDry');
  const btnCommit = document.getElementById('btnCommit');
  if (!frm || !btnDry || !btnCommit || !rpt) return;

  // ✅ 미리보기 컨테이너들 (페이지에 없으면 무시)
  const pvWrap = document.getElementById('preview-wrap');
  const pvTiers = document.getElementById('preview-tiers');
  const pvSchedules = document.getElementById('preview-schedules');
  const pvInventory = document.getElementById('preview-inventory');

  let token = null;

  function escapeHTML(s){
    return String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  }

  function renderTable(el, rows, columns){
    if (!el) return;
    if (!rows || rows.length===0) { el.innerHTML = '<div class="text-sm text-gray-500">데이터 없음</div>'; return; }
    const thead = `<thead><tr>${columns.map(c=>`<th class="px-3 py-2 text-left text-xs text-gray-500">${escapeHTML(c.label)}</th>`).join('')}</tr></thead>`;
    const tbody = `<tbody class="divide-y">${rows.map(r=>
      `<tr>${columns.map(c=>`<td class="px-3 py-2 text-sm">${escapeHTML(r[c.key])}</td>`).join('')}</tr>`
    ).join('')}</tbody>`;
    el.innerHTML = `<table class="w-full text-sm">${thead}${tbody}</table>`;
  }

  function renderAll(payload){
    if (!payload) return;
    pvWrap && pvWrap.classList.remove('hidden');
    renderTable(pvTiers, payload.tiers || [], [
      {key:'tier_key', label:'tier_key'},
      {key:'name', label:'tier_name'},
      {key:'price', label:'price'},
      {key:'sort_order', label:'sort_order'},
      {key:'is_active', label:'is_active'},
    ]);
    renderTable(pvSchedules, payload.schedules || [], [
      {key:'starts_at', label:'starts_at'},
      {key:'status', label:'status'},
      {key:'cutoff_general_minutes', label:'cutoff_general_minutes'},
      {key:'cutoff_invite_time', label:'cutoff_invite_time'},
    ]);
    renderTable(pvInventory, payload.inventory || [], [
      {key:'starts_at', label:'starts_at'},
      {key:'tier_key', label:'tier_key'},
      {key:'capacity', label:'capacity'},
    ]);
  }

  async function loadPreview(){
    if (!token) return;
    try {
      const data = await apiFetch('/api/bulk/preview.php', { data: { token } });
      if (!data.ok) return;
      renderAll(data.data);
    } catch (e) {
      // 미리보기는 부가 기능이므로 실패해도 치명적이지 않음
      console && console.warn && console.warn('preview load failed:', e);
    }
  }

  btnDry.addEventListener('click', async ()=>{
    btnDry.disabled = true; const old = btnDry.textContent; btnDry.textContent = '검사 중...';
    try{
      const fd = new FormData(frm);
      // 안전: dry_run은 가끔 HTML 에러를 내므로 직접 fetch + 파싱 방어
      const res = await fetch('/api/bulk/dry_run.php', { method:'POST', body: fd });
      let data;
      try { data = await res.json(); }
      catch (err) {
        const txt = await res.text();
        throw new Error('드라이런 응답 파싱 실패: ' + txt.slice(0, 300));
      }

      if (!data.ok) {
        // 에러 리포트
        rpt.classList.remove('hidden');
        const lines = (data.errors || [data.message || '검사 실패']).map(escapeHTML);
        rpt.innerHTML = `<pre class="text-xs whitespace-pre-wrap text-rose-700">${lines.join('\n')}</pre>`;
        token = null;
        btnCommit.disabled = true;
        if (window.toast) toast('드라이런 실패', 'error');
        return;
      }

      token = data.token || null;
      btnCommit.disabled = !token;

      // 요약
      rpt.classList.remove('hidden');
      rpt.innerHTML = `
        <div class="text-sm">
          <div class="text-emerald-700 font-semibold">검사 완료</div>
          <div class="text-gray-600 mt-1">tiers: ${data.counts?.tiers||0}, schedules: ${data.counts?.schedules||0}, inventory: ${data.counts?.inventory||0}</div>
          ${token ? `<div class="text-gray-500 text-xs mt-1">token: ${escapeHTML(token)}</div>` : ''}
        </div>
      `;
      if (window.toast) toast('드라이런 완료', 'success');

      // ✅ 응답에 payload가 함께 왔다면 즉시 렌더 (fallback)
      if (data.data) {
        try { renderAll(data.data); } catch (e) { /* ignore */ }
      }

      // ✅ 토큰이 있다면 프리뷰 엔드포인트도 호출(선택)
      if (token) {
        try { await loadPreview(); } catch (e) { /* preview optional */ }
      }

    }catch(e){
      window.toast?.(e.message || '드라이런 실패','error');
    } finally {
      btnDry.disabled=false; btnDry.textContent = old;
    }
  });

  btnCommit.addEventListener('click', async ()=>{
    if (!token){ toast('먼저 드라이런을 실행하세요','warn'); return; }
    btnCommit.disabled = true; const old = btnCommit.textContent; btnCommit.textContent = '반영 중...';
    try{
      const data = await apiFetch('/api/bulk/commit.php', { data: { token } });
      if (data.ok) {
        toast('대량 업로드가 반영되었습니다.','success');
      } else {
        toast(data.message||'커밋 실패','error');
      }
    }catch(e){/* apiFetch가 토스트 처리 */}
    finally{ btnCommit.disabled=false; btnCommit.textContent = old; }
  });
})();