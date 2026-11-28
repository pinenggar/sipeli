<?php
/**
 * Application shell — document head, sidebar, and topbar.
 *
 * Expected variables (all optional):
 *   $pageTitle   string  Title shown in <title> and topbar
 *   $activeNav   string  dashboard|tambah|cari|rekap
 *   $crumbs      array   [label => url|null]
 *   $topbarActions string Raw HTML for topbar action buttons
 *   $bodyClass   string  Extra class on <body>
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? '';
$crumbs = $crumbs ?? [];
$topbarActions = $topbarActions ?? '';
$bodyClass = $bodyClass ?? '';

$admin = $_SESSION['admin'] ?? ['username' => 'admin'];
$username = (string) ($admin['username'] ?? 'admin');
$initial = strtoupper(mb_substr($username, 0, 1));

$navItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard',       'href' => url('pages/dashboard.php'), 'icon' => 'dashboard'],
    ['key' => 'tambah',    'label' => 'Tambah Perizinan', 'href' => url('pages/perizinan_form.php'), 'icon' => 'plus'],
    ['key' => 'cari',      'label' => 'Cari Data',        'href' => url('pages/cari.php'), 'icon' => 'search'],
    ['key' => 'rekap',     'label' => 'Rekap',            'href' => url('pages/rekap.php'), 'icon' => 'chart'],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%234f46e5'/><text x='50' y='70' font-size='58' font-family='system-ui' font-weight='bold' fill='white' text-anchor='middle'>S</text></svg>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="app">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark">S</div>
            <div class="brand-text">
                <span class="brand-name"><?= e(APP_NAME) ?></span>
                <span class="brand-sub">Perizinan Kaderisasi</span>
            </div>
        </div>

        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <div class="nav-label">Menu</div>
            <?php foreach ($navItems as $item): ?>
                <a class="nav-item<?= $activeNav === $item['key'] ? ' is-active' : '' ?>"
                   href="<?= e($item['href']) ?>">
                    <?= icon($item['icon']) ?>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="nav-label">Pintasan</div>
            <a class="nav-item" href="<?= e(url('pages/rekap.php')) ?>">
                <?= icon('printer') ?>
                <span>Cetak Rekap PDF</span>
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="user-chip">
                <div class="avatar"><?= e($initial) ?></div>
                <div class="user-meta">
                    <span class="user-name"><?= e($username) ?></span>
                    <span class="user-role">Administrator</span>
                </div>
            </div>
            <a class="icon-btn-ghost" href="<?= e(url('pages/logout.php')) ?>" title="Keluar" aria-label="Keluar">
                <?= icon('logout') ?>
            </a>
        </div>
    </aside>

    <div class="backdrop-mobile" id="mobileBackdrop"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu">
                <?= icon('menu') ?>
            </button>

            <div class="topbar-left">
                <?php if (!empty($crumbs)): ?>
                    <nav class="crumbs" aria-label="Breadcrumb">
                        <?php
                        $crumbKeys = array_keys($crumbs);
                        $lastKey = end($crumbKeys);
                        foreach ($crumbs as $label => $href):
                            ?>
                            <?php if ($href !== null && $label !== $lastKey): ?>
                                <a href="<?= e($href) ?>"><?= e($label) ?></a>
                                <span class="sep">/</span>
                            <?php else: ?>
                                <span><?= e($label) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <div class="page-title"><?= e($pageTitle) ?></div>
            </div>

            <div class="topbar-actions">
                <?= $topbarActions ?>
            </div>
        </header>

        <main class="content" id="content">
