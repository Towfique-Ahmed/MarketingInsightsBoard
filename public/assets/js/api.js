/* Lightweight JSON API client. All paths are relative so the app works from any base path. */
(function () {
  function base() {
    // Strip trailing index.php or hash; keep directory so subfolder installs work.
    let p = window.location.pathname.replace(/index\.php$/, '');
    if (!p.endsWith('/')) p += '/';
    return p;
  }

  async function request(method, path, body) {
    const opts = { method, headers: {} };
    if (body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(base() + 'api/' + path, opts);
    const text = await res.text();
    let data = null;
    try { data = text ? JSON.parse(text) : null; } catch (e) { data = text; }
    if (!res.ok) {
      const msg = (data && data.error) ? data.error : ('Request failed (' + res.status + ')');
      throw new Error(msg);
    }
    return data;
  }

  function qs(params) {
    const parts = [];
    for (const k in params) {
      if (params[k] !== undefined && params[k] !== null && params[k] !== '') {
        parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(params[k]));
      }
    }
    return parts.length ? '?' + parts.join('&') : '';
  }

  window.API = {
    base,
    qs,
    get: (path, params) => request('GET', path + qs(params || {})),
    post: (path, body) => request('POST', path, body || {}),
    put: (path, body) => request('PUT', path, body || {}),
    del: (path) => request('DELETE', path),
    exportUrl: (slug, params) => base() + 'api/' + slug + '/export' + qs(params || {}),
  };
})();
