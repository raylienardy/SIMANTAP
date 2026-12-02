# Database Design & Schema Specification

## 1. Overview
The SIMANTAP database (`simantap_db`) uses **MySQL 8.0**, **InnoDB** engine, and **utf8mb4_unicode_ci** charset. It consists of 6 core tables designed to track laboratory equipment, loan transactions, returns, and officer credentials.

## 2. Entity-Relationship Diagram (ERD)
```mermaid
erDiagram
    petugas ||--o{ peminjaman : manages
    petugas ||--o{ pengembalian : processes
    alat ||--o{ detail_peminjaman : contains
    peminjaman ||--|{ detail_peminjaman : includes
    peminjaman ||--o{ pengembalian : has_returns
    detail_peminjaman ||--o{ detail_pengembalian : returned_via
    pengembalian ||--|{ detail_pengembalian : consists_of

    petugas {
        int id PK
        varchar username UK
        varchar password
        varchar nama_lengkap
        timestamp created_at
    }

    alat {
        int id PK
        varchar nama_alat
        varchar kategori
        text spesifikasi
        int jumlah_total
        int jumlah_tersedia
        int jumlah_rusak
        tinyint is_active
        timestamp created_at
    }

    peminjaman {
        int id PK
        varchar kode_transaksi UK
        varchar nama_peminjam
        varchar identitas_peminjam
        date tanggal_pinjam
        date tanggal_kembali_rencana
        date tanggal_kembali_aktual
        enum status
        int petugas_id FK
        timestamp created_at
    }

    detail_peminjaman {
        int id PK
        int peminjaman_id FK
        int alat_id FK
        int jumlah_dipinjam
    }

    pengembalian {
        int id PK
        int peminjaman_id FK
        datetime tanggal_pengembalian
        int petugas_id FK
        text keterangan
        timestamp created_at
    }

    detail_pengembalian {
        int id PK
        int pengembalian_id FK
        int detail_peminjaman_id FK
        int jumlah_kondisi_baik
        int jumlah_kondisi_rusak
    }
```

## 3. Table Definitions

### 1. `petugas`
Stores lab officers / application users who manage loans and returns.
- `id` (INT UNSIGNED, PK, AUTO_INCREMENT)
- `username` (VARCHAR 50, NOT NULL, UNIQUE: `uq_petugas_username`)
- `password` (VARCHAR 255, NOT NULL, bcrypt hash via `password_hash()`)
- `nama_lengkap` (VARCHAR 100, NOT NULL)
- `created_at` (TIMESTAMP, NOT NULL, DEFAULT CURRENT_TIMESTAMP)

### 2. `alat`
Laboratory equipment inventory table.
- `id` (INT UNSIGNED, PK, AUTO_INCREMENT)
- `nama_alat` (VARCHAR 100, NOT NULL, Index: `idx_alat_nama`)
- `kategori` (VARCHAR 50, NOT NULL, Index: `idx_alat_kategori`)
- `spesifikasi` (TEXT, NULL)
- `jumlah_total` (INT UNSIGNED, NOT NULL, DEFAULT 0, CHECK >= 0)
- `jumlah_tersedia` (INT UNSIGNED, NOT NULL, DEFAULT 0, CHECK >= 0)
- `jumlah_rusak` (INT UNSIGNED, NOT NULL, DEFAULT 0, CHECK >= 0)
- `is_active` (TINYINT 1, NOT NULL, DEFAULT 1, Index: `idx_alat_active`)
- `created_at` (TIMESTAMP, NOT NULL, DEFAULT CURRENT_TIMESTAMP)
- *CHECK Constraint*: `chk_alat_stok`: `jumlah_tersedia + jumlah_rusak <= jumlah_total`

### 3. `peminjaman`
Transaction header for equipment borrowing.
- `id` (INT UNSIGNED, PK, AUTO_INCREMENT)
- `kode_transaksi` (VARCHAR 30, NOT NULL, UNIQUE: `uq_peminjaman_kode`)
- `nama_peminjam` (VARCHAR 100, NOT NULL)
- `identitas_peminjam` (VARCHAR 50, NOT NULL)
- `tanggal_pinjam` (DATE, NOT NULL, Index: `idx_peminjaman_tanggal_pinjam`)
- `tanggal_kembali_rencana` (DATE, NOT NULL, CHECK >= `tanggal_pinjam`)
- `tanggal_kembali_aktual` (DATE, NULL)
- `status` (ENUM: 'dipinjam', 'sebagian_dikembalikan', 'dikembalikan', NOT NULL, DEFAULT 'dipinjam', Index: `idx_peminjaman_status`)
- `petugas_id` (INT UNSIGNED, NOT NULL, FK -> `petugas.id`, Index: `idx_peminjaman_petugas`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `created_at` (TIMESTAMP, NOT NULL, DEFAULT CURRENT_TIMESTAMP)

### 4. `detail_peminjaman`
Items borrowed in a single transaction.
- `id` (INT UNSIGNED, PK, AUTO_INCREMENT)
- `peminjaman_id` (INT UNSIGNED, NOT NULL, FK -> `peminjaman.id`, Index: `idx_dpm_peminjaman`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `alat_id` (INT UNSIGNED, NOT NULL, FK -> `alat.id`, Index: `idx_dpm_alat`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `jumlah_dipinjam` (INT UNSIGNED, NOT NULL, CHECK > 0)

### 5. `pengembalian`
Return session header.
- `id` (INT UNSIGNED, PK, AUTO_INCREMENT)
- `peminjaman_id` (INT UNSIGNED, NOT NULL, FK -> `peminjaman.id`, Index: `idx_pengembalian_peminjaman`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `tanggal_pengembalian` (DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP, Index: `idx_pengembalian_tanggal`)
- `petugas_id` (INT UNSIGNED, NOT NULL, FK -> `petugas.id`, Index: `idx_pengembalian_petugas`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `keterangan` (TEXT, NULL)
- `created_at` (TIMESTAMP, NOT NULL, DEFAULT CURRENT_TIMESTAMP)

### 6. `detail_pengembalian`
Returned quantities per borrowed item.
- `id` (INT UNSIGNED, PK, AUTO_INCREMENT)
- `pengembalian_id` (INT UNSIGNED, NOT NULL, FK -> `pengembalian.id`, Index: `idx_dpn_pengembalian`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `detail_peminjaman_id` (INT UNSIGNED, NOT NULL, FK -> `detail_peminjaman.id`, Index: `idx_dpn_detail_peminjaman`, ON DELETE RESTRICT, ON UPDATE CASCADE)
- `jumlah_kondisi_baik` (INT UNSIGNED, NOT NULL, DEFAULT 0, CHECK >= 0)
- `jumlah_kondisi_rusak` (INT UNSIGNED, NOT NULL, DEFAULT 0, CHECK >= 0)
- *CHECK Constraint*: `chk_dpn_jumlah`: `jumlah_kondisi_baik + jumlah_kondisi_rusak > 0`
