-- Database: dompet_prioritas
-- Dibuat sesuai ERD DompetPrioritas (MySQL / MariaDB - XAMPP)

CREATE DATABASE IF NOT EXISTS `dompet_prioritas`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dompet_prioritas`;

-- --------------------------------------------------------
-- 1. Tabel pengguna
-- --------------------------------------------------------
CREATE TABLE `pengguna` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `kata_sandi` VARCHAR(255) NOT NULL,
  `peran` ENUM('Admin', 'User') NOT NULL DEFAULT 'User',
  `status` VARCHAR(50) NOT NULL DEFAULT 'aktif',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengguna_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel kategori
-- --------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NULL,
  `nama` VARCHAR(255) NOT NULL,
  `jenis` ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
  `apakah_bawaan` TINYINT(1) NOT NULL DEFAULT 0,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kategori_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_kategori_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel transaksi
-- --------------------------------------------------------
CREATE TABLE `transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `id_kategori` INT UNSIGNED NOT NULL,
  `jenis` ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
  `nominal` DECIMAL(15, 2) NOT NULL,
  `deskripsi` TEXT NULL,
  `tanggal_transaksi` DATE NOT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_transaksi_pengguna` (`id_pengguna`),
  KEY `idx_transaksi_kategori` (`id_kategori`),
  CONSTRAINT `fk_transaksi_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_transaksi_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel anggaran
-- --------------------------------------------------------
CREATE TABLE `anggaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `id_kategori` INT UNSIGNED NOT NULL,
  `nominal` DECIMAL(15, 2) NOT NULL,
  `bulan` INT NOT NULL,
  `tahun` INT NOT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_anggaran_pengguna` (`id_pengguna`),
  KEY `idx_anggaran_kategori` (`id_kategori`),
  CONSTRAINT `fk_anggaran_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_anggaran_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel target_tabungan
-- --------------------------------------------------------
CREATE TABLE `target_tabungan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `nama_target` VARCHAR(255) NOT NULL,
  `jumlah_target` DECIMAL(15, 2) NOT NULL,
  `jumlah_terkumpul` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `tanggal_target` DATE NOT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_target_tabungan_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_target_tabungan_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel transaksi_tabungan
-- --------------------------------------------------------
CREATE TABLE `transaksi_tabungan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_target_tabungan` INT UNSIGNED NOT NULL,
  `jenis` ENUM('Setor', 'Tarik') NOT NULL,
  `nominal` DECIMAL(15, 2) NOT NULL,
  `deskripsi` TEXT NULL,
  `tanggal_transaksi` DATE NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_transaksi_tabungan_target` (`id_target_tabungan`),
  CONSTRAINT `fk_transaksi_tabungan_target`
    FOREIGN KEY (`id_target_tabungan`) REFERENCES `target_tabungan` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Tabel log_aktivitas
-- --------------------------------------------------------
CREATE TABLE `log_aktivitas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `aksi` VARCHAR(255) NOT NULL,
  `deskripsi` TEXT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_aktivitas_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_log_aktivitas_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Tabel utang_piutang
-- --------------------------------------------------------
CREATE TABLE `utang_piutang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `jenis` ENUM('Utang', 'Piutang') NOT NULL,
  `pihak` VARCHAR(255) NOT NULL,
  `nominal` DECIMAL(15, 2) NOT NULL,
  `jumlah_terbayar` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_jatuh_tempo` DATE NULL,
  `status` ENUM('Belum Lunas', 'Sebagian', 'Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `deskripsi` TEXT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_utang_piutang_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_utang_piutang_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Tabel pembayaran_utang_piutang
-- --------------------------------------------------------
CREATE TABLE `pembayaran_utang_piutang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_utang_piutang` INT UNSIGNED NOT NULL,
  `nominal` DECIMAL(15, 2) NOT NULL,
  `tanggal_bayar` DATE NOT NULL,
  `catatan` TEXT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pembayaran_utang_piutang` (`id_utang_piutang`),
  CONSTRAINT `fk_pembayaran_utang_piutang`
    FOREIGN KEY (`id_utang_piutang`) REFERENCES `utang_piutang` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Tabel pengaturan_aplikasi
-- --------------------------------------------------------
CREATE TABLE `pengaturan_aplikasi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kunci` VARCHAR(100) NOT NULL,
  `nilai` TEXT NULL,
  `grup` VARCHAR(50) NOT NULL DEFAULT 'umum',
  `label` VARCHAR(255) NOT NULL,
  `tipe` VARCHAR(30) NOT NULL DEFAULT 'text',
  `deskripsi` TEXT NULL,
  `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengaturan_kunci` (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Data Awal (Seed) untuk Pengguna Dummy, Kategori Bawaan, & Pengaturan
-- --------------------------------------------------------
INSERT IGNORE INTO `pengguna` (`nama`, `email`, `kata_sandi`, `peran`, `status`) VALUES
('Pengguna Utama', 'user@dompetprioritas.local', 'password', 'User', 'aktif'),
('Admin Dummy', 'admin@dompetprioritas.local', 'password', 'Admin', 'aktif'),
('Budi Santoso', 'budi@dompetprioritas.local', 'password', 'User', 'aktif'),
('Siti Rahma', 'siti@dompetprioritas.local', 'password', 'User', 'aktif');

INSERT INTO `kategori` (`id_pengguna`, `nama`, `jenis`, `apakah_bawaan`) VALUES
(NULL, 'Gaji', 'Pemasukan', 1),
(NULL, 'Bonus', 'Pemasukan', 1),
(NULL, 'Usaha / Freelance', 'Pemasukan', 1),
(NULL, 'Investasi / Dividen', 'Pemasukan', 1),
(NULL, 'Hadiah / Pemberian', 'Pemasukan', 1),
(NULL, 'Pemasukan Lainnya', 'Pemasukan', 1),
(NULL, 'Makan & Minum', 'Pengeluaran', 1),
(NULL, 'Transportasi', 'Pengeluaran', 1),
(NULL, 'Tagihan & Utilitas', 'Pengeluaran', 1),
(NULL, 'Belanja Kebutuhan', 'Pengeluaran', 1),
(NULL, 'Kesehatan', 'Pengeluaran', 1),
(NULL, 'Pendidikan', 'Pengeluaran', 1),
(NULL, 'Hiburan', 'Pengeluaran', 1),
(NULL, 'Tabungan & Investasi', 'Pengeluaran', 1),
(NULL, 'Kebutuhan Lainnya', 'Pengeluaran', 1);

INSERT IGNORE INTO `pengaturan_aplikasi` (`kunci`, `nilai`, `grup`, `label`, `tipe`, `deskripsi`) VALUES
('app_name', 'DompetPrioritas', 'umum', 'Nama Aplikasi', 'text', 'Nama aplikasi yang tampil di header dan halaman autentikasi.'),
('app_tagline', 'Manajemen Keuangan Personal Berbasis Prioritas', 'umum', 'Tagline Aplikasi', 'text', 'Deskripsi singkat aplikasi pada halaman masuk.'),
('admin_panel_label', 'DOMPETPRIORITAS – ADMIN PANEL', 'umum', 'Label Panel Admin', 'text', 'Label identitas khusus yang ditampilkan pada sidebar admin.'),
('app_version', '1.0.0', 'umum', 'Versi Aplikasi', 'text', 'Versi rilis aplikasi saat ini.'),
('support_email', 'support@dompetprioritas.local', 'kontak', 'Email Dukungan', 'email', 'Alamat email kontak resmi untuk bantuan pengguna.'),
('currency_code', 'IDR', 'umum', 'Mata Uang Default', 'text', 'Kode mata uang utama yang digunakan aplikasi.'),
('allow_registration', 'true', 'keamanan', 'Izinkan Registrasi Publik', 'boolean', 'Aktifkan atau nonaktifkan pendaftaran akun user baru.'),
('maintenance_mode', 'false', 'sistem', 'Mode Pemeliharaan', 'boolean', 'Jika aktif, pengguna biasa akan melihat pemberitahuan pemeliharaan.'),
('maintenance_message', 'Sistem sedang dalam pemeliharaan berkala. Silakan coba beberapa saat lagi.', 'sistem', 'Pesan Pemeliharaan', 'textarea', 'Pesan yang ditampilkan saat mode pemeliharaan aktif.'),
('max_custom_categories', '20', 'batasan', 'Maksimal Kategori Kustom per User', 'number', 'Batas jumlah kategori pribadi yang dapat dibuat oleh setiap user.');
