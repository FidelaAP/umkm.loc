<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_admin()) {
    header('Location: login.php');
    exit;
}
$activePage = 'admin';
$pageTitle = 'Dashboard admin';
$useMap = true;
$adminPage = true;
require __DIR__ . '/includes/header.php';
?>
<section class="admin-page section-wrap" data-admin>
    <div class="admin-heading">
        <div><span class="eyebrow">RUANG PENGELOLAAN</span><h1>Dashboard admin.</h1><p>Halo, <?= e($_SESSION['admin_name'] ?? 'Admin') ?>. Berikut ringkasan data kuliner Pangkalpinang.</p></div>
        <div class="admin-heading-actions"><a class="button button-outline" href="export_umkm.php">Ekspor Data ke Excel ↓</a><form action="logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><button class="button button-outline" type="submit">Keluar <span>↗</span></button></form></div>
    </div>
    <div class="admin-alert" data-admin-alert role="status" hidden></div>
    <div class="stat-grid">
        <a class="stat-card stat-card-link rounded-2xl border border-beige bg-white p-5 shadow-sm transition hover:-translate-y-0.5" href="#kelola-umkm" data-stat-action="businesses" aria-label="Lihat seluruh UMKM">
            <span class="stat-label">TOTAL UMKM</span><span class="stat-icon sage"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
            <strong data-stat="businesses">—</strong><small>Lokasi kuliner terdaftar</small>
        </a>
        <a class="stat-card stat-card-link rounded-2xl border border-beige bg-white p-5 shadow-sm transition hover:-translate-y-0.5" href="#kelola-umkm" data-stat-action="verified" aria-label="Lihat UMKM terverifikasi">
            <span class="stat-label">TERVERIFIKASI</span><strong data-stat="verified">—</strong><small>Sudah dicek lapangan</small>
        </a>
        <a class="stat-card stat-card-link rounded-2xl border border-beige bg-white p-5 shadow-sm transition hover:-translate-y-0.5" href="#kelola-umkm" data-stat-action="pending" aria-label="Lihat UMKM menunggu verifikasi">
            <span class="stat-label">MENUNGGU VERIFIKASI</span><strong data-stat="pending">—</strong><small>Pengajuan yang perlu ditinjau</small>
        </a>
        <a class="stat-card stat-card-link rounded-2xl border border-beige bg-white p-5 shadow-sm transition hover:-translate-y-0.5" href="#kelola-kategori" data-stat-action="categories" aria-label="Kelola kategori UMKM">
            <span class="stat-label">KATEGORI</span><span class="stat-icon terracotta"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span>
            <strong data-stat="categories">—</strong><small>Kategori usaha</small>
        </a>
        <a class="stat-card stat-card-link rounded-2xl border border-beige bg-white p-5 shadow-sm transition hover:-translate-y-0.5" href="#kelola-pemilik" data-stat-action="owners" aria-label="Kelola pemilik UMKM">
            <span class="stat-label">PEMILIK</span><span class="stat-icon blue"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0m1-8a3.5 3.5 0 0 0 0-7m1 8a6.5 6.5 0 0 1 4 6"/></svg></span>
            <strong data-stat="owners">—</strong><small>Pelaku usaha terdaftar</small>
        </a>
    </div>
    <div class="admin-overview-grid">
        <section class="admin-panel chart-panel"><div class="panel-heading"><div><span class="eyebrow">PERSEBARAN USAHA</span><h2>UMKM per kategori</h2></div><span class="panel-icon">▤</span></div><div class="category-chart" data-category-chart><div class="empty-state">Memuat statistik…</div></div></section>
        <section class="admin-panel"><div class="panel-heading"><div><span class="eyebrow">PETA KOTA</span><h2>Lokasi terdaftar</h2></div><a class="text-link" href="peta.php">Peta penuh ↗</a></div><div id="admin-map" class="map-canvas admin-map" aria-label="Peta lokasi UMKM" data-admin-map></div></section>
    </div>
    <section class="admin-panel latest-panel"><div class="panel-heading"><div><span class="eyebrow">DATA TERBARU</span><h2>UMKM yang baru ditambahkan</h2></div><a class="text-link" href="#kelola-umkm">Kelola semua →</a></div><div class="table-wrap"><table><thead><tr><th>Nama usaha</th><th>Kategori</th><th>Pemilik</th><th>Koordinat</th><th>Status</th><th>Aksi</th></tr></thead><tbody data-recent-rows><tr><td colspan="6" class="empty-cell">Memuat data…</td></tr></tbody></table></div></section>
    <section class="admin-panel management-panel" id="kelola-umkm">
        <div class="panel-heading"><div><span class="eyebrow">KATALOG LOKASI</span><h2>Kelola UMKM kuliner</h2></div></div>
        <div class="management-grid">
            <form class="admin-form" data-admin-form="business">
                <input type="hidden" name="id">
                <h3 data-business-form-title>Tambah usaha baru</h3>
                <label>Nama usaha<input name="nama_usaha" maxlength="120" required placeholder="Contoh: Kedai Rasa Pagi"></label>
                <div class="form-row"><label>Kategori<select name="id_kategori" required><option value="">Pilih kategori</option></select></label><label>Pemilik<select name="id_pemilik" required><option value="">Pilih pemilik</option></select></label></div>
                <label>Alamat<input name="alamat" maxlength="255" placeholder="Jalan / kawasan usaha"></label>
                <label>Deskripsi<textarea name="deskripsi" maxlength="1000" rows="2" placeholder="Cerita singkat tentang usaha"></textarea></label>
                <div class="form-row"><label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90" required placeholder="-2.1316"></label><label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180" required placeholder="106.1169"></label></div>
                <div class="form-row"><label>Rentang harga<input name="rentang_harga" maxlength="50" placeholder="Rp5.000 - Rp15.000"></label><label>Jam buka<input name="jam_buka" maxlength="50" placeholder="08.00 - 21.00 WIB"></label></div>
                <p class="form-hint">Klik langsung pada peta untuk menentukan titik koordinat.</p>
                <div id="business-picker-map" class="map-canvas picker-map" aria-label="Pilih titik koordinat usaha pada peta" data-picker-map></div>
                <div class="form-actions"><button class="button button-primary" type="submit">Simpan usaha <span>→</span></button><button class="button button-quiet" type="reset" data-cancel-business hidden>Batal edit</button></div>
            </form>
            <div class="management-table"><div class="table-tools"><label class="search-field"><span>⌕</span><input type="search" data-admin-search placeholder="Cari nama, kategori, pemilik..."></label><select data-admin-filter aria-label="Filter kategori"><option value="">Semua kategori</option></select><select data-admin-status-filter aria-label="Filter status verifikasi"><option value="">Semua status</option><option value="Terverifikasi">Terverifikasi</option><option value="Menunggu">Menunggu verifikasi</option></select></div><div class="table-wrap"><table><thead><tr><th>Usaha</th><th>Kategori &amp; pemilik</th><th>Koordinat</th><th>Status</th><th>Aksi</th></tr></thead><tbody data-business-rows><tr><td colspan="5" class="empty-cell">Memuat data…</td></tr></tbody></table></div></div>
        </div>
    </section>
    <section class="management-entities">
        <section class="admin-panel" id="kelola-kategori"><div class="panel-heading"><div><span class="eyebrow">KAMUS DATA</span><h2>Kategori</h2></div></div><form class="inline-admin-form" data-admin-form="category"><input type="hidden" name="id"><label class="sr-only" for="category-name">Nama kategori</label><input id="category-name" name="nama_kategori" maxlength="60" required placeholder="Nama kategori"><button class="button button-primary" type="submit">Tambah kategori</button><button class="button button-quiet" type="reset" data-cancel-category hidden>Batal</button></form><div class="simple-list" data-category-rows></div></section>
        <section class="admin-panel" id="kelola-pemilik"><div class="panel-heading"><div><span class="eyebrow">PELAKU USAHA</span><h2>Pemilik</h2></div></div><form class="inline-admin-form owner-form" data-admin-form="owner"><input type="hidden" name="id"><label class="sr-only" for="owner-name">Nama pemilik</label><input id="owner-name" name="nama_lengkap" maxlength="100" required placeholder="Nama lengkap"><label class="sr-only" for="owner-contact">Kontak pemilik</label><input id="owner-contact" name="kontak" maxlength="30" placeholder="No. telepon"><button class="button button-primary" type="submit">Tambah pemilik</button><button class="button button-quiet" type="reset" data-cancel-owner hidden>Batal</button></form><div class="simple-list" data-owner-rows></div></section>
    </section>
    <dialog class="details-dialog" data-details-dialog><button type="button" class="dialog-close" aria-label="Tutup">×</button><div data-details-content></div></dialog>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
