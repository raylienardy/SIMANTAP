-- =====================================================================
-- SIMANTAP Portable Deployment - Database Initialization
-- Runs automatically only when MySQL volume is first initialized.
-- =====================================================================

-- 1. petugas (lab officers / application users)
CREATE TABLE `petugas` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)  NOT NULL,
  `password`     VARCHAR(255) NOT NULL COMMENT 'bcrypt hash via password_hash()',
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_petugas_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. alat (lab equipment inventory)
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. peminjaman (loan transaction header)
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
  CONSTRAINT `fk_peminjaman_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `petugas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. detail_peminjaman (items borrowed in one transaction)
CREATE TABLE `detail_peminjaman` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peminjaman_id`   INT UNSIGNED NOT NULL,
  `alat_id`         INT UNSIGNED NOT NULL,
  `jumlah_dipinjam` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_dpm_peminjaman` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`id`),
  CONSTRAINT `fk_dpm_alat` FOREIGN KEY (`alat_id`) REFERENCES `alat` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. pengembalian (return session header)
CREATE TABLE `pengembalian` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peminjaman_id`       INT UNSIGNED NOT NULL,
  `tanggal_pengembalian` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `petugas_id`          INT UNSIGNED NOT NULL,
  `keterangan`          TEXT         NULL,
  `created_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`id`),
  CONSTRAINT `fk_pengembalian_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `petugas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. detail_pengembalian (returned units per borrowed item)
CREATE TABLE `detail_pengembalian` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengembalian_id`      INT UNSIGNED NOT NULL,
  `detail_peminjaman_id` INT UNSIGNED NOT NULL,
  `jumlah_kondisi_baik`  INT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_kondisi_rusak` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_dpn_pengembalian` FOREIGN KEY (`pengembalian_id`) REFERENCES `pengembalian` (`id`),
  CONSTRAINT `fk_dpn_detail_peminjaman` FOREIGN KEY (`detail_peminjaman_id`) REFERENCES `detail_peminjaman` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo admin account
-- username: admin, password: password (bcrypt hash)
INSERT IGNORE INTO `petugas` (`id`, `username`, `password`, `nama_lengkap`) VALUES 
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');
