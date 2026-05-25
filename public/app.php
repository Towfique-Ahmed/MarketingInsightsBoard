<?php
/** @var array $settings */
$h = fn($k, $d = '') => htmlspecialchars((string) ($settings[$k] ?? $d), ENT_QUOTES);
$fonts = array_unique(array_filter([$settings['font_family'] ?? 'Inter', $settings['heading_font'] ?? 'Inter']));
$fontQuery = implode('&', array_map(fn($f) => 'family=' . rawurlencode($f) . ':wght@400;500;600;700;800', $fonts));
?>
<!doctype html>
<html lang="en" data-theme="<?= $h('theme', 'light') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h('app_title', 'Marketing Insights Board') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?<?= $fontQuery ?>&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        :root {
            --color-primary: <?= $h('primary_color', '#4f46e5') ?>;
            --color-accent: <?= $h('accent_color', '#8b5cf6') ?>;
            --sidebar-bg: <?= $h('sidebar_bg', '#0f172a') ?>;
            --sidebar-text: <?= $h('sidebar_text', '#cbd5e1') ?>;
            --font-family: '<?= $h('font_family', 'Inter') ?>', system-ui, -apple-system, sans-serif;
            --heading-font: '<?= $h('heading_font', 'Inter') ?>', system-ui, sans-serif;
            --font-size: <?= $h('font_size', '15') ?>px;
            --radius: <?= $h('border_radius', '12') ?>px;
        }
    </style>
</head>
<body>
    <div id="app">
        <aside id="sidebar" class="sidebar">
            <div class="brand">
                <span class="brand-dot"></span>
                <span class="brand-name"><?= $h('app_title', 'Marketing Insights Board') ?></span>
            </div>
            <nav id="nav" class="nav"></nav>
        </aside>

        <div class="content">
            <header class="topbar">
                <button id="menu-toggle" class="icon-btn" aria-label="Toggle menu">&#9776;</button>
                <h1 id="page-title">Dashboard</h1>
                <div class="topbar-right">
                    <div class="period-picker">
                        <select id="filter-month"></select>
                        <select id="filter-year"></select>
                    </div>
                </div>
            </header>
            <main id="view" class="view"></main>
        </div>
    </div>

    <div id="modal-root"></div>
    <div id="toast-root" class="toast-root"></div>

    <script src="assets/vendor/chart.umd.min.js"></script>
    <script src="assets/js/api.js"></script>
    <script src="assets/js/ui.js"></script>
    <script src="assets/js/charts.js"></script>
    <script src="assets/js/pages.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
