CREATE DATABASE IF NOT EXISTS db_umkm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE db_umkm;

CREATE TABLE IF NOT EXISTS kategori (
  id_kategori INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(60) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pemilik (
  id_pemilik INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  kontak VARCHAR(30) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pemilik),
  KEY idx_pemilik_nama (nama_lengkap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS umkm_lokasi (
  id_umkm INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_kategori INT UNSIGNED NOT NULL,
  id_pemilik INT UNSIGNED NOT NULL,
  nama_usaha VARCHAR(120) NOT NULL,
  alamat VARCHAR(255) DEFAULT NULL,
  deskripsi VARCHAR(1000) DEFAULT NULL,
  rentang_harga VARCHAR(50) DEFAULT NULL,
  jam_buka VARCHAR(50) DEFAULT NULL,
  status_verifikasi ENUM('Terverifikasi', 'Menunggu') NOT NULL DEFAULT 'Terverifikasi',
  titik_koordinat POINT NOT NULL SRID 4326,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_umkm),
  KEY idx_umkm_kategori (id_kategori),
  KEY idx_umkm_pemilik (id_pemilik),
  KEY idx_umkm_nama (nama_usaha),
  SPATIAL INDEX idx_umkm_titik (titik_koordinat),
  CONSTRAINT fk_umkm_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_umkm_pemilik FOREIGN KEY (id_pemilik)
    REFERENCES pemilik (id_pemilik) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT IGNORE INTO kategori (nama_kategori) VALUES
  ('Makanan berat'),
  ('Makanan ringan'),
  ('Minuman'),
  ('Kue dan roti'),
  ('Jajanan tradisional'),
  ('Lainnya');

INSERT IGNORE INTO admin_users (nama, email, password_hash) VALUES
  ('Administrator', 'admin@pemetaan.local', '$2y$10$i.Ml3KZ7e8QzZxbn8Oeoyel0ROvlpDdPijUYUGvDdITVbVBqb0l9i');

