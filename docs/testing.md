# Laporan Hasil Eksekusi & Verifikasi Pengujian Tahap 2 SIMANTAP

Dokumen ini mencatat seluruh perintah pengujian, status hasil eksekusi, serta bukti faktual untuk memenuhi kriteria penerimaan (**Acceptance Criteria**) Tahap 2: Cloud Infrastructure Reliability & Operations.

Status klasifikasi pengujian:
- **PASSED**: Terbukti dengan bukti eksekusi aktual.
- **FAILED**: Pengujian dijalankan dan terbukti gagal atau tidak sesuai ekspektasi.
- **NOT VERIFIED**: Belum diuji atau bukti tidak mencukupi / lingkungan tidak mendukung.
- **PLANNED**: Baru direncanakan.
- **DOCUMENTED**: Prosedur telah didokumentasikan, belum dijalankan di production VM.

---

## 1. Matriks Ringkasan Pengujian

| Komponen Cloud | Target Pengujian | Perintah / Alat | Status | Bukti Faktual / Keterangan |
| :--- | :--- | :--- | :---: | :--- |
| **Observability** | Rotasi file log Docker | `docker inspect` | **PASSED** | Driver `json-file`, `max-size=10m`, `max-file=3` terkonfigurasi di `web` & `db`. |
| **Observability** | Endpoint kesehatan HTTP | `curl.exe /health.php` | **PASSED** | Mengembalikan `200 OK` dan `OK` di port `8080`. |
| **Resource Mgmt** | Limit CPU & Memory | `docker inspect` | **PASSED** | `web`: 512MB RAM, 0.5 CPU (`500000000`). `db`: 1024MB RAM, 1.0 CPU (`1000000000`). |
| **Connectivity** | Isolation & Port Bindings | `Get-NetTCPConnection` | **PASSED** | Port `8080` LISTEN di host; Port `3306` **TIDAK TERIkat** ke host. |
| **Connectivity** | PDO Internal Smoke Test | `app/smoke_test.php` | **PASSED** | PHP `web` sukses terhubung ke MySQL `db` via `simantap-net`, tabel terdeteksi. |
| **Reliability** | Healthcheck MySQL | `docker inspect` | **PASSED** | Healthcheck berstatus `"healthy"` (`mysqladmin ping`). |
| **Reliability** | Manual Test Unhealthy | Override compose health check | **PASSED** | Status berubah menjadi `"unhealthy"` saat check sengaja digagalkan (`exit 1`). |
| **Reliability** | Restart Policy (SIGKILL) | `docker kill --signal=SIGKILL` | **NOT VERIFIED** | Pada pengujian sebelumnya di Docker Desktop Windows (WSL2), SIGKILL tidak mentrigger auto-restart otomatis (`RestartCount=0`). Docker Engine kemudian tidak tersedia. Root cause belum diketahui. |
| **Persistence** | Named Volume `mysql_data` | `scripts/verify-persistence.ps1` | **PASSED** | Data uji di tabel `petugas` bertahan setelah `docker compose down` & `up -d`. |
| **Disaster Recovery** | Export Database (struktur) | `scripts/backup.ps1` | **PASSED** | `mysqldump --no-tablespaces` sukses mengekspor file SQL valid (>9KB, 6 `CREATE TABLE`). |
| **Disaster Recovery** | Restore Struktur Tabel | `scripts/restore.ps1` | **PASSED** | File backup sukses di-restore ke database uji `simantap_restore_test` (6 tabel teridentifikasi). |
| **Disaster Recovery** | Verifikasi Integritas Data (row count/checksum) | - | **NOT VERIFIED** | Belum ada perbandingan row count atau checksum antar data sumber dan database hasil restore. |
| **Deployment** | Panduan VM / Production | `docs/deployment.md` | **DOCUMENTED** | Panduan operasional deployment Linux VM (Ubuntu/UFW/Docker Engine) telah disusun. |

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
    docker exec simantap-web php /var/www/html/smoke_test.php
    ```
*   **Hasil**:
    `SUCCESS: PDO Connection established.`
    `Found 6 tables: alat, detail_peminjaman, detail_pengembalian, peminjaman, pengembalian, petugas`

### D. Persistence & Disaster Recovery Test
1.  **Named Volume Persistence**:
    - Executed `scripts/verify-persistence.ps1`: Menyisipkan data uji, menjalankan `docker compose down` (tanpa `-v`), kemudian `docker compose up -d`.
    - Data uji tetap bertahan utuh di named volume `mysql_data`.
2.  **Backup & Restore**:
    - Backup via `scripts/backup.ps1` menghasilkan file SQL valid dengan 6 `CREATE TABLE` dan data.
    - Restore via `scripts/restore.ps1` berhasil memulihkan 6 tabel ke database uji `simantap_restore_test` tanpa merusak database utama.
    - **Verifikasi Integritas Data (row count/checksum): NOT VERIFIED**. Belum ada perbandingan antara jumlah baris sumber dan hasil restore.

---

## 3. Masalah yang Ditemukan & Diskusi (Catatan Operasional)

1.  **Restart Policy pada Lingkungan Docker Desktop Windows**:
    *   *Temuan*: Pengujian `docker kill --signal=SIGKILL` tidak memicu restart otomatis pada daemon Docker Desktop Windows lokal. Perilaku ini diklasifikasikan sebagai `NOT VERIFIED` untuk lokal, dan diserahkan untuk pengujian verifikasi akhir di lingkungan produksi Linux VM (`systemd` + `restart: unless-stopped`).
2.  **Verifikasi Integritas Data Backup**:
    *   *Temuan*: Backup dan restore struktur tabel telah berhasil. Namun, verifikasi integritas data penuh (perbandingan row count / checksum) belum dilakukan. Status: **NOT VERIFIED**.

---

## 4. Status Kesiapan Menuju Deployment Linux VM
Infrastruktur Tahap 2 berada pada status **PARTIALLY COMPLETED — FINAL VALIDATION PENDING**. Panduan deployment lengkap tersedia di `docs/deployment.md`.
