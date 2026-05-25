/* Shared UI helpers: DOM building, formatting, toasts, modals, CSV. */
(function () {
  const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const MONTHS_LONG = ['January','February','March','April','May','June','July','August','September','October','November','December'];

  /* Create an element. attrs may include text, html, class, on{Event}, dataset, and other attributes. */
  function el(tag, attrs, children) {
    const node = document.createElement(tag);
    if (attrs) {
      for (const k in attrs) {
        const v = attrs[k];
        if (v === null || v === undefined || v === false) continue;
        if (k === 'class') node.className = v;
        else if (k === 'text') node.textContent = v;
        else if (k === 'html') node.innerHTML = v;
        else if (k === 'dataset') Object.assign(node.dataset, v);
        else if (k.startsWith('on') && typeof v === 'function') node.addEventListener(k.slice(2).toLowerCase(), v);
        else node.setAttribute(k, v);
      }
    }
    if (children != null) {
      (Array.isArray(children) ? children : [children]).forEach((c) => {
        if (c == null || c === false) return;
        node.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c);
      });
    }
    return node;
  }

  function clear(node) { while (node.firstChild) node.removeChild(node.firstChild); return node; }

  function fmtNum(n) {
    n = Number(n || 0);
    if (Math.abs(n) >= 1000) return n.toLocaleString();
    return (n % 1 === 0) ? String(n) : n.toFixed(2);
  }

  function fmtValue(type, v) {
    if (v === null || v === undefined || v === '') return '—';
    switch (type) {
      case 'int': return Number(v).toLocaleString();
      case 'float': return fmtNum(v);
      case 'percent': return fmtNum(v) + '%';
      case 'url': return v;
      default: return String(v);
    }
  }

  function monthName(m, long) { return (long ? MONTHS_LONG : MONTHS)[(m - 1) % 12] || ''; }

  /* Toast notifications. */
  function toast(message, kind) {
    const root = document.getElementById('toast-root');
    const t = el('div', { class: 'toast toast-' + (kind || 'info'), text: message });
    root.appendChild(t);
    requestAnimationFrame(() => t.classList.add('show'));
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3200);
  }

  /* Modal dialog. content is a DOM node. Returns an object with close(). */
  function modal(title, content, opts) {
    opts = opts || {};
    const root = document.getElementById('modal-root');
    const overlay = el('div', { class: 'modal-overlay' });
    const box = el('div', { class: 'modal' + (opts.wide ? ' modal-wide' : '') });
    const header = el('div', { class: 'modal-header' }, [
      el('h2', { text: title }),
      el('button', { class: 'icon-btn', html: '&times;', onClick: close }),
    ]);
    const body = el('div', { class: 'modal-body' }, content);
    box.appendChild(header);
    box.appendChild(body);
    if (opts.footer) box.appendChild(el('div', { class: 'modal-footer' }, opts.footer));
    overlay.appendChild(box);
    overlay.addEventListener('mousedown', (e) => { if (e.target === overlay) close(); });
    root.appendChild(overlay);
    document.body.classList.add('modal-open');
    function close() { overlay.remove(); if (!root.children.length) document.body.classList.remove('modal-open'); }
    return { close, box, body };
  }

  function confirmDialog(message, onConfirm) {
    const m = modal('Please confirm', el('p', { text: message }), {
      footer: [
        el('button', { class: 'btn btn-ghost', text: 'Cancel', onClick: () => m.close() }),
        el('button', { class: 'btn btn-danger', text: 'Delete', onClick: () => { m.close(); onConfirm(); } }),
      ],
    });
  }

  /* Minimal CSV parser handling quoted fields and commas/newlines. */
  function parseCSV(text) {
    const rows = [];
    let row = [], field = '', inQuotes = false;
    text = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n');
    for (let i = 0; i < text.length; i++) {
      const c = text[i];
      if (inQuotes) {
        if (c === '"') {
          if (text[i + 1] === '"') { field += '"'; i++; }
          else inQuotes = false;
        } else field += c;
      } else {
        if (c === '"') inQuotes = true;
        else if (c === ',') { row.push(field); field = ''; }
        else if (c === '\n') { row.push(field); rows.push(row); row = []; field = ''; }
        else field += c;
      }
    }
    if (field !== '' || row.length) { row.push(field); rows.push(row); }
    return rows.filter((r) => r.length && !(r.length === 1 && r[0].trim() === ''));
  }

  /* Convert CSV text to an array of objects keyed by the header row. */
  function csvToObjects(text) {
    const rows = parseCSV(text);
    if (!rows.length) return [];
    const headers = rows[0].map((h) => h.trim());
    return rows.slice(1).map((r) => {
      const obj = {};
      headers.forEach((h, i) => { obj[h] = r[i] !== undefined ? r[i] : ''; });
      return obj;
    });
  }

  window.UI = { el, clear, fmtNum, fmtValue, monthName, toast, modal, confirmDialog, parseCSV, csvToObjects, MONTHS, MONTHS_LONG };
})();
