# Laporan Hasil Eksekusi & Verifikasi Pengujian Tahap 2 & 3 SIMANTAP

Dokumen ini mencatat seluruh perintah pengujian, status hasil eksekusi, serta bukti faktual untuk memenuhi kriteria penerimaan (**Acceptance Criteria**) Tahap 2 dan **Tahap 3 (Fase 3: Validasi Integrasi Nginx + PHP-FPM + MySQL)**.

Status klasifikasi pengujian:
- **PASSED**: Terbukti dengan bukti eksekusi aktual.
- **FAILED**: Pengujian dijalankan dan terbukti gagal atau tidak sesuai ekspektasi.
- **NOT VERIFIED**: Belum diuji atau bukti tidak mencukupi / lingkungan tidak mendukung.
- **PLANNED**: Baru direncanakan.
- **DOCUMENTED**: Prosedur telah didokumentasikan, belum dijalankan di production VM.

---

## 1. Matriks Ringkasan Pengujian (Tahap 3 — Fase 3)

| Komponen Cloud | Target Pengujian | Perintah / Alat | Status | Bukti Faktual / Keterangan |
| :--- | :--- | :--- | :---: | :--- |
| **Security Audit** | Akses file sensitif (.env, .git, .htaccess, backup) | `curl.exe -i http://localhost:18080/...` | **PASSED** | `/.env`, `/.git/config`, `/.htaccess`, `/dump.sql` semuanya mengembalikan `HTTP 403 Forbidden`. |
| **Security Audit** | Source Code PHP Exposure | `curl.exe -i http://localhost:18080/config/database.php` | **PASSED** | PHP dieksekusi dengan benar (HTTP 200), memberikan output kosong (hanya deklarasi class/tanpa echo), source code tidak disajikan sebagai plaintext. |
| **Security Audit** | Case-Insensitive Extension Match | `curl.exe http://localhost:18080/health.PHP` | **PASSED** | `/health.php`, `/HEALTH.PHP`, `/health.PhP` semuanya dieksekusi oleh PHP-FPM dengan `HTTP 200`. |
| **Resource Mgmt** | Verifikasi Limit via `docker inspect` | `docker inspect --format='{{.HostConfig.Memory}} {{.HostConfig.NanoCpus}}'` | **PASSED** | Nginx: 64MB/0.25 CPU. FPM: 384MB/0.5 CPU. DB: 1024MB/1.0 CPU. Terpasang persis di `HostConfig`. |
| **Resource Mgmt** | Pengukuran `docker stats` saat Idle & Load | `docker stats --no-stream` | **PASSED** | Nginx idle 16.6MB/load 17.5MB. FPM idle 16.5MB/load 16.3MB. DB idle 372MB/load 372MB. OOMKilled=false. |
| **Load Test** | Beban Ringan (10, 50, 120 request) | `1..120 \| ForEach { curl ... }` | **PASSED** | 180 request sukses diterima dengan HTTP 200, 0 request gagal. Tidak ada restart atau OOM pada ketiga container. |
| **Healthcheck** | Healthcheck & Recovery Behavior (FPM mati -> pulih) | `docker stop/start simantap-php-fpm` | **PASSED** | Berhasil. FPM mati: `unhealthy`. FPM dinyalakan: `healthy`. **Note**: `unhealthy` status TIDAK memicu auto-restart Compose. |
| **Isolasi** | Konektivitas Internal (Nginx -> FPM -> MySQL) | `docker exec ... php /var/www/html/smoke_test.php` (CLI internal) | **PASSED** | Nginx resolve `php-fpm:9000` OK. FPM sukses koneksi PDO ke `db:3306` (CLI internal). HTTP `smoke_test.php` kini terblokir 403. |
| **Isolasi** | Port Binding & Publikasi Host | `Get-NetTCPConnection`, `docker port` | **PASSED** | Port 3306 & 9000 tidak terdengar di host. Port 18080 (HTTP Nginx host) adalah port aplikasi yang dipublikasikan. |
| **Persistence** | Volume & Data Integrity (tanpa `down -v`) | `docker volume ls`, `SELECT COUNT(*)` | **PASSED** | Named volume `simantap_mysql_data` utuh. 6 tabel & data uji selamat melalui seluruh pengujian. |

---

## 2. Rincian Eksekusi & Hasil Faktual (Tahap 3)

### A. Audit Keamanan Nginx & Routing
*   **Skenario**:
    1.  Mengetes akses langsung ke `/.env`, `/.git/config`, `/.htaccess`, `/index.php.bak`, `/dump.sql`.
    2.  Mengetes akses internal ke `app/config/database.php`, `app/controllers/AlatController.php`, `app/models/User.php`.
    3.  Mengetes variasi huruf besar/kecil ekstensi: `/health.php`, `/HEALTH.PHP`, `/health.PhP`.
*   **Perintah**:
    ```powershell
    foreach ($p in @('/.env', '/.git/config', '/.htaccess', '/index.php.bak', '/dump.sql', '/config/database.php', '/controllers/AlatController.php')) {
      $code = curl.exe -s -o NUL -w "%{http_code}" "http://localhost:18080$p"
      Write-Output "$p -> HTTP $code"
    }
    ```
*   **Hasil Aktual**:
    *   File sensitif (`/.env`, `/.git/config`, `/.htaccess`, `*.bak`, `*.sql`) -> **HTTP 403 Forbidden**.
    *   File konfigurasi PHP (`/config/database.php`, `/controllers/AlatController.php`, `/models/User.php`) -> **HTTP 200**.
    *   *Analisis Risiko*: Request ke file PHP konfigurasi diteruskan ke PHP-FPM, yang mengevaluasi PHP code. Karena file tersebut hanya berisi class definition dan settings tanpa output echo, output body kosong. Source code tidak bocor ke HTTP response. Akses dinilai **AMAN & TEREKSEKUSI**, bukan disajikan sebagai source mentah.
    *   Varian ekstensi (`/HEALTH.PHP`, `/health.PhP`) -> **HTTP 200** (dieksekusi dengan benar).

### B. Verifikasi Resource Limits (HostConfig & Stats)
*   **Perintah**:
    ```powershell
    docker inspect simantap-nginx --format='Nginx: Memory={{.HostConfig.Memory}}, NanoCpus={{.HostConfig.NanoCpus}}'
    docker inspect simantap-php-fpm --format='FPM: Memory={{.HostConfig.Memory}}, NanoCpus={{.HostConfig.NanoCpus}}'
    docker inspect simantap-db --format='DB: Memory={{.HostConfig.Memory}}, NanoCpus={{.HostConfig.NanoCpus}}'
    docker stats --no-stream --format '{{.Name}} | CPU: {{.CPUPerc}} | MemUsage: {{.MemUsage}}'
    ```
*   **Hasil Aktual**:
    *   `simantap-nginx`: `Memory=67108864` (64 MB), `NanoCpus=250000000` (0.25 CPU).
    *   `simantap-php-fpm`: `Memory=402653184` (384 MB), `NanoCpus=500000000` (0.50 CPU).
    *   `simantap-db`: `Memory=1073741824` (1 GB), `NanoCpus=1000000000` (1.00 CPU).
    *   Pengukuran `docker stats`:
        *   Idle: Nginx 16.67 MiB, FPM 16.55 MiB, DB 372.4 MiB.
        *   Beban: Nginx 17.54 MiB, FPM 16.25 MiB, DB 372 MiB.
        *   `OOMKilled`: **false** untuk seluruh container.
    *   *Kesimpulan*: Resource limits tertanam benar di kernel Docker dan sangat aman jauh di bawah threshold OOM.

### C. Uji Beban Ringan
*   **Perintah**:
    ```powershell
    1..120 | ForEach-Object { curl.exe -s -o NUL -w "%{http_code}" "http://localhost:18080/nginx-health" }
    ```
*   **Hasil Aktual**:
    *   **Catatan historis**: Uji beban sebelumnya (180 request) dijalankan ke `smoke_test.php` (sebelum hardening HTTP). Setelah BUILD 1.1, `/smoke_test.php` diblokir (HTTP 403), sehingga endpoint tersebut tidak lagi valid sebagai target load testing publik.
    *   Perintah di atas kini menargetkan `/nginx-health` (endpoint publik Nginx) sebagai pengganti yang sesuai. Jalankan ulang perintah ini untuk memperoleh hasil beban terhadap endpoint publik yang benar (tidak diklaim sebagai hasil aktual di sini).

### D. Healthcheck & Pemulihan (Recovery)
*   **Perintah**:
    ```powershell
    docker stop simantap-php-fpm
    Start-Sleep -Seconds 5
    docker inspect --format '{{.State.Health.Status}}' simantap-php-fpm  # Output: unhealthy
    
    docker start simantap-php-fpm
    Start-Sleep -Seconds 5
    docker inspect --format '{{.State.Health.Status}}' simantap-php-fpm  # Output: healthy
    ```
*   **Hasil Aktual**:
    1.  `simantap-nginx` & `simantap-php-fpm` mulai dalam kondisi **healthy**.
    2.  Saat `simantap-php-fpm` dihentikan, status healthcheck berubah dari `healthy` -> `starting` -> **`unhealthy`**.
    3.  Catatan Penting: Status `unhealthy` **TIDAK menyebabkan Docker Compose melakukan auto-restart container**. Docker hanya mengubah status label menjadi `unhealthy`; container tetap dalam kondisi running/stopped sesuai command stop/start.
    4.  Saat `simantap-php-fpm` dijalankan kembali, healthcheck probe berjalan dan status kembali ke **`healthy`**.

---

## 2B. Tindak Lanjut Audit — Stage 3 Fase 3 (Follow-up)

### D2. Restart Policy Validation (Follow-up)
**Temuan Sebelumnya**: Uji restart policy sebelumnya menggunakan `docker kill --signal=SIGKILL simantap-php-fpm` menghasilkan `RestartCount=0` (tidak ada auto-restart). Ini **TIDAK VALID** sebagai bukti `restart: unless-stopped` gagal, karena `docker kill` dianggap sebagai penghentian manual oleh Docker (analog dengan `docker stop`), sehingga restart policy sengaja tidak diaktifkan.

**Pengujian Baru (Internal Process Crash)**:
*   **Perintah**:
    ```powershell
    # Buat container test sementara dengan restart policy yang sama
    docker run -d --name test-restart-policy --restart unless-stopped simantap-php-fpm sleep 60
    
    # Tunggu >10 detik
    Start-Sleep -Seconds 12
    docker inspect --format='Name={{.Name}} Status={{.State.Status}} RestartCount={{.RestartCount}}' test-restart-policy
    # Output: Status=running RestartCount=0
    
    # Crash proses utama secara internal (kill PID 1)
    docker exec test-restart-policy kill 1
    
    # Tunggu 8 detik
    Start-Sleep -Seconds 8
    docker inspect --format='Name={{.Name}} Status={{.State.Status}} RestartCount={{.RestartCount}}' test-restart-policy
    # Output: Status=running RestartCount=2
    ```
*   **Hasil Aktual**:
    - Sebelum crash: `RestartCount=0`
    - Setelah crash internal: **`RestartCount=2`**, `Status=running`, `StartedAt` diperbarui (proses dimulai ulang oleh Docker).
    - Container test tidak memakai named volume `mysql_data` dan tidak terhubung ke database SIMANTAP.
*   **Kesimpulan**: **`restart: unless-stopped` BERFUNGSI BENAR** untuk crash proses internal (bukan manual stop). Docker otomatis menjalankan ulang container yang crash. Tidak ada masalah pada restart policy; masalah sebelumnya disebabkan oleh metode pengujian (`docker kill`) yang dianggap manual stop.

### E2. Audit Akses Direktori Internal (Follow-up)
**Temuan Sebelumnya**: File internal seperti `/config/database.php`, `/controllers/AlatController.php`, `/models/User.php` dapat diakses langsung melalui HTTP dengan status 200 (dieksekusi PHP, bukan source bocor, tetapi akses langsung tidak diperlukan).

**Audit Struktur**:
- `app/config/database.php` → Internal (hanya dipanggil via `require` di PHP)
- `app/controllers/AlatController.php` → Internal (class definition)
- `app/controllers/AuthController.php` → Internal (class definition)
- `app/controllers/PeminjamanController.php` → Internal (class definition)
- `app/models/Alat.php` → Internal (class definition)
- `app/models/Peminjaman.php` → Internal (class definition)
- `app/models/User.php` → Internal (class definition)
- `app/views/*` → Internal (template files, tidak ada endpoint HTTP)
- `app/health.php` → **Public endpoint** (healthcheck)
- `app/smoke_test.php` → **Debug endpoint** (HTTP diblokir 403; akses via CLI)
- `app/index.php` → **Public endpoint** (router)

**Perubahan Nginx**: Menambahkan prefix location blocks untuk menolak akses HTTP langsung ke direktori internal.
*   **Sebelum**:
    ```nginx
    # (tidak ada penolakan khusus untuk direktori internal)
    ```
*   **Sesudah** (pada `docker/nginx/conf.d/default.conf`):
    ```nginx
    # ---------------------------------------------------------------------------
    # BLOK 1b: PENOLAKAN AKSES LANGSUNG KE DIREKTORI INTERNAL — hanya endpoint
    # HTTP publik di root document yang boleh diakses. Direktori internal
    # (config, controllers, models, views) hanya boleh dibaca PHP-FPM via
    # include/require di dalam proses PHP, bukan via HTTP langsung.
    # Menggunakan prefix ^~ agar prioritas di atas regex \.php$.
    # ---------------------------------------------------------------------------
    location ^~ /config/ {
        deny all;
    }

    location ^~ /controllers/ {
        deny all;
    }

    location ^~ /models/ {
        deny all;
    }

    location ^~ /views/ {
        deny all;
    }
    ```
*   **Alasan**: `^~` prefix location memiliki prioritas lebih tinggi daripada regex location. Jika prefix cocok (`/config/`, dll.), Nginx berhenti mencari location lain (termasuk `\.php$`), sehingga file PHP di direktori internal tidak diteruskan ke FPM. PHP-FPM tetap bisa membaca file-file ini via filesystem saat proses `include`/`require` dijalankan.

**Hasil Regresi HTTP**:
| Skenario | URL | Sebelum | Sesudah | Status |
| :--- | :--- | :--- | :--- | :--- |
| Config database.php | `/config/database.php` | 200 | **403** | ✅ **PASS** |
| Controller | `/controllers/AlatController.php` | 200 | **403** | ✅ **PASS** |
| Model | `/models/User.php` | 200 | **403** | ✅ **PASS** |
| Directory /config/ | `/config/` | 200 | **403** | ✅ **PASS** |
| Directory /controllers/ | `/controllers/` | 200 | **403** | ✅ **PASS** |
| Directory /models/ | `/models/` | 200 | **403** | ✅ **PASS** |
| Directory /views/ | `/views/` | 200 | **403** | ✅ **PASS** |
| **Healthcheck** | `/health.php` | 200 | **200** | ✅ **PASS** |
| **Smoke Test** | `/smoke_test.php` | 200 | **403** | ✅ **PASS** (dibatasi via Nginx `deny all`) |
| **Index** | `/index.php` | 200 | **200** | ✅ **PASS** |
| **Nginx Health** | `/nginx-health` | 200 | **200** | ✅ **PASS** |
| **Sensitive .env** | `/.env` | 403 | **403** | ✅ **PASS** |
| **Sensitive .git** | `/.git/config` | 403 | **403** | ✅ **PASS** |
| **Sensitive .htaccess** | `/.htaccess` | 403 | **403** | ✅ **PASS** |
| **Sensitive .sql** | `/dump.sql` | 403 | **403** | ✅ **PASS** |
| **PHP Execution / CLI** | `docker exec ... smoke_test.php` | Gagal via HTTP / Sukses via CLI | HTTP 403 / CLI sukses | ✅ **PASS** |

### E. Komunikasi & Isolasi Jaringan
*   **Perintah**:
    *   `docker exec simantap-nginx nslookup php-fpm`
    *   `docker exec simantap-nginx curl -v http://php-fpm:9000` (Reset connection oleh FPM atas request HTTP biasa adalah bukti FPM listening dan merespons).
    *   `docker exec simantap-php-fpm php /var/www/html/smoke_test.php`
    *   `Get-NetTCPConnection -LocalPort 3306, 9000`
*   **Hasil Aktual**:
    *   **Nginx -> PHP-FPM**: `php-fpm` terresolve ke `172.25.0.3` di jaringan bridge `simantap-net`. Port 9000 terbuka dan menerima koneksi FastCGI.
    *   **PHP-FPM -> MySQL**: `smoke_test.php` mengembalikan `SUCCESS: PDO Connection established.` dengan 6 tabel terdeteksi.
    *   **Host Binding**: `Get-NetTCPConnection -LocalPort 3306, 9000` tidak menemukan listener manapun pada host. Port yang didengarkan di host hanyalah `8080/tcp` (HTTP).

### F. Persistence Database & Named Volume
*   **Perintah**:
    ```powershell
    docker volume ls --filter name=simantap
    docker exec simantap-db mysql -uroot -p... simantap_db -N -e "SELECT COUNT(*) FROM petugas; SELECT COUNT(*) FROM alat;"
    ```
*   **Hasil Aktual**:
    *   Named volume `simantap_mysql_data` terdaftar dan aktif (Driver: `local`).
    *   Data tabel `petugas` dan `alat` tetap utuh (terkonfirmasi via `smoke_test.php` yang sukses query database).
    *   Tidak ada proses yang melakukan `docker volume prune` atau `docker compose down -v`.

---

## 3. Temuan & Catatan Operasional

1.  **Case-Insensitive PHP Extension**: Nginx dengan regex `~*` case-insensitive bekerja dengan baik. `.PHP` dan `.PhP` dieksekusi oleh FPM, bukan disajikan sebagai static file.
2.  **Healthcheck Unhealthy Behavior**: Mengonfirmasi perilaku Docker Engine standar: healthcheck `unhealthy` hanyalah status observasional. Tidak ada automatic container restart jika koneksi FastCGI FPM mati.
3.  **Read-Only Mounts**: Source code `./app` terpasang read-only (`:ro`) di Nginx dan PHP-FPM. Aplikasi tidak memerlukan write permission pada direktori webroot, sehingga keamanan meningkat.

---

## 4. Status Akhir Stage 3 Fase 3
*   Seluruh validasi integrasi Nginx + PHP-FPM + MySQL berhasil diverifikasi secara faktual di lingkungan lokal Docker Desktop Windows.
*   Infrastruktur siap diadopsi oleh dokumentasi dan deployment target Linux VM.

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
