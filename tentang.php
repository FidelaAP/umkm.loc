<?php
$activePage = 'about';
$pageTitle = 'Tentang aplikasi';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero section-wrap">
    <span class="eyebrow">TENTANG APLIKASI</span>
    <h1>Menghubungkan rasa<br><span>dengan tempatnya.</span></h1>
    <p>LokaLada adalah sistem pemetaan geospasial untuk mengenal, mencari, dan mendukung UMKM kuliner Pangkalpinang.</p>
</section>
<section class="about-grid section-wrap">
    <div class="about-art"><img src="assets/images/map-illustration.svg" alt="Ilustrasi peta persebaran usaha kuliner"></div>
    <div class="about-copy"><span class="eyebrow">CERITA DI BALIK PETA</span><h2>Lebih dari sekadar titik lokasi.</h2><p>Setiap marker mewakili usaha dan pemilik yang menjadi bagian dari kehidupan kota. Aplikasi ini menyimpan data usaha, kategori, pemilik, dan koordinat secara terhubung agar mudah dicari dan dikelola.</p><p>Peta menggunakan OpenStreetMap dan Leaflet. Lokasi hanya ditampilkan setelah tercatat di database; informasi koordinat disimpan dalam format geografis MySQL <code>POINT SRID 4326</code>.</p><a class="text-link" href="peta.php">Jelajahi petanya <span>→</span></a></div>
</section>
<section class="values-section">
    <div class="section-wrap"><div class="section-heading"><span class="eyebrow">DIBANGUN UNTUK KOMUNITAS</span><h2>Data yang dekat dan berguna.</h2></div>
    <div class="values-grid"><article><span>01</span><h3>Mudah ditemukan</h3><p>Pencarian dan filter membantu warga menemukan pilihan kuliner lokal.</p></article><article><span>02</span><h3>Terhubung dengan peta</h3><p>Lokasi disajikan dari koordinat aktual yang tersimpan di MySQL.</p></article><article><span>03</span><h3>Dikelola dengan rapi</h3><p>Admin dapat memperbarui data dan menjaga katalog tetap relevan.</p></article></div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
