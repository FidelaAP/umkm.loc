<?php
$activePage = 'businesses';
$pageTitle = 'Direktori UMKM kuliner';
$useMap = true;
require __DIR__ . '/includes/header.php';
?>
<section class="compact-hero section-wrap">
    <div><span class="eyebrow">DIREKTORI KULINER LOKAL</span><h1>Kenali usaha di kota.</h1><p>Cari usaha kuliner berdasarkan nama, kategori, atau pemilik.</p></div>
    <span class="directory-stamp">PANGKALPINANG <b>✳</b></span>
</section>
<section class="directory-section section-wrap" data-map-explorer>
    <div class="map-toolbar directory-toolbar">
        <label class="search-field"><span aria-hidden="true">⌕</span><input type="search" data-search placeholder="Contoh: pempek, kedai, nama pemilik..." aria-label="Cari nama usaha, kategori, atau pemilik"></label>
        <label class="select-field"><span class="sr-only">Filter kategori</span><select data-category-filter><option value="">Semua kategori</option></select></label>
        <span class="result-count" data-result-count>Memuat UMKM…</span>
    </div>
    <div class="category-filter-buttons" data-category-buttons aria-label="Filter kategori"></div>
    <button class="button button-outline nearest-button" type="button" data-nearest>⌖ Cari kuliner terdekat</button>
    <div class="directory-content">
        <div><div class="results-heading"><div><span class="eyebrow">USAHA KULINER</span><h2>Temukan favoritmu</h2></div><span class="result-total" data-result-total>0</span></div><div class="business-list directory-list" data-business-list><div class="empty-state">Memuat daftar usaha…</div></div></div>
        <div class="directory-map-wrap"><div class="map-mini-heading"><span class="eyebrow">PETA LOKASI</span><a class="text-link" href="peta.php">Perbesar peta ↗</a></div><div class="map-canvas map-mini" id="business-map" role="application" aria-label="Peta lokasi UMKM kuliner Pangkalpinang" data-map></div><p class="map-attribution-note">Peta © OpenStreetMap contributors</p></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
