<?php
require_once __DIR__ . '/bootstrap.php';
$activePage = $activePage ?? '';
$pageTitle = $pageTitle ?? 'Pemetaan UMKM Kuliner';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#496b57">
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
    <title><?= e($pageTitle) ?> · LokaLada Pangkalpinang</title>
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            theme: { extend: {
                colors: {
                    sage: '#8FAF98',
                    forest: '#496B57',
                    cream: '#FAF8F3',
                    beige: '#EEE9DF',
                    terracotta: '#D98B70',
                    dusty: '#8EA9C1',
                    mutedred: '#CF7777'
                },
                fontFamily: { sans: ['Inter', 'sans-serif'], display: ['Poppins', 'sans-serif'] }
            } }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <?php if (!empty($useMap)): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
        <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
    <?php endif; ?>
</head>
<body>
<div class="app-shell min-h-screen bg-cream lg:flex">
    <aside class="app-sidebar" id="app-sidebar" data-sidebar aria-label="Navigasi aplikasi">
        <a class="brand sidebar-brand" href="index.php" aria-label="LokaLada - Beranda">
            <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M16 28s10-9.2 10-17a10 10 0 1 0-20 0c0 7.8 10 17 10 17Z"/><circle cx="16" cy="11" r="3.2"/></svg></span>
            <span>Loka<span class="brand-light">Lada</span></span>
        </a>
        <p class="sidebar-caption">RUANG JELAJAH</p>
        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <a class="sidebar-link <?= $activePage === 'home' ? 'active' : '' ?>" href="index.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10Z"/></svg><span>Beranda</span>
            </a>
            <a class="sidebar-link <?= $activePage === 'map' ? 'active' : '' ?>" href="peta.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><span>Jelajahi peta</span>
            </a>
            <a class="sidebar-link <?= $activePage === 'businesses' ? 'active' : '' ?>" href="umkm.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16l-1 12H5L4 8Z"/><path d="M8 9V6a4 4 0 0 1 8 0v3M9 13h6"/></svg><span>Daftar UMKM</span>
            </a>
            <a class="sidebar-link <?= $activePage === 'about' ? 'active' : '' ?>" href="tentang.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg><span>Tentang aplikasi</span>
            </a>
            <a class="sidebar-link <?= $activePage === 'register-business' ? 'active' : '' ?>" href="daftar_umkm.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m-7-7h14"/><circle cx="12" cy="12" r="9"/></svg><span>Daftarkan UMKM</span>
            </a>
        </nav>
        <p class="sidebar-caption sidebar-admin-caption">PENGELOLAAN</p>
        <?php if (is_admin()): ?>
            <a class="sidebar-link <?= $activePage === 'admin' ? 'active' : '' ?>" href="admin.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></svg><span>Dashboard admin</span>
            </a>
        <?php else: ?>
            <a class="sidebar-link <?= $activePage === 'login' ? 'active' : '' ?>" href="login.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg><span>Masuk admin</span>
            </a>
        <?php endif; ?>
        <?php if (is_user()): ?>
            <form class="sidebar-logout-form" action="user_logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <button class="sidebar-link sidebar-logout" type="submit">Keluar dari akun · <?= e($_SESSION['user_name'] ?? 'Pengguna') ?></button>
            </form>
        <?php else: ?>
            <a class="sidebar-link <?= $activePage === 'user-login' ? 'active' : '' ?>" href="user_login.php">Masuk pengguna</a>
        <?php endif; ?>
        <?php if (!is_user()): ?>
            <a class="sidebar-link <?= $activePage === 'user-register' ? 'active' : '' ?>" href="user_register.php">Daftar akun pengguna</a>
        <?php endif; ?>
        <div class="sidebar-note">
            <span class="sidebar-note-icon">✳</span>
            <strong>Kuliner lokal, dekat.</strong>
            <p>Temukan cerita kuliner di sekitar Pangkalpinang.</p>
            <a href="peta.php">Buka peta <span>↗</span></a>
        </div>
        <div class="sidebar-foot"><span class="online-dot"></span> PANGKALPINANG <span class="sidebar-foot-separator">·</span> BANGKA</div>
    </aside>
    <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup menu"></button>
    <div class="app-content min-w-0 flex-1 lg:ml-[260px]">
        <header class="mobile-topbar">
            <button class="nav-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="app-sidebar" data-sidebar-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <a class="brand mobile-brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M16 28s10-9.2 10-17a10 10 0 1 0-20 0c0 7.8 10 17 10 17Z"/><circle cx="16" cy="11" r="3.2"/></svg></span><span>Loka<span class="brand-light">Lada</span></span></a>
            <span class="mobile-location">PANGKALPINANG</span>
        </header>
        <main class="app-main">
