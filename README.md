# LokaLada — Pemetaan UMKM Kuliner

Aplikasi PHP, MySQL 8+, Leaflet, dan OpenStreetMap untuk mencari serta mengelola lokasi UMKM kuliner Pangkalpinang. Semua daftar, statistik, dan marker dibaca dari database; tidak ada marker usaha contoh yang ditanam di JavaScript.

## Instalasi lokal dengan Laragon

1. Letakkan folder proyek di `C:\laragon\www\umkm.loc` atau folder lain di bawah `C:\laragon\www`.
2. Buka Laragon dan klik **Start All**. Aplikasi menggunakan PHP 8.1+ dengan ekstensi `pdo_mysql` dan MySQL 8.0.16+ (mendukung SRID kolom).
3. Jika database belum tersedia, impor `pemetaan_umkm.sql` melalui HeidiSQL/phpMyAdmin. Untuk membuat/menyesuaikan kolom verifikasi, akun pengguna, dan 100 data contoh sintetis, jalankan `update_db_umkm.sql` setelahnya. Skrip migrasi aman dijalankan ulang dan mempertahankan tabel inti.
4. Buka `http://localhost/umkm.loc/`. Pretty URL `http://umkm.loc` hanya berfungsi jika Auto Virtual Hosts dan pemetaan hosts Laragon aktif. Untuk folder lain, gunakan `http://localhost/nama-folder/` atau virtual host Laragon-nya.
5. Masuk admin melalui menu **Masuk admin** menggunakan akun awal:
   - Email: `admin@pemetaan.local`
   - Kata sandi: `Pangkalpinang!2026`
   Ganti kata sandi awal sebelum aplikasi digunakan bersama. Buat hash baru dengan perintah `php -r "echo password_hash('KataSandiBaru', PASSWORD_DEFAULT), PHP_EOL;"` dari Laragon Terminal, lalu perbarui kolom `admin_users.password_hash` untuk email tersebut di HeidiSQL/phpMyAdmin. Pengguna umum dapat membuat akun melalui **Daftar akun pengguna**.

Konfigurasi koneksi bawaan memakai MySQL `127.0.0.1:3306`, database `db_umkm`, pengguna `root`, tanpa kata sandi. Sesuaikan variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` jika lingkungan lokal Anda berbeda. Aplikasi menggunakan fitur spasial MySQL 8+.

## Fitur

- Beranda, tentang aplikasi, peta persebaran, direktori pencarian/filter, dan dashboard admin.
- Pencarian satu kata kunci untuk nama usaha, kategori, atau pemilik; tombol kategori menyinkronkan direktori dengan marker terklaster pada peta.
- Pencarian kuliner terdekat memakai GPS browser dan `ST_Distance_Sphere()` pada MySQL.
- Popup peta menampilkan nama, kategori, pemilik, dan koordinat. Koordinat yang dikirim ke Leaflet dibaca dari kolom spasial MySQL.
- Dashboard berisi hitungan aktual, grafik jumlah per kategori, usaha terbaru, dan peta lokasi database.
- CRUD kategori, pemilik, dan UMKM; formulir UMKM menerima titik koordinat lewat klik peta atau input latitude/longitude.
- Login admin dan akun pengguna, session terproteksi, token CSRF, prepared statements, validasi server, dan pesan kesalahan.
- Pendaftaran mandiri UMKM berstatus menunggu, kurasi admin, tombol WhatsApp, kartu statistik, dan ekspor CSV untuk Excel.
- Data contoh pada migrasi bersifat sintetis, memakai nomor kontak contoh, dan berstatus **Menunggu**. Jangan gunakan sebagai bank data resmi sebelum verifikasi lapangan.

## Tabel dan relasi

| Tabel | Kolom penting | Relasi / tujuan |
| --- | --- | --- |
| `kategori` | `id_kategori` PK, `nama_kategori` unik | Referensi kategori kuliner |
| `pemilik` | `id_pemilik` PK, `nama_lengkap`, `kontak` | Data pemilik usaha |
| `umkm_lokasi` | `id_umkm` PK, `id_kategori` FK, `id_pemilik` FK, nama/alamat/deskripsi, `titik_koordinat POINT NOT NULL SRID 4326` | Setiap usaha terhubung ke tepat satu kategori dan pemilik |
| `admin_users` | `id_admin` PK, email unik, hash kata sandi | Tabel pendukung untuk autentikasi admin |
| `users` | `id_user` PK, email unik, hash kata sandi | Tabel pendukung untuk akun pengguna umum |

Foreign key memakai `ON DELETE RESTRICT` agar kategori/pemilik yang masih dipakai tidak menyebabkan data usaha yatim. Indeks biasa mempercepat pencarian relasi/nama, sedangkan spatial index membantu kueri geografis. SQL koordinat memakai `ST_GeomFromText(..., 4326, 'axis-order=long-lat')`, dan pembacaan memakai `ST_Longitude`/`ST_Latitude` agar longitude/latitude konsisten dengan Leaflet. Migrasi menambahkan `rentang_harga`, `jam_buka`, dan `status_verifikasi` ke `umkm_lokasi`.

## Pemeriksaan struktur SQL awal

Gunakan `pemetaan_umkm.sql` untuk instalasi baru: ketiga tabel inti dipertahankan dengan nama yang sama, field diperkuat menggunakan `NOT NULL`, foreign key berindeks, SRID 4326, dan aturan hapus yang aman. Jalankan `update_db_umkm.sql` untuk melengkapi skema lama (termasuk `alamat`, `deskripsi`, dan `updated_at` yang dibutuhkan aplikasi), menyelaraskan ukuran kolom, menambahkan kolom baru, serta memuat 100 data contoh sintetis.

Sebelum migrasi pada database berisi data, buat cadangan. Skrip tidak menghapus tabel/record, dan mencegah duplikasi 100 baris contoh berdasarkan nama usaha. Koordinat lama harus diperiksa urutannya (longitude, latitude) dan rentangnya sebelum dimasukkan ke POINT SRID 4326. Jangan menjalankan `DROP DATABASE` pada database yang berisi data.

## Peta dan privasi

Tile peta disediakan OpenStreetMap dan memerlukan koneksi internet pada browser. Selalu pertahankan atribusi OpenStreetMap. Batasi akses ke dashboard/admin saat dipasang di jaringan publik; gunakan HTTPS, kata sandi unik, serta kredensial database non-root.
