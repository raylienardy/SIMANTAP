# SIMANTAP — Paket Deployment Portabel (Docker Hub Release)

Sistem Manajemen Peminjaman Alat Laboratorium berbasis Web.
Paket ini siap dijalankan pada laptop lain melalui Docker Compose,
tanpa membutuhkan source code PHP di host.

## 1. Prasyarat
- Windows 10/11 dengan Docker Desktop terpasang dan berjalan.
- Koneksi internet untuk mengunduh image dasar (mysql, prometheus, dll.).

## 2. Persiapan .env
Salin `.env.example` menjadi `.env`:
```powershell
Copy-Item .env.example .env
```
Edit `.env` (Notepad atau editor lain) dan ganti semua password placeholder.
Perhatikan:
- `DOCKERHUB_USERNAME`: ganti `local` dengan username Docker Hub Anda setelah image dipublikasikan.
- `IMAGE_TAG`: versi image, default `v1.0.0`.
- Jangan menyimpan `.env` dalam version control (sudah ada di `.gitignore`).

## 3. Build image (wajib sebelum image tersedia di Docker Hub)
Karena image belum dipublikasikan, build image lokal terlebih dahulu:
```powershell
docker build -t ${env:DOCKERHUB_USERNAME}/simantap-php-fpm:${IMAGE_TAG} -t ${env:DOCKERHUB_USERNAME}/simantap-php-fpm:latest -f simantap-deploy/docker/php-fpm/Dockerfile simantap-deploy/
docker build -t ${env:DOCKERHUB_USERNAME}/simantap-nginx:${IMAGE_TAG} -t ${env:DOCKERHUB_USERNAME}/simantap-nginx:latest -f simantap-deploy/docker/nginx/Dockerfile simantap-deploy/
```

## 4. Menjalankan aplikasi
```powershell
docker compose up -d
```

## 5. URL layanan
- Aplikasi: http://localhost:28080 (port disesuaikan via `APP_PORT` di `.env`)
- Grafana: http://127.0.0.1:23000 (hanya bind localhost, port via `GRAFANA_PORT`)
- Prometheus: container-internal (port tidak dipublikasikan ke host)

## 6. Kredensial demo
- Aplikasi: `admin` / `password` (bcrypt hash, diinisialisasi saat database pertama kali dibuat)
- Grafana: `admin` / password dari `GF_SECURITY_ADMIN_PASSWORD` di `.env`

## 7. Memeriksa status dan logs
```powershell
docker compose ps
docker compose logs -f
docker compose logs -f db php-fpm nginx
```

## 8. Menghentikan dan menjalankan kembali
```powershell
docker compose down        # menghentikan, data volume TETAP aman
docker compose up -d       # menjalankan kembali
```
**Jangan** gunakan `docker compose down -v` — itu akan menghapus seluruh data database.

## 9. Memperbarui image
```powershell
docker compose pull        # setelah image dipublikasikan ke Docker Hub
docker compose up -d
```
Untuk build ulang lokal, ulangi langkah pada bagian 3 lalu `docker compose up -d`.

## 10. Backup dan restore database
Backup (menghasilkan `backup.sql` di folder saat ini):
```powershell
$rootPass = (Get-Content .env | Where-Object { $_ -like 'MYSQL_ROOT_PASSWORD=*' } | Select-Object -First 1).Split('=',2)[1]
docker compose exec -T db mysqldump -u root -p"$rootPass" --databases simantap_db > backup.sql
```
Restore:
```powershell
$rootPass = (Get-Content .env | Where-Object { $_ -like 'MYSQL_ROOT_PASSWORD=*' } | Select-Object -First 1).Split('=',2)[1]
Get-Content backup.sql -Raw | docker compose exec -T db mysql -u root -p"$rootPass" simantap_db
```

## 11. Troubleshooting
- Port 28080/23000 sudah digunakan? Ubah `APP_PORT` / `GRAFANA_PORT` di `.env`.
- Container tidak sehat? `docker compose logs <nama-service>`.
- Grafana tidak muncul? Pastikan bind `127.0.0.1` dan port sesuai `.env`.
- Aplikasi error 500? Periksa `docker compose logs php-fpm` dan pastikan `DB_*` di `.env` benar.
- cAdvisor memerlukan akses Docker Socket (`/var/run/docker.sock`). Ini berisiko keamanan karena cAdvisor dapat mengakses semua container pada host. Untuk produksi, pertimbangkan untuk menghapus cAdvisor dari paket deployment.

## 12. Keamanan
- Tidak ada `.env`, password, atau secret dalam image.
- Database MySQL tidak diekspos ke jaringan publik host.
- Grafana hanya bind ke `127.0.0.1`.
- Endpoint debug (`/smoke_test.php`) diblokir (403) oleh Nginx.
- Akun MySQL Exporter memiliki privilege minimum (PROCESS, REPLICATION CLIENT, SELECT).
