-- =====================================================================
-- SIMANTAP - Database Initialization Script
-- Runs automatically only when the MySQL volume is first initialized.
-- Engine: InnoDB, Charset: utf8mb4
-- No default admin account or password is created here.
--
-- This script is executed by the MySQL docker entrypoint against the
-- database named in the MYSQL_DATABASE environment variable, so no
-- CREATE DATABASE / USE statement is needed here.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. petugas (lab officers / application users)
-- ---------------------------------------------------------------------
CREATE TABLE `petugas` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)  NOT NULL,
  `password`     VARCHAR(255) NOT NULL COMMENT 'bcrypt hash via password_hash()',
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_petugas_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. alat (lab equipment inventory, quantity based, soft delete)
--    Invariant: jumlah_total = jumlah_tersedia + jumlah_rusak + jumlah_dipinjam
-- ---------------------------------------------------------------------
CREATE TABLE `alat` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_alat`       VARCHAR(100) NOT NULL,
  `kategori`        VARCHAR(50)  NOT NULL,
  `spesifikasi`     TEXT         NULL,
  `jumlah_total`    INT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_tersedia` INT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_rusak`    INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active`       TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_alat_nama` (`nama_alat`),
  KEY `idx_alat_kategori` (`kategori`),
  KEY `idx_alat_active` (`is_active`),
  CONSTRAINT `chk_alat_total`    CHECK (`jumlah_total` >= 0),
  CONSTRAINT `chk_alat_tersedia` CHECK (`jumlah_tersedia` >= 0),
  CONSTRAINT `chk_alat_rusak`    CHECK (`jumlah_rusak` >= 0),
  CONSTRAINT `chk_alat_stok`     CHECK (`jumlah_tersedia` + `jumlah_rusak` <= `jumlah_total`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. peminjaman (loan transaction header)
--    ON DELETE RESTRICT keeps transaction history intact.
-- ---------------------------------------------------------------------
CREATE TABLE `peminjaman` (
  `id`                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi`         VARCHAR(30)  NOT NULL,
  `nama_peminjam`          VARCHAR(100) NOT NULL,
  `identitas_peminjam`     VARCHAR(50)  NOT NULL,
  `tanggal_pinjam`         DATE         NOT NULL,
  `tanggal_kembali_rencana` DATE        NOT NULL,
  `tanggal_kembali_aktual` DATE         NULL,
  `status`                 ENUM('dipinjam','sebagian_dikembalikan','dikembalikan')
                                        NOT NULL DEFAULT 'dipinjam',
  `petugas_id`             INT UNSIGNED NOT NULL,
  `created_at`             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_peminjaman_kode` (`kode_transaksi`),
  KEY `idx_peminjaman_petugas` (`petugas_id`),
  KEY `idx_peminjaman_status` (`status`),
  KEY `idx_peminjaman_tanggal_pinjam` (`tanggal_pinjam`),
  CONSTRAINT `fk_peminjaman_petugas`
    FOREIGN KEY (`petugas_id`) REFERENCES `petugas` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_peminjaman_tanggal`
    CHECK (`tanggal_kembali_rencana` >= `tanggal_pinjam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. detail_peminjaman (items borrowed in one transaction)
-- ---------------------------------------------------------------------
CREATE TABLE `detail_peminjaman` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peminjaman_id`   INT UNSIGNED NOT NULL,
  `alat_id`         INT UNSIGNED NOT NULL,
  `jumlah_dipinjam` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dpm_peminjaman` (`peminjaman_id`),
  KEY `idx_dpm_alat` (`alat_id`),
  CONSTRAINT `fk_dpm_peminjaman`
    FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dpm_alat`
    FOREIGN KEY (`alat_id`) REFERENCES `alat` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_dpm_jumlah` CHECK (`jumlah_dipinjam` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. pengembalian (return session header, one per return event)
-- ---------------------------------------------------------------------
CREATE TABLE `pengembalian` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peminjaman_id`       INT UNSIGNED NOT NULL,
  `tanggal_pengembalian` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `petugas_id`          INT UNSIGNED NOT NULL,
  `keterangan`          TEXT         NULL,
  `created_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pengembalian_peminjaman` (`peminjaman_id`),
  KEY `idx_pengembalian_petugas` (`petugas_id`),
  KEY `idx_pengembalian_tanggal` (`tanggal_pengembalian`),
  CONSTRAINT `fk_pengembalian_peminjaman`
    FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengembalian_petugas`
    FOREIGN KEY (`petugas_id`) REFERENCES `petugas` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. detail_pengembalian (returned units per borrowed item)
--    No alat_id column: identity is derived via detail_peminjaman.
--    No cumulative jumlah_dikembalikan: totals are SUM() aggregates.
-- ---------------------------------------------------------------------
CREATE TABLE `detail_pengembalian` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengembalian_id`      INT UNSIGNED NOT NULL,
  `detail_peminjaman_id` INT UNSIGNED NOT NULL,
  `jumlah_kondisi_baik`  INT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_kondisi_rusak` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_dpn_pengembalian` (`pengembalian_id`),
  KEY `idx_dpn_detail_peminjaman` (`detail_peminjaman_id`),
  CONSTRAINT `fk_dpn_pengembalian`
    FOREIGN KEY (`pengembalian_id`) REFERENCES `pengembalian` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dpn_detail_peminjaman`
    FOREIGN KEY (`detail_peminjaman_id`) REFERENCES `detail_peminjaman` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_dpn_baik`  CHECK (`jumlah_kondisi_baik` >= 0),
  CONSTRAINT `chk_dpn_rusak` CHECK (`jumlah_kondisi_rusak` >= 0),
  CONSTRAINT `chk_dpn_jumlah` CHECK (`jumlah_kondisi_baik` + `jumlah_kondisi_rusak` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. login_attempts (track failed logins for rate limiting)
-- ---------------------------------------------------------------------
CREATE TABLE `login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)  NOT NULL,
  `ip_address`   VARCHAR(45)  NOT NULL COMMENT 'Supports IPv4 and IPv6',
  `attempted_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_user` (`username`, `attempted_at`),
  KEY `idx_login_ip`   (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
