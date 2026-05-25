/* Page renderers. Relies on window.App for shared state (schema, settings, period). */
(function () {
  const { el, clear, fmtValue, fmtNum, monthName, toast, modal, confirmDialog, csvToObjects } = UI;

  function entity(slug) { return App.schema.entities[slug]; }
  function period() { return App.period; }

  // ─── Form building ─────────────────────────────────────────────────────────

  function fieldInput(field, value) {
    const id = 'f_' + field.name;
    let input;
    if (field.type === 'textarea') {
      input = el('textarea', { id, name: field.name, rows: 3 });
      input.value = value != null ? value : '';
    } else if (field.type === 'select') {
      input = el('select', { id, name: field.name });
      (field.options || []).forEach((o) => {
        const opt = el('option', { value: o, text: o });
        if (String(value) === String(o) || (value == null && field.default === o)) opt.selected = true;
        input.appendChild(opt);
      });
    } else {
      const typeMap = { int: 'number', float: 'number', percent: 'number', date: 'date', url: 'url' };
      input = el('input', { id, name: field.name, type: typeMap[field.type] || 'text' });
      if (field.type === 'int') input.step = '1';
      if (field.type === 'float' || field.type === 'percent') input.step = 'any';
      input.value = value != null ? value : (field.default != null ? field.default : '');
      if (field.required) input.required = true;
    }
    return el('div', { class: 'form-field' + (field.type === 'textarea' ? ' form-field-wide' : '') }, [
      el('label', { for: id, text: field.label + (field.required ? ' *' : '') }),
      input,
    ]);
  }

  function buildForm(ent, record) {
    const grid = el('div', { class: 'form-grid' });
    ent.fields.forEach((f) => grid.appendChild(fieldInput(f, record ? record[f.name] : null)));

    if (ent.periodic) {
      const p = period();
      const monthSel = el('select', { id: 'f_month', name: 'month' });
      for (let m = 1; m <= 12; m++) {
        const o = el('option', { value: m, text: monthName(m, true) });
        if (Number(record ? record.month : p.month) === m) o.selected = true;
        monthSel.appendChild(o);
      }
      const yearInput = el('input', { id: 'f_year', name: 'year', type: 'number', step: '1', value: record ? (record.year || p.year) : p.year });
      grid.appendChild(el('div', { class: 'form-field' }, [el('label', { for: 'f_month', text: 'Month' }), monthSel]));
      grid.appendChild(el('div', { class: 'form-field' }, [el('label', { for: 'f_year', text: 'Year' }), yearInput]));
    }

    function getData() {
      const data = {};
      ent.fields.forEach((f) => {
        const node = grid.querySelector('[name="' + f.name + '"]');
        data[f.name] = node ? node.value : '';
      });
      if (ent.periodic) {
        data.month = grid.querySelector('[name="month"]').value;
        data.year = grid.querySelector('[name="year"]').value;
      }
      return data;
    }
    function validate() {
      for (const f of ent.fields) {
        if (f.required) {
          const node = grid.querySelector('[name="' + f.name + '"]');
          if (node && !node.value.trim()) { toast(f.label + ' is required', 'error'); node.focus(); return false; }
        }
      }
      return true;
    }
    return { grid, getData, validate };
  }

  function openForm(slug, record) {
    const ent = entity(slug);
    const form = buildForm(ent, record);
    const m = modal((record ? 'Edit ' : 'Add ') + ent.singular, form.grid, {
      wide: true,
      footer: [
        el('button', { class: 'btn btn-ghost', text: 'Cancel', onClick: () => m.close() }),
        el('button', {
          class: 'btn btn-primary', text: 'Save',
          onClick: async () => {
            if (!form.validate()) return;
            try {
              const data = form.getData();
              if (record) await API.put(slug + '/' + record.id, data);
              else await API.post(slug, data);
              m.close();
              toast(ent.singular + ' saved', 'success');
              App.refresh();
            } catch (e) { toast(e.message, 'error'); }
          },
        }),
      ],
    });
  }

  // ─── CSV import ──────────────────────────────────────────────────────────────

  function importCsv(slug) {
    const ent = entity(slug);
    const fileInput = el('input', { type: 'file', accept: '.csv,text/csv' });
    const headers = ent.fields.map((f) => f.name).concat(ent.periodic ? ['month', 'year'] : []);
    const info = el('div', { class: 'import-info' }, [
      el('p', { text: 'Upload a CSV whose header row matches these columns:' }),
      el('code', { text: headers.join(', ') }),
      el('p', { class: 'muted', text: 'Unknown columns are ignored. Missing columns use defaults. You can download a template below.' }),
    ]);
    const m = modal('Import ' + ent.label + ' from CSV', el('div', {}, [info, el('div', { class: 'import-file' }, fileInput)]), {
      footer: [
        el('button', { class: 'btn btn-ghost', text: 'Download template', onClick: () => downloadTemplate(slug) }),
        el('button', {
          class: 'btn btn-primary', text: 'Import',
          onClick: async () => {
            const file = fileInput.files[0];
            if (!file) { toast('Choose a CSV file first', 'error'); return; }
            try {
              const text = await file.text();
              const rows = csvToObjects(text);
              if (!rows.length) { toast('No data rows found', 'error'); return; }
              const res = await API.post(slug + '/bulk', rows);
              m.close();
              toast('Imported ' + res.inserted + ' row(s)', 'success');
              App.refresh();
            } catch (e) { toast(e.message, 'error'); }
          },
        }),
      ],
    });
  }

  function downloadTemplate(slug) {
    const ent = entity(slug);
    const headers = ent.fields.map((f) => f.name).concat(ent.periodic ? ['month', 'year'] : []);
    const blob = new Blob([headers.join(',') + '\n'], { type: 'text/csv' });
    const a = el('a', { href: URL.createObjectURL(blob), download: ent.table + '-template.csv' });
    document.body.appendChild(a); a.click(); a.remove();
  }

  // ─── Generic toolbar + table ──────────────────────────────────────────────────

  function toolbar(slug, extraButtons) {
    const ent = entity(slug);
    const buttons = [
      el('button', { class: 'btn btn-primary', html: '+ Add ' + ent.singular, onClick: () => openForm(slug) }),
      el('button', { class: 'btn btn-ghost', text: 'Import CSV', onClick: () => importCsv(slug) }),
      el('a', { class: 'btn btn-ghost', text: 'Export CSV', href: API.exportUrl(slug, ent.periodic ? period() : {}) }),
    ];
    (extraButtons || []).forEach((b) => buttons.push(b));
    return el('div', { class: 'toolbar' }, buttons);
  }

  function cellContent(field, row) {
    const v = row[field.name];
    if (field.type === 'url') {
      return v ? el('a', { href: v, target: '_blank', rel: 'noopener', class: 'link', text: 'Open ↗' }) : '—';
    }
    if (field.type === 'textarea') {
      const s = v ? String(v) : '';
      return s.length > 50 ? el('span', { title: s, text: s.slice(0, 50) + '…' }) : (s || '—');
    }
    if (field.type === 'select' && (field.name === 'status' || field.name === 'priority' || field.name === 'page_type')) {
      return el('span', { class: 'badge badge-' + String(v).toLowerCase(), text: v || '—' });
    }
    return fmtValue(field.type, v);
  }

  function dataTable(slug, rows) {
    const ent = entity(slug);
    if (!rows.length) {
      return el('div', { class: 'empty' }, [
        el('div', { class: 'empty-icon', text: '∅' }),
        el('p', { text: 'No ' + ent.label.toLowerCase() + ' yet for this period.' }),
        el('button', { class: 'btn btn-primary', html: '+ Add ' + ent.singular, onClick: () => openForm(slug) }),
      ]);
    }
    const table = el('table', { class: 'data-table' });
    const thead = el('thead', {}, el('tr', {}, ent.fields.map((f) => el('th', { text: f.label })).concat([el('th', { class: 'col-actions', text: '' })])));
    const tbody = el('tbody');
    rows.forEach((row) => {
      const tds = ent.fields.map((f) => el('td', {}, cellContent(f, row)));
      tds.push(el('td', { class: 'col-actions' }, [
        el('button', { class: 'icon-btn', title: 'Edit', html: '✎', onClick: () => openForm(slug, row) }),
        el('button', { class: 'icon-btn icon-danger', title: 'Delete', html: '🗑', onClick: () => confirmDialog('Delete this ' + ent.singular.toLowerCase() + '?', async () => {
          try { await API.del(slug + '/' + row.id); toast('Deleted', 'success'); App.refresh(); }
          catch (e) { toast(e.message, 'error'); }
        }) }),
      ]));
      tbody.appendChild(el('tr', {}, tds));
    });
    table.appendChild(thead);
    table.appendChild(tbody);
    return el('div', { class: 'table-wrap' }, table);
  }

  async function entityPage(slug) {
    const ent = entity(slug);
    const params = ent.periodic ? period() : {};
    const rows = await API.get(slug, params);
    const view = el('div', {}, [
      el('div', { class: 'page-head' }, [
        el('div', {}, [el('h2', { text: ent.label }), el('p', { class: 'muted', text: rows.length + ' record(s)' + (ent.periodic ? ' in ' + monthName(period().month, true) + ' ' + period().year : '') })]),
      ]),
      toolbar(slug),
      dataTable(slug, rows),
    ]);
    return view;
  }

  // ─── Dashboard ────────────────────────────────────────────────────────────────

  function kpiCard(label, value, sub, accent) {
    return el('div', { class: 'kpi' + (accent ? ' kpi-accent' : '') }, [
      el('div', { class: 'kpi-value', text: value }),
      el('div', { class: 'kpi-label', text: label }),
      sub ? el('div', { class: 'kpi-sub', text: sub }) : null,
    ]);
  }

  async function dashboard() {
    const p = period();
    const d = await API.get('dashboard', p);
    const ents = App.schema.entities;

    const totalContent = Object.keys(d.counts).reduce((s, k) => s + d.counts[k], 0);
    const kpis = el('div', { class: 'kpi-grid' }, [
      kpiCard('Total Activities', String(totalContent), monthName(p.month, true) + ' ' + p.year, true),
      kpiCard('Blog Posts', String(d.counts['blog-posts'] || 0)),
      kpiCard('Social Posts', String(d.counts['social-posts'] || 0)),
      kpiCard('Videos', String(d.counts['videos'] || 0)),
      kpiCard('Email Open Rate', fmtNum(d.email.avg_open) + '%', d.email.count + ' campaign(s)'),
      kpiCard('Landing Pages', String(d.counts['landing-pages'] || 0)),
    ]);

    const mixCanvas = el('canvas');
    const taskCanvas = el('canvas');
    const campCanvas = el('canvas');

    const grid = el('div', { class: 'card-grid' }, [
      el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Content Mix' }), el('div', { class: 'chart-box' }, mixCanvas)]),
      el('div', { class: 'card' }, [el('h3', { text: 'Task Status' }), el('div', { class: 'chart-box chart-box-sm' }, taskCanvas)]),
      el('div', { class: 'card' }, [el('h3', { text: 'Campaign Status' }), el('div', { class: 'chart-box chart-box-sm' }, campCanvas)]),
    ]);

    const view = el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Dashboard' }), el('p', { class: 'muted', text: 'Overview for ' + monthName(p.month, true) + ' ' + p.year })]),
      kpis,
      grid,
    ]);

    setTimeout(() => {
      const labels = [], data = [], slugs = Object.keys(d.counts).filter((s) => d.counts[s] > 0);
      slugs.forEach((s) => { labels.push(ents[s].label); data.push(d.counts[s]); });
      if (data.length) Charts.doughnut(mixCanvas, labels, data);
      else mixCanvas.parentNode.appendChild(el('p', { class: 'muted', text: 'No content recorded for this month.' }));
      Charts.doughnut(taskCanvas, ['Planned', 'Ongoing', 'Done'], [d.tasks.planned, d.tasks.ongoing, d.tasks.done], ['#f59e0b', '#06b6d4', '#10b981']);
      Charts.doughnut(campCanvas, ['Planned', 'Ongoing', 'Done'], [d.campaigns.planned, d.campaigns.ongoing, d.campaigns.done], ['#f59e0b', '#06b6d4', '#10b981']);
    }, 0);

    return view;
  }

  // ─── Monthly overview data entry ───────────────────────────────────────────────

  async function overview() {
    const p = period();
    const data = await API.get('monthly-overview', p);
    const groups = App.schema.overview_groups;
    const form = el('div', { class: 'overview-form' });
    const inputs = {};
    Object.keys(groups).forEach((groupName) => {
      const grid = el('div', { class: 'form-grid' });
      groups[groupName].forEach((f) => {
        const node = el('input', { type: 'number', step: (f.type === 'percent' || f.type === 'float') ? 'any' : '1', value: data[f.name] != null ? data[f.name] : 0 });
        inputs[f.name] = node;
        grid.appendChild(el('div', { class: 'form-field' }, [el('label', { text: f.label }), node]));
      });
      form.appendChild(el('div', { class: 'card' }, [el('h3', { text: groupName }), grid]));
    });
    const notes = el('textarea', { rows: 3 });
    notes.value = data.notes || '';
    form.appendChild(el('div', { class: 'card' }, [el('h3', { text: 'Notes' }), notes]));

    async function doSave() {
      const payload = { month: p.month, year: p.year, notes: notes.value };
      Object.keys(inputs).forEach((k) => { payload[k] = inputs[k].value; });
      try { await API.post('monthly-overview', payload); toast('Overview saved', 'success'); App.refresh(); }
      catch (e) { toast(e.message, 'error'); }
    }

    return el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Monthly Overview' }), el('p', { class: 'muted', text: 'Aggregate channel metrics for ' + monthName(p.month, true) + ' ' + p.year })]),
      el('div', { class: 'toolbar' }, [el('button', { class: 'btn btn-primary', text: 'Save Monthly Overview', onClick: doSave })]),
      form,
    ]);
  }

  // ─── Comparison (vs previous months) ────────────────────────────────────────────

  async function comparison() {
    const p = period();
    const monthsSel = el('select', {}, [3, 6, 12].map((n) => el('option', { value: n, text: 'Last ' + n + ' months', selected: n === 6 })));
    const contentCanvas = el('canvas');
    const audienceCanvas = el('canvas');
    const emailCanvas = el('canvas');
    const deltaWrap = el('div', { class: 'delta-grid' });

    async function load() {
      const res = await API.get('comparison', { month: p.month, year: p.year, months: monthsSel.value });
      const s = res.series;
      const labels = s.map((x) => x.label);
      const ents = App.schema.entities;

      const contentSlugs = ['blog-posts', 'social-posts', 'videos', 'landing-pages', 'email-campaigns'];
      Charts.line(contentCanvas, labels, contentSlugs.map((slug) => ({ label: ents[slug].label, data: s.map((x) => x[slug] || 0) })));

      Charts.bar(audienceCanvas, labels, [
        { label: 'Active Users', data: s.map((x) => x.active_users) },
        { label: 'YouTube Views', data: s.map((x) => x.yt_views) },
        { label: 'LinkedIn Followers', data: s.map((x) => x.li_followers) },
      ]);

      Charts.line(emailCanvas, labels, [
        { label: 'Open Rate %', data: s.map((x) => x.email_open) },
        { label: 'Click Rate %', data: s.map((x) => x.email_click) },
      ]);

      clear(deltaWrap);
      const last = s[s.length - 1] || {}, prev = s[s.length - 2] || {};
      const metrics = [
        ['Total Clicks', 'total_clicks'], ['Active Users', 'active_users'], ['Impressions', 'total_impressions'],
        ['YouTube Views', 'yt_views'], ['Community Total', 'community_total'], ['LinkedIn Followers', 'li_followers'],
      ];
      metrics.forEach(([label, key]) => {
        const cur = Number(last[key] || 0), pre = Number(prev[key] || 0);
        const diff = cur - pre;
        const pct = pre ? (diff / pre) * 100 : 0;
        const up = diff >= 0;
        deltaWrap.appendChild(el('div', { class: 'delta-card' }, [
          el('div', { class: 'kpi-value', text: cur.toLocaleString() }),
          el('div', { class: 'kpi-label', text: label }),
          el('div', { class: 'delta ' + (up ? 'up' : 'down'), text: (up ? '▲ ' : '▼ ') + fmtNum(Math.abs(pct)) + '% vs prev' }),
        ]));
      });
    }

    monthsSel.addEventListener('change', load);

    const view = el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Comparison & Trends' }), el('p', { class: 'muted', text: 'Combined metrics compared across recent months' })]),
      el('div', { class: 'toolbar' }, [monthsSel]),
      deltaWrap,
      el('div', { class: 'card-grid' }, [
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Content Output Over Time' }), el('div', { class: 'chart-box' }, contentCanvas)]),
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Audience & Reach' }), el('div', { class: 'chart-box' }, audienceCanvas)]),
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Email Engagement' }), el('div', { class: 'chart-box' }, emailCanvas)]),
      ]),
    ]);
    setTimeout(load, 0);
    return view;
  }

  // ─── Analytics (full year) ───────────────────────────────────────────────────────

  async function analytics() {
    const year = period().year;
    const res = await API.get('analytics/' + year);
    const labels = res.content.map((c) => monthName(c.month));
    const ents = App.schema.entities;

    const contentCanvas = el('canvas');
    const emailCanvas = el('canvas');
    const usersCanvas = el('canvas');
    const socialCanvas = el('canvas');

    const view = el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Analytics ' + year }), el('p', { class: 'muted', text: 'Monthly performance across the year' })]),
      el('div', { class: 'card-grid' }, [
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Content Published per Month' }), el('div', { class: 'chart-box' }, contentCanvas)]),
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Email Performance' }), el('div', { class: 'chart-box' }, emailCanvas)]),
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Users & Clicks' }), el('div', { class: 'chart-box' }, usersCanvas)]),
        el('div', { class: 'card card-span-2' }, [el('h3', { text: 'Social Reach (LinkedIn / Facebook / X)' }), el('div', { class: 'chart-box' }, socialCanvas)]),
      ]),
    ]);

    setTimeout(() => {
      const contentSlugs = ['blog-posts', 'documentations', 'social-posts', 'community-posts', 'videos', 'landing-pages'];
      Charts.bar(contentCanvas, labels, contentSlugs.map((slug) => ({ label: ents[slug].label, data: res.content.map((c) => c[slug] || 0) })), true);
      Charts.line(emailCanvas, labels, [
        { label: 'Avg Open %', data: res.emails.map((e) => Number(e.avg_open)) },
        { label: 'Avg Click %', data: res.emails.map((e) => Number(e.avg_click)) },
      ]);
      Charts.line(usersCanvas, labels, [
        { label: 'Active Users', data: res.overview.map((o) => Number(o.active_users || 0)) },
        { label: 'Total Clicks', data: res.overview.map((o) => Number(o.total_clicks || 0)) },
      ]);
      Charts.line(socialCanvas, labels, [
        { label: 'LinkedIn Impressions', data: res.overview.map((o) => Number(o.li_impressions || 0)) },
        { label: 'Facebook Reach', data: res.overview.map((o) => Number(o.fb_reach || 0)) },
        { label: 'X Impressions', data: res.overview.map((o) => Number(o.tw_impressions || 0)) },
      ]);
    }, 0);
    return view;
  }

  // ─── Planning (tasks) ────────────────────────────────────────────────────────────

  function taskCard(t) {
    return el('div', { class: 'board-card priority-' + (t.priority || 'medium') }, [
      el('div', { class: 'board-card-head' }, [
        el('strong', { text: t.title }),
        el('span', { class: 'badge badge-' + (t.channel || '').toLowerCase().replace(/[^a-z]/g, '') , text: t.channel || '' }),
      ]),
      t.description ? el('p', { class: 'muted', text: t.description }) : null,
      el('div', { class: 'board-card-meta' }, [
        t.due_date ? el('span', { text: '📅 ' + t.due_date }) : null,
        el('span', { class: 'pill', text: 'P: ' + (t.priority || 'medium') }),
        (t.progress != null) ? el('span', { class: 'pill', text: t.progress + '%' }) : null,
      ]),
      el('div', { class: 'board-card-actions' }, [
        el('button', { class: 'icon-btn', html: '✎', title: 'Edit', onClick: () => openForm('tasks', t) }),
        el('button', { class: 'icon-btn icon-danger', html: '🗑', title: 'Delete', onClick: () => confirmDialog('Delete task?', async () => { await API.del('tasks/' + t.id); toast('Deleted', 'success'); App.refresh(); }) }),
      ]),
    ]);
  }

  async function planning() {
    const p = period();
    const rows = await API.get('tasks', p);
    const cols = { planned: [], ongoing: [], done: [] };
    rows.forEach((t) => { (cols[t.status] || cols.planned).push(t); });

    const board = el('div', { class: 'board' }, ['planned', 'ongoing', 'done'].map((status) =>
      el('div', { class: 'board-col board-col-' + status }, [
        el('div', { class: 'board-col-head' }, [el('span', { text: status.charAt(0).toUpperCase() + status.slice(1) }), el('span', { class: 'count', text: cols[status].length })]),
        el('div', { class: 'board-col-body' }, cols[status].length ? cols[status].map(taskCard) : [el('p', { class: 'muted', text: 'Nothing here.' })]),
      ])
    ));

    return el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Planning & Tasks' }), el('p', { class: 'muted', text: 'Tasks for ' + monthName(p.month, true) + ' ' + p.year + ' — by status' })]),
      toolbar('tasks'),
      board,
    ]);
  }

  // ─── Campaigns board ──────────────────────────────────────────────────────────────

  function campaignCard(c) {
    return el('div', { class: 'board-card' }, [
      el('div', { class: 'board-card-head' }, [el('strong', { text: c.name }), el('span', { class: 'badge', text: c.channel || '' })]),
      c.objective ? el('p', { class: 'muted', text: c.objective }) : null,
      el('div', { class: 'board-card-meta' }, [
        (c.start_date || c.end_date) ? el('span', { text: '📅 ' + (c.start_date || '?') + ' → ' + (c.end_date || '?') }) : null,
        (Number(c.budget) > 0) ? el('span', { class: 'pill', text: 'Budget ' + fmtNum(c.budget) }) : null,
        (Number(c.spend) > 0) ? el('span', { class: 'pill', text: 'Spend ' + fmtNum(c.spend) }) : null,
      ]),
      c.results ? el('p', { class: 'muted small', text: 'Results: ' + c.results }) : null,
      el('div', { class: 'board-card-actions' }, [
        el('button', { class: 'icon-btn', html: '✎', title: 'Edit', onClick: () => openForm('campaigns', c) }),
        el('button', { class: 'icon-btn icon-danger', html: '🗑', title: 'Delete', onClick: () => confirmDialog('Delete campaign?', async () => { await API.del('campaigns/' + c.id); toast('Deleted', 'success'); App.refresh(); }) }),
      ]),
    ]);
  }

  async function campaigns() {
    const p = period();
    const rows = await API.get('campaigns', p);
    const cols = { planned: [], ongoing: [], done: [] };
    rows.forEach((c) => { (cols[c.status] || cols.planned).push(c); });

    const board = el('div', { class: 'board' }, ['planned', 'ongoing', 'done'].map((status) =>
      el('div', { class: 'board-col board-col-' + status }, [
        el('div', { class: 'board-col-head' }, [el('span', { text: status.charAt(0).toUpperCase() + status.slice(1) }), el('span', { class: 'count', text: cols[status].length })]),
        el('div', { class: 'board-col-body' }, cols[status].length ? cols[status].map(campaignCard) : [el('p', { class: 'muted', text: 'Nothing here.' })]),
      ])
    ));

    return el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Campaigns' }), el('p', { class: 'muted', text: 'Ongoing & planned campaigns for ' + monthName(p.month, true) + ' ' + p.year })]),
      toolbar('campaigns'),
      board,
    ]);
  }

  // ─── Monthly report ───────────────────────────────────────────────────────────────

  async function monthlyReport() {
    const p = period();
    const r = await API.get('monthly-report', p);
    const ents = App.schema.entities;
    const sections = el('div', { class: 'report' });

    const summary = el('div', { class: 'kpi-grid' }, Object.keys(r.sections).map((slug) =>
      kpiCard(ents[slug] ? ents[slug].label : slug, String(r.sections[slug].rows.length))
    ));

    Object.keys(r.sections).forEach((slug) => {
      const sec = r.sections[slug];
      if (!sec.rows.length) return;
      const ent = ents[slug];
      const table = el('table', { class: 'data-table' });
      table.appendChild(el('thead', {}, el('tr', {}, ent.fields.map((f) => el('th', { text: f.label })))));
      const tb = el('tbody');
      sec.rows.forEach((row) => tb.appendChild(el('tr', {}, ent.fields.map((f) => el('td', {}, cellContent(f, row))))));
      table.appendChild(tb);
      sections.appendChild(el('div', { class: 'card' }, [el('h3', { text: sec.label + ' (' + sec.rows.length + ')' }), el('div', { class: 'table-wrap' }, table)]));
    });

    return el('div', {}, [
      el('div', { class: 'page-head' }, [
        el('div', {}, [el('h2', { text: 'Monthly Report' }), el('p', { class: 'muted', text: monthName(p.month, true) + ' ' + p.year })]),
        el('button', { class: 'btn btn-ghost', text: '🖨 Print / Save PDF', onClick: () => window.print() }),
      ]),
      summary,
      sections,
    ]);
  }

  // ─── Yearly report ──────────────────────────────────────────────────────────────────

  async function yearlyReport() {
    const year = period().year;
    const r = await API.get('yearly-report', { year });
    const totalsGrid = el('div', { class: 'kpi-grid' }, Object.keys(r.totals).map((slug) => kpiCard(r.totals[slug].label, String(r.totals[slug].total))));

    const ot = r.overview_totals || {};
    const metricGrid = el('div', { class: 'kpi-grid' }, [
      kpiCard('Active Users (sum)', Number(ot.active_users || 0).toLocaleString(), null, true),
      kpiCard('Total Clicks', Number(ot.total_clicks || 0).toLocaleString()),
      kpiCard('Impressions', Number(ot.total_impressions || 0).toLocaleString()),
      kpiCard('YouTube Views', Number(ot.yt_views || 0).toLocaleString()),
      kpiCard('Email Avg Open', fmtNum(r.email.avg_open) + '%', r.email.count + ' campaigns'),
      kpiCard('Email Recipients', Number(r.email.total_recipients || 0).toLocaleString()),
    ]);

    const canvas = el('canvas');
    const view = el('div', {}, [
      el('div', { class: 'page-head' }, [
        el('div', {}, [el('h2', { text: 'Yearly Report ' + year }), el('p', { class: 'muted', text: 'Automatically compiled from monthly data' })]),
        el('button', { class: 'btn btn-ghost', text: '🖨 Print / Save PDF', onClick: () => window.print() }),
      ]),
      el('h3', { class: 'section-title', text: 'Content Totals' }),
      totalsGrid,
      el('h3', { class: 'section-title', text: 'Audience & Engagement' }),
      metricGrid,
      el('div', { class: 'card' }, [el('h3', { text: 'Monthly Content Trend' }), el('div', { class: 'chart-box' }, canvas)]),
    ]);

    setTimeout(() => {
      const labels = r.analytics.content.map((c) => monthName(c.month));
      const ents = App.schema.entities;
      const slugs = ['blog-posts', 'social-posts', 'videos', 'email-campaigns', 'landing-pages'];
      Charts.bar(canvas, labels, slugs.map((slug) => ({ label: ents[slug].label, data: r.analytics.content.map((c) => c[slug] || 0) })), true);
    }, 0);
    return view;
  }

  // ─── Appearance settings ──────────────────────────────────────────────────────────────

  const FONT_OPTIONS = ['Inter', 'Roboto', 'Open Sans', 'Lato', 'Poppins', 'Montserrat', 'Nunito', 'Work Sans', 'Source Sans 3', 'Raleway', 'Merriweather', 'Playfair Display'];

  function settings() {
    const s = Object.assign({}, App.settings);
    const fields = {};

    function colorField(key, label) {
      const input = el('input', { type: 'color', value: s[key] || '#000000' });
      const hex = el('input', { type: 'text', class: 'hex', value: s[key] || '' });
      input.addEventListener('input', () => { hex.value = input.value; s[key] = input.value; preview(); });
      hex.addEventListener('input', () => { if (/^#[0-9a-fA-F]{6}$/.test(hex.value)) { input.value = hex.value; s[key] = hex.value; preview(); } });
      fields[key] = () => s[key];
      return el('div', { class: 'form-field' }, [el('label', { text: label }), el('div', { class: 'color-row' }, [input, hex])]);
    }

    function fontField(key, label) {
      const sel = el('select', {}, FONT_OPTIONS.map((f) => el('option', { value: f, text: f, selected: f === s[key] })));
      sel.addEventListener('change', () => { s[key] = sel.value; App.ensureFont(sel.value); preview(); });
      fields[key] = () => s[key];
      return el('div', { class: 'form-field' }, [el('label', { text: label }), sel]);
    }

    function rangeField(key, label, min, max, unit) {
      const out = el('span', { class: 'range-val', text: (s[key] || min) + unit });
      const input = el('input', { type: 'range', min, max, value: s[key] || min });
      input.addEventListener('input', () => { s[key] = input.value; out.textContent = input.value + unit; preview(); });
      fields[key] = () => s[key];
      return el('div', { class: 'form-field' }, [el('label', {}, [label + ' ', out]), input]);
    }

    function themeField() {
      const sel = el('select', {}, ['light', 'dark'].map((t) => el('option', { value: t, text: t.charAt(0).toUpperCase() + t.slice(1), selected: t === s.theme })));
      sel.addEventListener('change', () => { s.theme = sel.value; preview(); });
      fields.theme = () => s.theme;
      return el('div', { class: 'form-field' }, [el('label', { text: 'Theme' }), sel]);
    }

    function textField(key, label) {
      const input = el('input', { type: 'text', value: s[key] || '' });
      input.addEventListener('input', () => { s[key] = input.value; });
      fields[key] = () => s[key];
      return el('div', { class: 'form-field' }, [el('label', { text: label }), input]);
    }

    function preview() { App.applySettings(s, true); }

    const view = el('div', {}, [
      el('div', { class: 'page-head' }, [el('h2', { text: 'Appearance' }), el('p', { class: 'muted', text: 'Customize colors, fonts and styles. Changes preview live.' })]),
      el('div', { class: 'card-grid' }, [
        el('div', { class: 'card' }, [el('h3', { text: 'Branding' }), el('div', { class: 'form-grid' }, [
          textField('app_title', 'App Title'),
          themeField(),
        ])]),
        el('div', { class: 'card' }, [el('h3', { text: 'Colors' }), el('div', { class: 'form-grid' }, [
          colorField('primary_color', 'Primary'),
          colorField('accent_color', 'Accent'),
          colorField('sidebar_bg', 'Sidebar Background'),
          colorField('sidebar_text', 'Sidebar Text'),
        ])]),
        el('div', { class: 'card' }, [el('h3', { text: 'Typography' }), el('div', { class: 'form-grid' }, [
          fontField('font_family', 'Body Font'),
          fontField('heading_font', 'Heading Font'),
          rangeField('font_size', 'Base Font Size', 12, 18, 'px'),
        ])]),
        el('div', { class: 'card' }, [el('h3', { text: 'Shape' }), el('div', { class: 'form-grid' }, [
          rangeField('border_radius', 'Corner Radius', 0, 24, 'px'),
        ])]),
      ]),
      el('div', { class: 'toolbar' }, [
        el('button', { class: 'btn btn-primary', text: 'Save Appearance', onClick: async () => {
          try {
            const payload = {};
            Object.keys(fields).forEach((k) => { payload[k] = fields[k](); });
            const saved = await API.put('settings', payload);
            App.settings = saved;
            App.applySettings(saved, false);
            toast('Appearance saved', 'success');
          } catch (e) { toast(e.message, 'error'); }
        } }),
        el('button', { class: 'btn btn-ghost', text: 'Reset to defaults', onClick: async () => {
          const saved = await API.put('settings', App.schema.default_settings);
          App.settings = saved; App.applySettings(saved, false); App.navigate('settings'); toast('Reset to defaults', 'success');
        } }),
      ]),
    ]);
    return view;
  }

  window.Pages = { entityPage, dashboard, overview, comparison, analytics, planning, campaigns, monthlyReport, yearlyReport, settings, openForm };
})();
