-- =====================================================================
-- Database : helpdesk_school
-- Proyek   : Sistem Helpdesk Pengaduan & Layanan Servis Fasilitas Sekolah
-- Sesuai   : ERD & Kamus Data di Laporan Project (Tahap 1)
-- Cara pakai (XAMPP + phpMyAdmin):
--     1. Start Apache & MySQL di XAMPP Control Panel
--     2. Buka http://localhost/phpmyadmin > tab Import
--     3. Choose File > helpdesk_school.sql > klik Import
--        (database helpdesk_school dibuat otomatis oleh file ini)
-- PERINGATAN: file ini menghapus tabel lama lalu membuatnya ulang.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS helpdesk_school
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE helpdesk_school;

-- Hapus tabel lama (urutan: anak dulu, induk belakangan).
-- 'tickets' = tabel lama dari setup_db.php versi awal.
DROP TABLE IF EXISTS riwayat_status;
DROP TABLE IF EXISTS assignment_penugasan;
DROP TABLE IF EXISTS tiket_pengaduan;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- 1. users : semua akun (admin, pelapor, teknisi, kepala sarpras)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id_user      INT          NOT NULL AUTO_INCREMENT,
  username     VARCHAR(50)  NOT NULL,
  password     VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  role         ENUM('admin','pelapor','teknisi','kepala_sarpras') NOT NULL,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. tiket_pengaduan : laporan kerusakan dari pelapor
-- ---------------------------------------------------------------------
CREATE TABLE tiket_pengaduan (
  id_tiket         INT          NOT NULL AUTO_INCREMENT,
  id_pelapor       INT          NOT NULL,
  kategori         ENUM('Fasilitas Kelas','Area Sekolah','Laboratorium','Jaringan & Komputer','Toilet','Lainnya') NOT NULL,
  judul_kerusakan  VARCHAR(100) NOT NULL,
  deskripsi        TEXT         NOT NULL,
  lokasi_fasilitas VARCHAR(100) NOT NULL,
  foto_bukti       VARCHAR(255) DEFAULT NULL,
  -- Pending = menunggu admin | Review Sarpras = lolos admin, menunggu kepala sarpras
  -- Disetujui = di-ACC, menunggu diambil teknisi | In Progress | Done | Ditolak
  status           ENUM('Pending','Review Sarpras','Disetujui','In Progress','Done','Ditolak') NOT NULL DEFAULT 'Pending',
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dihapus          TINYINT(1)   NOT NULL DEFAULT 0, -- 1 = riwayat dihapus Kepala Sarpras (disembunyikan dari semua tampilan)
  PRIMARY KEY (id_tiket),
  CONSTRAINT fk_tiket_pelapor FOREIGN KEY (id_pelapor)
    REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. assignment_penugasan : kepala sarpras menunjuk teknisi untuk tiket
-- ---------------------------------------------------------------------
CREATE TABLE assignment_penugasan (
  id_assignment      INT      NOT NULL AUTO_INCREMENT,
  id_tiket           INT      NOT NULL,
  id_teknisi         INT      NOT NULL,
  id_kepala_sarpras  INT      NOT NULL,
  tgl_penunjukan     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  catatan_penunjukan TEXT     DEFAULT NULL,
  PRIMARY KEY (id_assignment),
  CONSTRAINT fk_assign_tiket FOREIGN KEY (id_tiket)
    REFERENCES tiket_pengaduan (id_tiket) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_assign_teknisi FOREIGN KEY (id_teknisi)
    REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_assign_sarpras FOREIGN KEY (id_kepala_sarpras)
    REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. riwayat_status : catatan setiap perubahan status tiket
-- ---------------------------------------------------------------------
CREATE TABLE riwayat_status (
  id_log            INT         NOT NULL AUTO_INCREMENT,
  id_tiket          INT         NOT NULL,
  id_user           INT         NOT NULL,
  status_lama       VARCHAR(20) DEFAULT NULL,
  status_baru       VARCHAR(20) NOT NULL,
  catatan_perbaikan TEXT        DEFAULT NULL,
  updated_at        DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  CONSTRAINT fk_riwayat_tiket FOREIGN KEY (id_tiket)
    REFERENCES tiket_pengaduan (id_tiket) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_riwayat_user FOREIGN KEY (id_user)
    REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Akun awal (password sudah di-hash bcrypt, bisa langsung dipakai login)
--   admin    / admin123      -> dashboard_admin.php
--   pelapor  / pelapor123    -> dashboard_pelapor.php
--   teknisi1 / teknisi123    -> dashboard_teknisi.php
--   teknisi2 / teknisi123    -> dashboard_teknisi.php
--   sarpras  / sarpras123    -> dashboard_sarpras.php
-- ---------------------------------------------------------------------
INSERT INTO users (username, password, nama_lengkap, role) VALUES
('admin',    '$2y$12$qCQtYuRSWNN.HI07lgnV3uITv5sV0M6yLcVPrCJxtN9tPZ10qynne',   'Luky Admin',     'admin'),
('pelapor',  '$2y$12$scj0j4/853f83o3KUlZmIOwc0PU.HYBgAwNSl.EHu.EONV17ny1vy', 'Pelapor',  'pelapor'),
('teknisi1', '$2y$12$gSLdmcfz1hmbt83aK1mc4.0ZmXQ75Z2IwCOPygL6yUChtTFK9df8.', 'Budi Teknisi',   'teknisi'),
('teknisi2', '$2y$12$gSLdmcfz1hmbt83aK1mc4.0ZmXQ75Z2IwCOPygL6yUChtTFK9df8.', 'Dedi Teknisi',   'teknisi'),
('sarpras',  '$2y$12$IRBJuk9rCoULa2XWTD8Aze0agw4/hqaXCQ6pfnkJu/.9JOhOT/5PO', 'Pak Sarpras',    'kepala_sarpras');
