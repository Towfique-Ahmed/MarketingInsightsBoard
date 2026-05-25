/* Chart helpers built on Chart.js. Charts are tracked per-canvas so re-renders
   (e.g. when the period changes or data is edited) cleanly replace old charts. */
(function () {
  const registry = new WeakMap();

  function cssVar(name, fallback) {
    const v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return v || fallback;
  }

  function palette() {
    const primary = cssVar('--color-primary', '#4f46e5');
    const accent = cssVar('--color-accent', '#8b5cf6');
    return [primary, accent, '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#14b8a6', '#6366f1', '#84cc16'];
  }

  function withAlpha(hex, a) {
    const m = hex.replace('#', '');
    if (m.length !== 6) return hex;
    const r = parseInt(m.slice(0, 2), 16), g = parseInt(m.slice(2, 4), 16), b = parseInt(m.slice(4, 6), 16);
    return `rgba(${r},${g},${b},${a})`;
  }

  function baseOptions(extra) {
    const text = cssVar('--text-muted', '#64748b');
    const grid = cssVar('--border', '#e2e8f0');
    return Object.assign({
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { labels: { color: text, usePointStyle: true, boxWidth: 8, font: { size: 12 } } },
        tooltip: { padding: 10, cornerRadius: 8 },
      },
      scales: {
        x: { ticks: { color: text }, grid: { color: grid, display: false } },
        y: { ticks: { color: text }, grid: { color: grid }, beginAtZero: true },
      },
    }, extra || {});
  }

  function render(canvas, config) {
    if (registry.has(canvas)) { registry.get(canvas).destroy(); }
    const chart = new Chart(canvas.getContext('2d'), config);
    registry.set(canvas, chart);
    return chart;
  }

  function line(canvas, labels, datasets) {
    const pal = palette();
    return render(canvas, {
      type: 'line',
      data: {
        labels,
        datasets: datasets.map((d, i) => ({
          label: d.label,
          data: d.data,
          borderColor: d.color || pal[i % pal.length],
          backgroundColor: withAlpha(d.color || pal[i % pal.length], 0.12),
          tension: 0.35,
          fill: d.fill !== false,
          pointRadius: 3,
          borderWidth: 2,
        })),
      },
      options: baseOptions(),
    });
  }

  function bar(canvas, labels, datasets, stacked) {
    const pal = palette();
    return render(canvas, {
      type: 'bar',
      data: {
        labels,
        datasets: datasets.map((d, i) => ({
          label: d.label,
          data: d.data,
          backgroundColor: d.color || pal[i % pal.length],
          borderRadius: 6,
          maxBarThickness: 42,
        })),
      },
      options: baseOptions(stacked ? { scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true } } } : null),
    });
  }

  function doughnut(canvas, labels, data, colors) {
    const pal = colors || palette();
    return render(canvas, {
      type: 'doughnut',
      data: { labels, datasets: [{ data, backgroundColor: pal, borderWidth: 0 }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: { legend: { position: 'bottom', labels: { color: cssVar('--text-muted', '#64748b'), usePointStyle: true, boxWidth: 8, padding: 14 } } },
      },
    });
  }

  window.Charts = { line, bar, doughnut, palette, withAlpha };
})();
