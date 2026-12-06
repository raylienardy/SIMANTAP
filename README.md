# SIMANTAP

Sistem Manajemen Peminjaman Alat Laboratorium Berbasis Web — PHP 8.2 (Apache) + MySQL 8.0, dijalankan dengan Docker Compose.

## Persyaratan Instalasi

- Docker Engine
- Docker Compose v2

## Penyiapan Environment

Salin berkas template environment ke berkas `.env`:

```bash
cp .env.example .env
```

Lalu isi nilai berikut di `.env` dengan kredensial Anda sendiri:

| Variabel | Keterangan |
| --- | --- |
| `MYSQL_ROOT_PASSWORD` | Password user root MySQL (wajib) |
| `MYSQL_DATABASE` | Nama database, default `simantap_db` |
| `MYSQL_USER` | User aplikasi, default `app_user` |
| `MYSQL_PASSWORD` | Password user aplikasi (wajib) |

Berkas `.env` tidak boleh pernah di-commit ke Git (sudah dikecualikan di `.gitignore`). Jangan menaruh kredensial asli di repository.

## Menjalankan Aplikasi

```bash
docker compose up -d --build
```

Aplikasi dapat diakses melalui:

```
http://localhost:18080
```

## Memeriksa Status Container

```bash
docker compose ps
```

Memeriksa healthcheck MySQL (kolom `STATUS` pada `docker compose ps` harus menunjukkan `healthy`):

```bash
docker inspect --format='{{json .State.Health.Status}}' simantap-db
```

Melihat log container:

```bash
docker compose logs -f
```

## Menghentikan Container

```bash
docker compose down
```

Untuk menghentikan sekaligus menghapus data database (volume `mysql_data` ikut terhapus):

```bash
docker compose down -v
```

## Inisialisasi Database

Berkas `database/init.sql` dijalankan **hanya saat volume database pertama kali diinisialisasi** (container MySQL start pertama kali tanpa volume `mysql_data`). Perubahan pada `init.sql` setelah volume terbentuk tidak akan dieksekusi ulang; untuk menerapkannya, jalankan `docker compose down -v` lalu `docker compose up -d` (data akan hilang).

Tidak ada akun admin atau password bawaan yang dibuat oleh script init.

## Keamanan Endpoint Testing
Endpoint `app/smoke_test.php` digunakan untuk pengujian konektivitas database internal selama fase pengembangan.
- **Risiko**: Endpoint ini tidak memerlukan autentikasi dan dapat mengungkapkan metadata database (tabel, struktur koneksi).
- **Rekomendasi**: Sebelum deployment ke lingkungan produksi, endpoint ini **wajib dihapus**, dibatasi aksesnya melalui Nginx, atau dinonaktifkan sepenuhnya.
