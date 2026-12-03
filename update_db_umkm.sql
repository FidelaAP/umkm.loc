USE db_umkm;

DROP PROCEDURE IF EXISTS add_umkm_fields_if_missing;
DELIMITER //
CREATE PROCEDURE add_umkm_fields_if_missing()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umkm_lokasi' AND COLUMN_NAME = 'alamat'
  ) THEN
    ALTER TABLE umkm_lokasi ADD COLUMN alamat VARCHAR(255) DEFAULT NULL AFTER nama_usaha;
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umkm_lokasi' AND COLUMN_NAME = 'deskripsi'
  ) THEN
    ALTER TABLE umkm_lokasi ADD COLUMN deskripsi VARCHAR(1000) DEFAULT NULL AFTER alamat;
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umkm_lokasi' AND COLUMN_NAME = 'updated_at'
  ) THEN
    ALTER TABLE umkm_lokasi
      ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      ON UPDATE CURRENT_TIMESTAMP AFTER created_at;
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umkm_lokasi' AND COLUMN_NAME = 'rentang_harga'
  ) THEN
    ALTER TABLE umkm_lokasi ADD COLUMN rentang_harga VARCHAR(50) DEFAULT NULL AFTER deskripsi;
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umkm_lokasi' AND COLUMN_NAME = 'jam_buka'
  ) THEN
    ALTER TABLE umkm_lokasi ADD COLUMN jam_buka VARCHAR(50) DEFAULT NULL AFTER rentang_harga;
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umkm_lokasi' AND COLUMN_NAME = 'status_verifikasi'
  ) THEN
    ALTER TABLE umkm_lokasi
      ADD COLUMN status_verifikasi ENUM('Terverifikasi', 'Menunggu')
      NOT NULL DEFAULT 'Terverifikasi' AFTER jam_buka;
  END IF;
END//
DELIMITER ;
CALL add_umkm_fields_if_missing();
DROP PROCEDURE add_umkm_fields_if_missing;

ALTER TABLE kategori MODIFY COLUMN nama_kategori VARCHAR(60) NULL;
ALTER TABLE pemilik MODIFY COLUMN kontak VARCHAR(30) DEFAULT NULL;
ALTER TABLE umkm_lokasi MODIFY COLUMN nama_usaha VARCHAR(120) NULL;

CREATE TABLE IF NOT EXISTS admin_users (
  id_admin INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id_user INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_users (nama, email, password_hash) VALUES
  ('Administrator', 'admin@pemetaan.local', '$2y$10$i.Ml3KZ7e8QzZxbn8Oeoyel0ROvlpDdPijUYUGvDdITVbVBqb0l9i');

UPDATE umkm_lokasi
SET status_verifikasi = 'Menunggu'
WHERE deskripsi LIKE 'DATA DUMMY:%';

INSERT INTO kategori (nama_kategori)
SELECT required.nama_kategori
FROM (
  SELECT 'Makanan berat' AS nama_kategori UNION ALL
  SELECT 'Makanan ringan' UNION ALL
  SELECT 'Minuman' UNION ALL
  SELECT 'Kue dan roti' UNION ALL
  SELECT 'Jajanan tradisional' UNION ALL
  SELECT 'Lainnya'
) AS required
WHERE NOT EXISTS (
  SELECT 1 FROM kategori existing WHERE existing.nama_kategori = required.nama_kategori
);

INSERT INTO pemilik (nama_lengkap, kontak)
SELECT sample.nama_lengkap, sample.kontak
FROM (
  SELECT 'Pemilik Contoh Loka 01' AS nama_lengkap, '081260000001' AS kontak UNION ALL
  SELECT 'Pemilik Contoh Loka 02', '081260000002' UNION ALL
  SELECT 'Pemilik Contoh Loka 03', '081260000003' UNION ALL
  SELECT 'Pemilik Contoh Loka 04', '081260000004' UNION ALL
  SELECT 'Pemilik Contoh Loka 05', '081260000005' UNION ALL
  SELECT 'Pemilik Contoh Loka 06', '081260000006' UNION ALL
  SELECT 'Pemilik Contoh Loka 07', '081260000007' UNION ALL
  SELECT 'Pemilik Contoh Loka 08', '081260000008' UNION ALL
  SELECT 'Pemilik Contoh Loka 09', '081260000009' UNION ALL
  SELECT 'Pemilik Contoh Loka 10', '081260000010' UNION ALL
  SELECT 'Pemilik Contoh Loka 11', '081260000011' UNION ALL
  SELECT 'Pemilik Contoh Loka 12', '081260000012' UNION ALL
  SELECT 'Pemilik Contoh Loka 13', '081260000013' UNION ALL
  SELECT 'Pemilik Contoh Loka 14', '081260000014' UNION ALL
  SELECT 'Pemilik Contoh Loka 15', '081260000015' UNION ALL
  SELECT 'Pemilik Contoh Loka 16', '081260000016' UNION ALL
  SELECT 'Pemilik Contoh Loka 17', '081260000017' UNION ALL
  SELECT 'Pemilik Contoh Loka 18', '081260000018' UNION ALL
  SELECT 'Pemilik Contoh Loka 19', '081260000019' UNION ALL
  SELECT 'Pemilik Contoh Loka 20', '081260000020'
) AS sample
WHERE NOT EXISTS (
  SELECT 1 FROM pemilik p WHERE p.nama_lengkap = sample.nama_lengkap
);

-- Seratus baris sintetis tersebar pada 10 kawasan; status Menunggu mencegah
-- contoh yang belum dicek lapangan tampil sebagai data resmi terverifikasi.
INSERT INTO umkm_lokasi (
  id_kategori, id_pemilik, nama_usaha, alamat, deskripsi,
  rentang_harga, jam_buka, status_verifikasi, titik_koordinat
)
WITH RECURSIVE seq (n) AS (
  SELECT 1
  UNION ALL
  SELECT n + 1 FROM seq WHERE n < 100
)
SELECT
  k.id_kategori,
  p.id_pemilik,
  CONCAT(
    CASE MOD(seq.n - 1, 10)
      WHEN 0 THEN 'Warung Lempah Kuning'
      WHEN 1 THEN 'Kedai Pempek Pangkal'
      WHEN 2 THEN 'Kopi Serumpun'
      WHEN 3 THEN 'Dapur Rusip'
      WHEN 4 THEN 'Martabak Bangka'
      WHEN 5 THEN 'Roti Panggang Timah'
      WHEN 6 THEN 'Es Kopi Satu Hati'
      WHEN 7 THEN 'Pondok Mie Bangka'
      WHEN 8 THEN 'Jajanan Bunda'
      ELSE 'Sate dan Otak-Otak'
    END,
    ' - ',
    CASE FLOOR((seq.n - 1) / 10)
      WHEN 0 THEN 'Taman Sari'
      WHEN 1 THEN 'Rangkui'
      WHEN 2 THEN 'Bukit Intan'
      WHEN 3 THEN 'Gabek'
      WHEN 4 THEN 'Gerunggang'
      WHEN 5 THEN 'Girimaya'
      WHEN 6 THEN 'Pangkalbalam'
      WHEN 7 THEN 'Selindung'
      WHEN 8 THEN 'Air Itam'
      ELSE 'Balunijuk'
    END,
    ' ',
    LPAD(seq.n, 3, '0')
  ),
  CONCAT(
    'Kawasan ',
    CASE FLOOR((seq.n - 1) / 10)
      WHEN 0 THEN 'Taman Sari'
      WHEN 1 THEN 'Rangkui'
      WHEN 2 THEN 'Bukit Intan'
      WHEN 3 THEN 'Gabek'
      WHEN 4 THEN 'Gerunggang'
      WHEN 5 THEN 'Girimaya'
      WHEN 6 THEN 'Pangkalbalam'
      WHEN 7 THEN 'Selindung'
      WHEN 8 THEN 'Air Itam'
      ELSE 'Balunijuk'
    END,
    ', Pangkalpinang'
  ),
  'DATA CONTOH SINTETIS - nama, kontak, dan titik lokasi wajib diverifikasi sebelum dipakai sebagai data resmi.',
  CASE MOD(seq.n, 4)
    WHEN 0 THEN 'Rp5.000 - Rp15.000'
    WHEN 1 THEN 'Rp10.000 - Rp25.000'
    WHEN 2 THEN 'Rp15.000 - Rp35.000'
    ELSE 'Rp8.000 - Rp20.000'
  END,
  CASE MOD(seq.n, 3)
    WHEN 0 THEN '08.00 - 21.00 WIB'
    WHEN 1 THEN '10.00 - 22.00 WIB'
    ELSE '06.00 - 18.00 WIB'
  END,
  'Menunggu',
  ST_GeomFromText(
    CONCAT(
      'POINT(',
      CAST(106.08000000 + MOD(seq.n - 1, 10) * 0.006 AS DECIMAL(11, 8)),
      ' ',
      CAST(-2.10000000 - FLOOR((seq.n - 1) / 10) * 0.005 - MOD(seq.n - 1, 10) * 0.001 AS DECIMAL(11, 8)),
      ')'
    ),
    4326,
    'axis-order=long-lat'
  )
FROM seq
JOIN (
  SELECT MIN(id_kategori) AS id_kategori, nama_kategori
  FROM kategori
  GROUP BY nama_kategori
) k ON k.nama_kategori = CASE MOD(seq.n - 1, 6)
  WHEN 0 THEN 'Makanan berat'
  WHEN 1 THEN 'Jajanan tradisional'
  WHEN 2 THEN 'Minuman'
  WHEN 3 THEN 'Kue dan roti'
  WHEN 4 THEN 'Makanan ringan'
  ELSE 'Lainnya'
END
JOIN (
  SELECT MIN(id_pemilik) AS id_pemilik, nama_lengkap
  FROM pemilik
  GROUP BY nama_lengkap
) p ON p.nama_lengkap = CONCAT(
  'Pemilik Contoh Loka ',
  LPAD(MOD(seq.n - 1, 20) + 1, 2, '0')
)
WHERE NOT EXISTS (
  SELECT 1
  FROM umkm_lokasi existing
  WHERE existing.nama_usaha = CONCAT(
    CASE MOD(seq.n - 1, 10)
      WHEN 0 THEN 'Warung Lempah Kuning'
      WHEN 1 THEN 'Kedai Pempek Pangkal'
      WHEN 2 THEN 'Kopi Serumpun'
      WHEN 3 THEN 'Dapur Rusip'
      WHEN 4 THEN 'Martabak Bangka'
      WHEN 5 THEN 'Roti Panggang Timah'
      WHEN 6 THEN 'Es Kopi Satu Hati'
      WHEN 7 THEN 'Pondok Mie Bangka'
      WHEN 8 THEN 'Jajanan Bunda'
      ELSE 'Sate dan Otak-Otak'
    END,
    ' - ',
    CASE FLOOR((seq.n - 1) / 10)
      WHEN 0 THEN 'Taman Sari'
      WHEN 1 THEN 'Rangkui'
      WHEN 2 THEN 'Bukit Intan'
      WHEN 3 THEN 'Gabek'
      WHEN 4 THEN 'Gerunggang'
      WHEN 5 THEN 'Girimaya'
      WHEN 6 THEN 'Pangkalbalam'
      WHEN 7 THEN 'Selindung'
      WHEN 8 THEN 'Air Itam'
      ELSE 'Balunijuk'
    END,
    ' ',
    LPAD(seq.n, 3, '0')
  )
);
