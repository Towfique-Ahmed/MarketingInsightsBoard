/* Application bootstrap: state, theming, navigation, routing. */
(function () {
  const { el, clear, toast, monthName } = UI;

  const ICONS = {
    'file-text': '📝', book: '📚', share: '📣', users: '👥', mail: '✉️', video: '🎬',
    layout: '🧩', search: '🔍', activity: '📊', 'check-square': '✅', megaphone: '📢',
    dashboard: '📈', overview: '🗂️', comparison: '🔀', analytics: '📉',
    'monthly-report': '🧾', 'yearly-report': '📅', settings: '⚙️',
  };

  const loadedFonts = new Set();

  const App = {
    schema: null,
    settings: null,
    period: { month: new Date().getMonth() + 1, year: new Date().getFullYear() },
    route: 'dashboard',

    ensureFont(name) {
      if (!name) return;
      loadedFonts.add(name);
      const families = Array.from(loadedFonts).map((f) => 'family=' + encodeURIComponent(f) + ':wght@400;500;600;700;800').join('&');
      let link = document.getElementById('dynamic-fonts');
      if (!link) { link = el('link', { id: 'dynamic-fonts', rel: 'stylesheet' }); document.head.appendChild(link); }
      link.href = 'https://fonts.googleapis.com/css2?' + families + '&display=swap';
    },

    applySettings(s, preview) {
      const root = document.documentElement;
      const set = (k, v) => v != null && root.style.setProperty(k, v);
      set('--color-primary', s.primary_color);
      set('--color-accent', s.accent_color);
      set('--sidebar-bg', s.sidebar_bg);
      set('--sidebar-text', s.sidebar_text);
      set('--font-size', (s.font_size || 15) + 'px');
      set('--radius', (s.border_radius || 12) + 'px');
      if (s.font_family) { set('--font-family', "'" + s.font_family + "', system-ui, sans-serif"); this.ensureFont(s.font_family); }
      if (s.heading_font) { set('--heading-font', "'" + s.heading_font + "', system-ui, sans-serif"); this.ensureFont(s.heading_font); }
      if (s.theme) root.setAttribute('data-theme', s.theme);
      if (s.app_title) {
        document.title = s.app_title;
        const brand = document.querySelector('.brand-name');
        if (brand) brand.textContent = s.app_title;
      }
    },

    navigate(route) { window.location.hash = '#/' + route; },

    refresh() { this.render(); },

    async render() {
      const view = document.getElementById('view');
      const title = document.getElementById('page-title');
      clear(view);
      view.appendChild(el('div', { class: 'loading', text: 'Loading…' }));

      const parts = this.route.split('/');
      let node, label;
      try {
        if (parts[0] === 'e' && parts[1]) {
          const slug = parts[1];
          const ent = this.schema.entities[slug];
          label = ent ? ent.label : slug;
          if (slug === 'tasks') node = await Pages.planning();
          else if (slug === 'campaigns') node = await Pages.campaigns();
          else node = await Pages.entityPage(slug);
        } else {
          const map = {
            dashboard: ['Dashboard', Pages.dashboard],
            overview: ['Monthly Overview', Pages.overview],
            comparison: ['Comparison & Trends', Pages.comparison],
            analytics: ['Analytics', Pages.analytics],
            'monthly-report': ['Monthly Report', Pages.monthlyReport],
            'yearly-report': ['Yearly Report', Pages.yearlyReport],
            settings: ['Appearance', Pages.settings],
          };
          const entry = map[parts[0]] || map.dashboard;
          label = entry[0];
          node = await entry[1]();
        }
      } catch (e) {
        node = el('div', { class: 'error-box' }, [el('h3', { text: 'Something went wrong' }), el('p', { text: e.message })]);
        label = 'Error';
      }
      title.textContent = label;
      clear(view);
      view.appendChild(node);
      this.highlightNav();
    },

    highlightNav() {
      document.querySelectorAll('.nav-item').forEach((a) => {
        a.classList.toggle('active', a.dataset.route === this.route);
      });
    },

    buildNav() {
      const nav = document.getElementById('nav');
      clear(nav);
      const ents = this.schema.entities;

      const groups = [
        { title: 'Overview', items: [
          { route: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
          { route: 'overview', label: 'Monthly Overview', icon: 'overview' },
          { route: 'comparison', label: 'Comparison', icon: 'comparison' },
          { route: 'analytics', label: 'Analytics', icon: 'analytics' },
        ] },
        { title: 'Content', items: Object.keys(ents).filter((s) => ents[s].group === 'Content').map((s) => ({ route: 'e/' + s, label: ents[s].label, icon: ents[s].icon })) },
        { title: 'Planning', items: Object.keys(ents).filter((s) => ents[s].group === 'Planning').map((s) => ({ route: 'e/' + s, label: ents[s].label, icon: ents[s].icon })) },
        { title: 'Reports', items: [
          { route: 'monthly-report', label: 'Monthly Report', icon: 'monthly-report' },
          { route: 'yearly-report', label: 'Yearly Report', icon: 'yearly-report' },
        ] },
        { title: 'Settings', items: [{ route: 'settings', label: 'Appearance', icon: 'settings' }] },
      ];

      groups.forEach((g) => {
        nav.appendChild(el('div', { class: 'nav-group-title', text: g.title }));
        g.items.forEach((it) => {
          nav.appendChild(el('a', {
            class: 'nav-item', href: '#/' + it.route, dataset: { route: it.route },
            onClick: () => { document.getElementById('sidebar').classList.remove('open'); },
          }, [el('span', { class: 'nav-icon', text: ICONS[it.icon] || '•' }), el('span', { text: it.label })]));
        });
      });
    },

    initPeriodPicker() {
      const monthSel = document.getElementById('filter-month');
      const yearSel = document.getElementById('filter-year');
      for (let m = 1; m <= 12; m++) {
        monthSel.appendChild(el('option', { value: m, text: monthName(m, true), selected: m === this.period.month }));
      }
      const cy = new Date().getFullYear();
      for (let y = cy + 1; y >= cy - 6; y--) {
        yearSel.appendChild(el('option', { value: y, text: y, selected: y === this.period.year }));
      }
      monthSel.addEventListener('change', () => { this.period.month = Number(monthSel.value); this.render(); });
      yearSel.addEventListener('change', () => { this.period.year = Number(yearSel.value); this.render(); });
    },

    handleHash() {
      const h = window.location.hash.replace(/^#\/?/, '') || 'dashboard';
      this.route = h;
      this.render();
    },

    async init() {
      try {
        const [schema, settings] = await Promise.all([API.get('schema'), API.get('settings')]);
        this.schema = schema;
        this.settings = settings;
        this.applySettings(settings, false);
        this.buildNav();
        this.initPeriodPicker();

        document.getElementById('menu-toggle').addEventListener('click', () => {
          document.getElementById('sidebar').classList.toggle('open');
        });
        window.addEventListener('hashchange', () => this.handleHash());
        this.handleHash();
      } catch (e) {
        document.getElementById('view').appendChild(el('div', { class: 'error-box' }, [
          el('h3', { text: 'Failed to load' }), el('p', { text: e.message }),
        ]));
      }
    },
  };

  window.App = App;
  document.addEventListener('DOMContentLoaded', () => App.init());
})();
