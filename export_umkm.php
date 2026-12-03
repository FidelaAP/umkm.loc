<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!is_admin()) {
    header('Location: login.php');
    exit;
}

$rows = db()->query(
    'SELECT u.nama_usaha, k.nama_kategori, p.nama_lengkap, p.kontak,
            u.rentang_harga, u.jam_buka,
            ST_Latitude(u.titik_koordinat) AS latitude,
            ST_Longitude(u.titik_koordinat) AS longitude,
            u.status_verifikasi
     FROM umkm_lokasi u
     INNER JOIN kategori k ON k.id_kategori = u.id_kategori
     INNER JOIN pemilik p ON p.id_pemilik = u.id_pemilik
     ORDER BY k.nama_kategori, u.nama_usaha'
)->fetchAll();

function csv_cell(mixed $value): string
{
    $value = (string) ($value ?? '');
    return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="bank-data-umkm-pangkalpinang.csv"');
header('Cache-Control: no-store');
$output = fopen('php://output', 'wb');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, [
    'No', 'Nama Usaha', 'Kategori', 'Nama Pemilik', 'Kontak WA',
    'Rentang Harga', 'Jam Buka', 'Latitude', 'Longitude', 'Status Verifikasi',
], ';');
foreach ($rows as $index => $row) {
    fputcsv($output, [
        $index + 1,
        csv_cell($row['nama_usaha']),
        csv_cell($row['nama_kategori']),
        csv_cell($row['nama_lengkap']),
        csv_cell($row['kontak']),
        csv_cell($row['rentang_harga']),
        csv_cell($row['jam_buka']),
        $row['latitude'],
        $row['longitude'],
        csv_cell($row['status_verifikasi']),
    ], ';');
}
fclose($output);
