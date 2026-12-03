<?php
$activePage = 'map';
$pageTitle = 'Peta persebaran kuliner';
$useMap = true;
require __DIR__ . '/includes/header.php';
?>
<section class="compact-hero section-wrap">
    <div><span class="eyebrow">PETA INTERAKTIF</span><h1>Rasa di sekitar kita.</h1><p>Temukan usaha kuliner Pangkalpinang dan jelajahi lokasinya.</p></div>
    <a class="button button-primary" href="umkm.php">Buka direktori <span>↗</span></a>
</section>
<section class="map-explorer section-wrap" data-map-explorer>
    <div class="map-toolbar">
        <label class="search-field"><span aria-hidden="true">⌕</span><input type="search" data-search placeholder="Cari nama, kategori, atau pemilik..." aria-label="Cari UMKM"></label>
        <label class="select-field"><span class="sr-only">Filter kategori</span><select data-category-filter><option value="">Semua kategori</option></select></label>
        <span class="result-count" data-result-count>Memuat lokasi…</span>
    </div>
    <div class="category-filter-buttons" data-category-buttons aria-label="Filter kategori"></div>
    <button class="button button-outline nearest-button" type="button" data-nearest>⌖ Cari kuliner terdekat</button>
    <div class="map-layout">
        <div class="map-canvas" id="business-map" role="application" aria-label="Peta lokasi UMKM kuliner Pangkalpinang" data-map></div>
        <aside class="map-results"><div class="results-heading"><div><span class="eyebrow">LOKASI TERDAFTAR</span><h2>Jelajahi usaha</h2></div><span class="result-total" data-result-total>0</span></div><div class="business-list" data-business-list><div class="empty-state">Memuat daftar usaha…</div></div></aside>
    </div>
    <p class="map-attribution-note">Peta © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap contributors</a>. Penanda menampilkan data yang tersimpan di database.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
