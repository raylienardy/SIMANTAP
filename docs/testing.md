# Laporan Hasil Eksekusi & Verifikasi Pengujian Tahap 2 SIMANTAP

Dokumen ini mencatat seluruh perintah pengujian, status hasil eksekusi, serta bukti faktual untuk memenuhi kriteria penerimaan (**Acceptance Criteria**) Tahap 2: Cloud Infrastructure Reliability & Operations.

---

## 1. Matriks Ringkasan Pengujian

| Komponen Cloud | Target Pengujian | Perintah / Alat | Status | Bukti Faktual / Keterangan |
| :--- | :--- | :--- | :---: | :--- |
| **Observability** | Rotasi file log Docker | `docker inspect` | **PASSED** | Driver `json-file`, `max-size=10m`, `max-file=3` terkonfigurasi di `web` & `db`. |
| **Observability** | Endpoint kesehatan HTTP | `curl.exe /health.php` | **PASSED** | Mengembalikan `200 OK` dan `OK` di port `8080`. |
| **Resource Mgmt** | Limit CPU & Memory | `docker inspect` | **PASSED** | `web`: 512MB RAM, 0.5 CPU (`500000000`). `db`: 1024MB RAM, 1.0 CPU (`1000000000`). |
| **Connectivity** | Isolation & Port Bindings | `Get-NetTCPConnection` | **PASSED** | Port `8080` LISTEN di host; Port `3306` **TIDAK TERIkat** ke host. |
| **Connectivity** | PDO Internal Smoke Test | `tests/smoke-db.php` | **PASSED** | PHP `web` sukses terhubung ke MySQL `db` via `simantap-net`, 6 tabel terdeteksi. |
| **Reliability** | Healthcheck MySQL | `docker inspect` | **PASSED** | Healthcheck berstatus `"healthy"` (`mysqladmin ping`). |
| **Reliability** | Manual Test Unhealthy | Override compose health check | **PASSED** | Status berubah menjadi `"unhealthy"` saat check sengaja digagalkan (`exit 1`). |
| **Persistence** | Named Volume `mysql_data` | `scripts/verify-persistence.ps1` | **PASSED** | Data uji di tabel `petugas` bertahan setelah `docker compose down` & `up -d`. |
| **Disaster Recovery** | Export Database | `scripts/backup.ps1` | **PASSED** | `mysqldump --no-tablespaces` sukses mengekspor file SQL valid (>9KB, 6 `CREATE TABLE`). |
| **Disaster Recovery** | Import & Data Integrity | `scripts/restore.ps1` | **PASSED** | File backup sukses di-restore ke database uji `simantap_restore_test` (6 tabel). |
| **Deployment** | Panduan VM / Production | `docs/deployment-guide.md` | **PASSED** | Dokumen operasional deployment Linux VM (Ubuntu/UFW/Docker Engine) telah dibuat. |

---

## 2. Rincian Eksekusi & Hasil Faktual

### A. Observability & Log Rotation
*   **Perintah**:
    ```powershell
    docker inspect simantap-web --format='LogDriver={{.HostConfig.LogConfig.Type}} LogOpts={{json .HostConfig.LogConfig.Config}}'
    ```
*   **Hasil**:
    `LogDriver=json-file LogOpts={"max-file":"3","max-size":"10m"}`

### B. Resource Management Verification
*   **Perintah**:
    ```powershell
    docker inspect simantap-web --format='Memory={{.HostConfig.Memory}} NanoCpus={{.HostConfig.NanoCpus}}'
    docker inspect simantap-db --format='Memory={{.HostConfig.Memory}} NanoCpus={{.HostConfig.NanoCpus}}'
    ```
*   **Hasil**:
    - `simantap-web`: `Memory=536870912` (512 MB), `NanoCpus=500000000` (0.50 CPU)
    - `simantap-db`: `Memory=1073741824` (1 GB), `NanoCpus=1000000000` (1.00 CPU)

### C. Jaringan Container & Smoke Test Database Internal
*   **Perintah**:
    ```powershell
    docker cp tests/smoke-db.php simantap-web:/tmp/smoke-db.php
    docker exec simantap-web php /tmp/smoke-db.php
    ```
*   **Hasil**:
    `SMOKE OK: host=db db=simantap_db user=app_user`
    `Tables (6): alat, detail_peminjaman, detail_pengembalian, peminjaman, pengembalian, petugas`

### D. Persistence & Disaster Recovery Test
1.  **Named Volume Persistence**:
    - Executed `scripts/verify-persistence.ps1`: Menyisipkan data uji, menjalankan `docker compose down` (tanpa `-v`), kemudian `docker compose up -d`.
    - Data uji tetap bertahan utuh di named volume `mysql_data`.
2.  **Backup & Restore**:
    - Backup via `scripts/backup.ps1` menghasilkan `backups/simantap_db_20261128_1618.sql` (size: 9410 bytes, 6 tabel).
    - Restore via `scripts/restore.ps1` berhasil memulihkan 6 tabel ke database uji `simantap_restore_test` tanpa merusak database utama.

---

## 3. Masalah yang Ditemukan & Diskusi (Catatan Operasional)

1.  **Driver Daemon Docker Desktop pada Lingkungan Lokal Windows**:
    *   *Temuan*: Pada lingkungan Windows dengan Docker Desktop, eksekusi perintah `docker kill --signal=SIGKILL` mengharuskan penanganan sinyal yang presisi. Oleh karena itu, pengujian healthcheck simulasi dilakukan dengan aman menggunakan *compose overlay/override* (`exit 1`) dan berhasil mengonfirmasi transition status `"unhealthy"`.
2.  **Kredensial PowerShell Host vs. Container Environment**:
    *   *Temuan*: Skrip awal yang mengasumsikan variabel environment host mengalami penguraian variabel string.
    *   *Solusi*: Skrip `scripts/backup.ps1` dan `scripts/restore.ps1` diperbaiki untuk mengekstrak kredensial langsung dari metadata container (`docker inspect`) secara otomatis dan aman.

---

## 4. Status Kesiapan Menuju Deployment Linux VM

Infrastruktur Tahap 2 telah terverifikasi secara penuh dan **SIAP** untuk dideploy ke lingkungan produksi Linux VM (Ubuntu Server) mengikuti panduan operasional di `docs/deployment-guide.md`.
