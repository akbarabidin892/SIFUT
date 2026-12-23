-- =====================================================================
-- SIFUT: Sistem Informasi Booking Lapangan Futsal
-- Skema database mengikuti rancangan pada dokumen README (bab 4)
-- Database: sifut_db (MySQL / MariaDB, charset utf8mb4)
--
-- Cara pakai di Laragon:
--   mysql -u root < database/sifut_db.sql
--   atau lewat HeidiSQL: buka file ini lalu jalankan.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS sifut_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sifut_db;

-- ---------------------------------------------------------------------
-- users  (superclass Akun + Penyewa + Admin; dibedakan kolom `role`)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100)    NOT NULL,
  email         VARCHAR(150)    NOT NULL,
  no_hp         VARCHAR(15)     NULL,           -- format 62812..., tanpa + dan tanpa 0 di depan
  password      VARCHAR(255)    NOT NULL,       -- di-hash password_hash()
  role          ENUM('penyewa','admin') NOT NULL DEFAULT 'penyewa',
  created_at    TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_no_hp (no_hp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- lapangans  (relasi Admin 1:* Lapangan)
-- ---------------------------------------------------------------------
CREATE TABLE lapangans (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id     BIGINT UNSIGNED NOT NULL,
  nama         VARCHAR(100)    NOT NULL,
  slug         VARCHAR(120)    NOT NULL,
  harga_sewa   INT UNSIGNED    NOT NULL,       -- rupiah per jam, bukan decimal
  fasilitas    TEXT            NULL,           -- satu fasilitas per baris
  lokasi       VARCHAR(200)    NOT NULL,
  foto         VARCHAR(255)    NULL,           -- path dari root aplikasi
  jam_buka     TIME            NOT NULL DEFAULT '08:00:00',
  jam_tutup    TIME            NOT NULL DEFAULT '23:00:00',
  deleted_at   TIMESTAMP       NULL DEFAULT NULL,  -- soft delete
  created_at   TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lapangan_slug (slug),
  KEY idx_lapangan_admin (admin_id),
  CONSTRAINT fk_lapangan_admin FOREIGN KEY (admin_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- jadwals  (slot per 1 jam; paling banyak satu booking aktif per slot)
-- ---------------------------------------------------------------------
CREATE TABLE jadwals (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lapangan_id  BIGINT UNSIGNED NOT NULL,
  tanggal      DATE            NOT NULL,
  jam_mulai    TIME            NOT NULL,
  jam_selesai  TIME            NOT NULL,
  status       ENUM('tersedia','terpesan','ditutup') NOT NULL DEFAULT 'tersedia',
  created_at   TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jadwal_slot (lapangan_id, tanggal, jam_mulai),
  KEY idx_jadwal_tanggal_status (tanggal, status),
  CONSTRAINT fk_jadwal_lapangan FOREIGN KEY (lapangan_id) REFERENCES lapangans (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- bookings  (kode tampil BK0001 dibuat dari id di aplikasi)
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          BIGINT UNSIGNED NOT NULL,
  jadwal_id        BIGINT UNSIGNED NOT NULL,
  total_biaya      INT UNSIGNED    NOT NULL,
  status           ENUM('menunggu_pembayaran','menunggu_verifikasi','terkonfirmasi','dibatalkan')
                                   NOT NULL DEFAULT 'menunggu_pembayaran',
  kedaluwarsa_pada DATETIME        NULL,        -- batas unggah bukti
  alasan_batal     VARCHAR(255)    NULL,
  created_at       TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,  -- = tanggal_pesan
  updated_at       TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_booking_user_status (user_id, status),
  KEY idx_booking_kedaluwarsa (status, kedaluwarsa_pada),
  CONSTRAINT fk_booking_user   FOREIGN KEY (user_id)   REFERENCES users (id),
  CONSTRAINT fk_booking_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwals (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- pembayarans  (relasi Booking 1:1 Pembayaran)
-- ---------------------------------------------------------------------
CREATE TABLE pembayarans (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id         BIGINT UNSIGNED NOT NULL UNIQUE,
  metode             VARCHAR(50)     NOT NULL DEFAULT 'transfer_bank',
  bukti_transfer     VARCHAR(255)    NOT NULL,  -- path di folder privat uploads/bukti
  status_verifikasi  ENUM('menunggu','diterima','ditolak') NOT NULL DEFAULT 'menunggu',
  admin_id           BIGINT UNSIGNED NULL,      -- admin yang memverifikasi
  tanggal_verifikasi DATETIME        NULL,
  created_at         TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_pembayaran_booking FOREIGN KEY (booking_id) REFERENCES bookings (id),
  CONSTRAINT fk_pembayaran_admin   FOREIGN KEY (admin_id)   REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Adaptasi versi PHP murni (tanpa SMTP):
-- notifikasis  = pengganti email notifikasi (REQ-3.4 dan REQ-7.3),
--                tampil di ikon lonceng pada navbar penyewa.
-- password_reset_tokens = token "lupa kata sandi"; tautan reset ditulis
--                ke logs/reset-sandi.log (meniru MAIL_MAILER=log di Laragon).
-- ---------------------------------------------------------------------
CREATE TABLE notifikasis (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  judul       VARCHAR(150)    NOT NULL,
  pesan       TEXT            NOT NULL,
  dibaca_pada DATETIME        NULL,
  created_at  TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifikasi_user (user_id, dibaca_pada),
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
  email      VARCHAR(150) NOT NULL,
  token      VARCHAR(64)  NOT NULL,   -- hash sha256, token mentah tidak disimpan
  created_at TIMESTAMP    NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL (demo)
-- Semua akun demo memakai kata sandi: password123
-- =====================================================================

INSERT INTO users (id, nama, email, no_hp, password, role) VALUES
(1, 'Pengelola SIFUT', 'admin@sifut.test', NULL,
 '$2y$12$X4.P0WC4YmfSWsy665vPDuMni6DrMRWMlJrTeIuRu.KqXRb/mhZ6W', 'admin'),
(2, 'Aji Putra', 'aji@sifut.test', '6281234567890',
 '$2y$12$8e1vD5m5sGicbWGxMOX/N.bfDdG.DB0oR6m5RoP1nL14xxtEFWZXa', 'penyewa'),
(3, 'Tantia Amenda', 'tantia@sifut.test', '6281298765432',
 '$2y$12$cFxKoURyyiZO9x0QpGF5quDaMWBXRffPKKw0knCDysubJ29SKm.Li', 'penyewa');

INSERT INTO lapangans (id, admin_id, nama, slug, harga_sewa, fasilitas, lokasi, foto, jam_buka, jam_tutup) VALUES
(1, 1, 'Sentra Futsal Bekasi', 'sentra-futsal-bekasi', 65000,
 'Kamar mandi\nParkir\nKantin\nWi-Fi\nTribun penonton',
 'Jl. Melati No. 10, Bekasi Selatan', 'assets/img/lapangan-1.svg', '08:00:00', '23:00:00'),
(2, 1, 'GOR Melati Futsal', 'gor-melati-futsal', 50000,
 'Kamar mandi\nParkir\nKantin',
 'Jl. Kenanga No. 5, Bekasi Timur', 'assets/img/lapangan-2.svg', '07:00:00', '22:00:00'),
(3, 1, 'Futsal Prima Arena', 'futsal-prima-arena', 85000,
 'Kamar mandi\nParkir\nKantin\nWi-Fi\nAC\nTribun penonton\nRuang ganti',
 'Jl. Ahmad Yani No. 88, Bekasi Barat', 'assets/img/lapangan-3.svg', '08:00:00', '22:00:00'),
(4, 1, 'Soccer Five Grand', 'soccer-five-grand', 75000,
 'Kamar mandi\nParkir\nWi-Fi\nTribun penonton\nRuang ganti',
 'Jl. Pahlawan No. 21, Bekasi Utara', 'assets/img/lapangan-4.svg', '08:00:00', '23:00:00');

-- Slot demo untuk tiga pesanan contoh di bawah
INSERT INTO jadwals (id, lapangan_id, tanggal, jam_mulai, jam_selesai, status) VALUES
(1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:00:00', '20:00:00', 'terpesan'),
(2, 2, CURDATE(),                            '20:00:00', '21:00:00', 'terpesan'),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '08:00:00', '09:00:00', 'terpesan');

INSERT INTO bookings (id, user_id, jadwal_id, total_biaya, status, kedaluwarsa_pada, created_at) VALUES
(1, 2, 1, 65000, 'terkonfirmasi',         NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 3, 2, 50000, 'menunggu_verifikasi',   NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(3, 2, 3, 85000, 'menunggu_pembayaran',   DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW());

INSERT INTO pembayarans (id, booking_id, metode, bukti_transfer, status_verifikasi, admin_id, tanggal_verifikasi, created_at) VALUES
(1, 1, 'transfer_bank', 'bukti/demo-bukti-transfer.png', 'diterima', 1, DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 20 MINUTE, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 2, 'transfer_bank', 'bukti/demo-bukti-transfer.png', 'menunggu', NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR));

INSERT INTO notifikasis (user_id, judul, pesan, created_at) VALUES
(2, 'Booking BK0001 terkonfirmasi', 'Pembayaran untuk Sentra Futsal Bekasi telah diverifikasi. Selamat bermain!', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'Booking BK0002 dibuat', 'Pesanan GOR Melati Futsal dibuat. Unggah bukti pembayaran sebelum batas waktu.', DATE_SUB(NOW(), INTERVAL 3 HOUR));

-- AUTO_INCREMENT dilanjutkan setelah data seed
ALTER TABLE users      AUTO_INCREMENT = 4;
ALTER TABLE lapangans  AUTO_INCREMENT = 5;
ALTER TABLE jadwals    AUTO_INCREMENT = 4;
ALTER TABLE bookings   AUTO_INCREMENT = 4;
ALTER TABLE pembayarans AUTO_INCREMENT = 3;
