# Project Architecture

## 1. Current Architecture (Decoupled Services)
Currently, the application uses decoupled services: Nginx as web server, PHP-FPM as runtime, and MySQL.

### Component Diagram
```mermaid
graph TD
    User([User]) -- HTTP:18080 --> Nginx[simantap-nginx: Nginx]
    Nginx -- FastCGI:9000 --> PHP[simantap-php-fpm: PHP-FPM 8.2]
    PHP -- Internal TCP:3306 --> DB[(simantap-db: MySQL 8.0)]
    
    subgraph "Docker Network (simantap-net)"
        Nginx
        PHP
        DB
    end
    
    subgraph "Persistence"
        DB --- Vol[(mysql_data volume)]
    end
```

### Technical Details
- **Nginx** (`simantap-nginx`): melayani file statis, routing aplikasi, dan meneruskan permintaan `.php` ke PHP-FPM melalui protokol FastCGI ke `php-fpm:9000`. Mendokumentasikan endpoint `/nginx-health` untuk healthcheck HTTP lokal (dilayani langsung oleh Nginx, bukan PHP).
- **PHP-FPM** (`simantap-php-fpm`): mengeksekusi skrip PHP dan berkomunikasi ke MySQL menggunakan hostname `db` pada jaringan bridge internal.
- **Shared Volume**: `./app` di-mount ke Nginx dan PHP-FPM di `/var/www/html` secara **read-only**. Source code aplikasi tidak memerlukan izin tulis (teraudit dari struktur aplikasi). PHP session disimpan ke `/tmp` di dalam container PHP-FPM.
- **Isolation**:
  - Port HTTP host `8080` dipublikasikan untuk Nginx saja.
  - FastCGI port `9000` hanya dapat diakses internal (Nginx -> PHP-FPM).
  - Port 3306 tidak dipublikasikan ke host.

### Infrastructure Policies
- **Resource Limits** (terpisah per layanan — semua nilai masih ESTIMATE, divalidasi pada beban ringan akademik dengan `docker inspect` dan `docker stats`):
  - Nginx: 0.25 CPU / 64 MB
  - PHP-FPM: 0.50 CPU / 384 MB (`pm.max_children=3`, `memory_limit=64M`)
  - MySQL: 1.00 CPU / 1024 MB (sesuai Stage 2)
- **Log Management**: Standar `json-file` dengan rotasi 10MB x 3 file.
- **Security**: Environment variables untuk semua secret; `.env` tidak pernah di-commit. Konfigurasi database tidak ada di Dockerfile maupun konfigurasi Nginx. File `.env`, `.git`, `.htaccess`, `*.bak`, `*.sql` dan variasi lain denied oleh Nginx (HTTP 403).

### Fase 3 Validation Result
Semua pengujian Fase 3 diverifikasi dan tercatat di `docs/testing.md`:
- Audit keamanan: file sensitif ditolak (HTTP 403), source PHP tidak bocor sebagai plaintext, ekstensi `.PHP`/.`PhP` dieksekusi oleh FPM.
- Resource limit: `docker inspect` konfirmasi limit dipasang sesuai `docker-compose.yml`; `docker stats` menunjukkan penggunaan jauh di bawah limit (OOMKilled=false).
- Load test: 180 request (10/50/120) ke `/smoke_test.php` semua HTTP 200, 0 gagal.
- Healthcheck recovery: PHP-FPM transisi `healthy` -> `unhealthy` -> `healthy` terverifikasi (status unhealthy tidak otomatis memicu Compose restart).
- Isolasi: port 3306 dan 9000 tidak tersedia pada host; hanya port 8080 yang dipublikasikan.

---

## 3. Migration & Rollback

### Migrasi (Stage 3)
Perubahan dari Apache monolitik ke tiga layanan:
- **Arsitektur Sebelumnya**: Container tunggal `simantap-web` menjalankan Apache + PHP + mod_php, port `8080`.
- **Arsitektur Saat Ini**: Tiga container (`simantap-nginx`, `simantap-php-fpm`, `simantap-db`).
- **Dokumen Rollback**: `docker-compose.baseline.yml` menyimpan definisi awal Apache (dengan port 8080 dan service `web`).

### Prosedur Rollback (Apache) — Diuji dan Berhasil
Jika migrasi ke Nginx + PHP-FPM gagal atau bermasalah:
1. Matikan stack baru (melepas port 8080):
   ```bash
   docker compose stop nginx php-fpm
   ```
2. Jalankan container Apache:
   ```bash
   docker compose -f docker-compose.baseline.yml up -d web
   ```
3. Verifikasi: `docker compose ps` harus menampilkan `simantap-nginx` Up dengan `0.0.0.0:18080->80/tcp`.
4. Volume `mysql_data` tidak akan terhapus karena tidak ada `docker compose down -v`.

---
- **Resource Limits**: Configured in `docker-compose.yml` to prevent resource exhaustion.
- **Log Management**: Standardized on `json-file` driver with rotation (10MB x 3 files) to ensure disk stability.
- **Security**: Environment variables used for all secrets; `.env` never committed.
