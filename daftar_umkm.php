<?php
require_once __DIR__ . '/includes/bootstrap.php';

$categories = db()->query(
    'SELECT MIN(id_kategori) AS id_kategori, nama_kategori
     FROM kategori GROUP BY nama_kategori ORDER BY nama_kategori'
)->fetchAll();
$activePage = 'register-business';
$pageTitle = 'Daftarkan UMKM';
$useMap = true;
$registrationPage = true;
require __DIR__ . '/includes/header.php';
?>
<section class="registration-section section-wrap">
    <div class="registration-heading">
        <span class="eyebrow">RUANG UNTUK PELAKU USAHA</span>
        <h1>Daftarkan usaha kulinermu.</h1>
        <p>Pengajuan akan ditinjau admin sebelum ditampilkan sebagai data terverifikasi.</p>
    </div>
    <div class="registration-card">
        <div class="form-alert registration-notice" data-registration-notice role="status" hidden></div>
        <form class="registration-form" data-registration-form>
            <label>Nama usaha<input name="nama_usaha" maxlength="120" required placeholder="Contoh: Kedai Rasa Pagi"></label>
            <label>Kategori<select name="id_kategori" required><option value="">Pilih kategori</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_kategori'] ?>"><?= e($category['nama_kategori']) ?></option><?php endforeach; ?></select></label>
            <div class="form-row"><label>Nama pemilik<input name="nama_lengkap" maxlength="100" required></label><label>Nomor WhatsApp<input name="kontak" maxlength="30" inputmode="tel" required placeholder="08xxxxxxxxxx"></label></div>
            <div class="form-row"><label>Rentang harga<input name="rentang_harga" maxlength="50" required placeholder="Rp5.000 - Rp15.000"></label><label>Jam buka<input name="jam_buka" maxlength="50" required placeholder="08.00 - 21.00 WIB"></label></div>
            <div class="form-row"><label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90" required placeholder="-2.1316"></label><label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180" required placeholder="106.1169"></label></div>
            <button class="button button-outline" type="button" data-get-location>⌖ Ambil Titik Koordinat Saya</button>
            <p class="form-hint">Atau klik titik lokasi usaha pada peta mini. Pastikan pin menunjukkan tempat yang benar.</p>
            <div class="map-canvas registration-map" data-registration-map aria-label="Pilih lokasi usaha di peta"></div>
            <button class="button button-primary" type="submit">Kirim pengajuan <span>→</span></button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
