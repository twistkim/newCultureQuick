// 공통 fetch 래퍼 + 에러 처리 + CSRF 자동 포함
window.apiFetch = async function apiFetch(url, opts = {}) {
  const method = (opts.method || 'POST').toUpperCase();
  const headers = opts.headers ? {...opts.headers} : {};
  const csrf = document.querySelector('input[name="csrf_token"], meta[name="csrf-token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

  let body = null;
  if (opts.form instanceof FormData) {
    body = opts.form;
  } else if (opts.data instanceof FormData) {
    body = opts.data;
  } else if (opts.data) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(opts.data);
  }

  if (csrf) {
    if (body instanceof FormData) body.set('csrf_token', csrf);
    else if (typeof body === 'string' && headers['Content-Type'] === 'application/json') {
      const obj = JSON.parse(body); obj.csrf_token = csrf; body = JSON.stringify(obj);
    }
  }

  const res = await fetch(url, { method, headers, body });
  let data = null;
  try { data = await res.json(); } catch (e) {}
  if (!res.ok || (data && data.ok === false)) {
    const msg = (data && data.message) || `요청 실패 (${res.status})`;
    window.toast?.(msg, 'error');
    throw new Error(msg);
  }
  return data ?? {};
};