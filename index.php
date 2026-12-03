<?php
$activePage = 'home';
$pageTitle = 'Temukan rasa lokal Pangkalpinang';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> CERITA RASA DARI PANGKALPINANG</span>
        <h1>Temukan rasa.<br><span>Temukan ceritanya.</span></h1>
        <p>Jelajahi usaha kuliner lokal Pangkalpinang lewat peta yang menghubungkan setiap rasa dengan orang-orang di baliknya.</p>
        <div class="hero-actions">
            <a class="button button-primary" href="peta.php">Jelajahi peta <span aria-hidden="true">↗</span></a>
            <a class="button button-quiet" href="umkm.php">Lihat semua UMKM <span aria-hidden="true">→</span></a>
        </div>
        <div class="hero-proof"><span class="proof-icon">✳</span><span>Ruang digital untuk usaha kuliner lokal</span></div>
    </div>
    <div class="hero-art" role="img" aria-label="Ilustrasi peta Pangkalpinang dengan penanda usaha kuliner">
        <img src="assets/images/map-illustration.svg" alt="">
        <div class="floating-note"><span class="note-pin">●</span><span><strong>Rasa lokal, dekat</strong><small>Jelajahi sekitar Pangkalpinang</small></span></div>
        <div class="art-caption">BANGKA BELITUNG <span>·</span> INDONESIA</div>
    </div>
</section>
<section class="home-features section-wrap">
    <div class="section-heading">
        <span class="eyebrow">JELAJAHI DENGAN MUDAH</span>
        <h2>Satu peta, banyak cerita.</h2>
        <p>Kenali ragam kuliner dan dukung usaha lokal yang tumbuh di sekitar kita.</p>
    </div>
    <div class="feature-grid">
        <a class="feature-card" href="peta.php"><span class="feature-icon sage">⌖</span><span class="feature-index">01 / PETA</span><h3>Jelajahi sekitar</h3><p>Temukan lokasi kuliner dan lihat persebarannya di peta interaktif.</p><span class="feature-link">Buka peta <b>↗</b></span></a>
        <a class="feature-card" href="umkm.php"><span class="feature-icon terracotta">⌕</span><span class="feature-index">02 / DIREKTORI</span><h3>Kenali usaha lokal</h3><p>Cari berdasarkan nama, kategori, atau pemilik usaha kuliner.</p><span class="feature-link">Lihat direktori <b>↗</b></span></a>
        <a class="feature-card" href="tentang.php"><span class="feature-icon blue">✳</span><span class="feature-index">03 / CERITA</span><h3>Kenali misinya</h3><p>Ruang digital yang mendekatkan warga dengan pelaku usaha lokal.</p><span class="feature-link">Tentang aplikasi <b>↗</b></span></a>
    </div>
</section>
<section class="home-cta">
    <div><span class="eyebrow">KULINER LOKAL, CERITA BESAR</span><h2>Setiap usaha punya tempatnya.</h2><p>Jelajahi dan dukung tumbuhnya kuliner Pangkalpinang.</p></div>
    <a class="button button-light" href="daftar_umkm.php">Daftarkan usaha Anda <span aria-hidden="true">↗</span></a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
