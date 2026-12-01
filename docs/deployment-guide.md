# SIMANTAP — Deployment & Operational Guide (Linux VM / Ubuntu Server)

Panduan operasional infrastruktur Cloud Computing untuk aplikasi SIMANTAP (Sistem Manajemen Peminjaman Alat Laboratorium Berbasis Web) menggunakan **Docker Engine** dan **Docker Compose v2**.

---

## 1. Persyaratan System & Spesifikasi Minimum Server (VM)

### OS & Resources
*   **Operating System**: Ubuntu 22.04 LTS / 24.04 LTS (atau Linux distro 64-bit lainnya).
*   **CPU**: Minimal 1 vCPU (Rekomendasi: 2 vCPU).
*   **RAM**: Minimal 2 GB (Rekomendasi: 4 GB untuk alokasi resource limits 512MB web + 1024MB db).
*   **Disk**: Minimal 20 GB SSD/NVMe.

### Perangkat Lunak Wajib
*   Docker Engine 24.0+
*   Docker Compose v2 (`docker compose` plugin)
*   Git

---

## 2. Persiapan Server & Keamanan (Firewall UFW)

### A. Update System & Install Docker
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y curl git ufw

# Install Docker Engine official script
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo usermod -aG docker $USER
```
*(Logout dan login kembali agar keanggotaan group `docker` aktif)*.

### B. Konfigurasi Port & UFW Firewall
Database MySQL (`port 3306`) **secara sengaja tidak diekspos ke host** dan terisolasi dalam bridge network `simantap-net`.
Hanya port SSH dan Web yang diizinkan dari luar:

```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp comment 'SSH'
sudo ufw allow 8080/tcp comment 'SIMANTAP Web HTTP'
# sudo ufw allow 80/tcp comment 'HTTP (jika menggunakan reverse proxy)'
sudo ufw enable
sudo ufw status verbose
```

---

## 3. Clone Repository & Setup Environment Production

```bash
git clone https://github.com/user/SIMANTAP.git /opt/simantap
cd /opt/simantap

# Copy environment template
cp .env.example .env
```

Edit berkas `.env` dan gunakan password produksi yang kuat (JANGAN di-commit ke Git):

```env
MYSQL_ROOT_PASSWORD=SuperStrongRootPassword2026!
MYSQL_DATABASE=simantap_db
MYSQL_USER=app_user
MYSQL_PASSWORD=SuperStrongAppPassword2026!
```

---

## 4. Menjalankan Layanan (Deployment)

```bash
# Build image dan jalankan container secara detached
docker compose up -d --build

# Verifikasi status container dan healthcheck MySQL
docker compose ps
```

*Status container `simantap-db` HARUS berstatus `Up (healthy)`.*

---

## 5. Verifikasi Deployment & Health Check

### A. Endpoint Kesehatan HTTP (Web)
```bash
curl -i http://localhost:8080/health.php
```
*Expected Output*: `HTTP/1.1 200 OK` dan body `OK`.

### B. Connectivity Smoke Test PHP -> MySQL (Internal Network)
```bash
docker exec simantap-web php -r '
$host = getenv("DB_HOST");
$name = getenv("DB_NAME");
$user = getenv("DB_USER");
$pass = getenv("DB_PASS");
try {
    $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass);
    echo "KONEKSI OK! Database: $name\n";
} catch (PDOException $e) {
    echo "KONEKSI GAGAL: " . $e->getMessage() . "\n";
    exit(1);
}'
```

### C. Pembatasan Resource Limits (CPU & RAM)
```bash
docker inspect simantap-web --format='Memory Limit: {{.HostConfig.Memory}} bytes | CPUs: {{.HostConfig.NanoCpus}}'
docker inspect simantap-db --format='Memory Limit: {{.HostConfig.Memory}} bytes | CPUs: {{.HostConfig.NanoCpus}}'
docker stats --no-stream
```

---

## 6. Prosedur Operasional Backup & Disaster Recovery

### A. Backup Database (mysqldump via Container)
Ambil kredensial langsung dari container tanpa mengekspos environment rahasia:

```bash
# Otomatis mengambil kredensial app_user dari container
DB_USER=$(docker exec simantap-db env | grep MYSQL_USER= | cut -d= -f2)
DB_PASS=$(docker exec simantap-db env | grep MYSQL_PASSWORD= | cut -d= -f2)
DB_NAME=$(docker exec simantap-db env | grep MYSQL_DATABASE= | cut -d= -f2)

BACKUP_FILE="backup_simantap_$(date +%Y%m%d_%H%M%S).sql"

docker exec simantap-db mysqldump --no-tablespaces -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" > "$BACKUP_FILE"

echo "Backup berhasil disimpan di $BACKUP_FILE ($(du -h $BACKUP_FILE | cut -f1))"
```

### B. Restore Database (Admin Recovery)
Operasi restore ke database uji atau pemulihan bencana:

```bash
DB_ROOT_PASS=$(docker exec simantap-db env | grep MYSQL_ROOT_PASSWORD= | cut -d= -f2)

# Buat database uji terpisah untuk memverifikasi restore aman
docker exec -i simantap-db mysql -uroot -p"$DB_ROOT_PASS" -e "CREATE DATABASE IF NOT EXISTS simantap_restore_test;"
cat "$BACKUP_FILE" | docker exec -i simantap-db mysql -uroot -p"$DB_ROOT_PASS" simantap_restore_test

# Verifikasi jumlah tabel hasil restore
docker exec simantap-db mysql -uroot -p"$DB_ROOT_PASS" -e "SHOW TABLES FROM simantap_restore_test;"
```

---

## 7. Pemantauan & Observabilitas (Log Management)

* Log container dikelola oleh driver `json-file` dengan rotasi otomatis (maksimal 3 file @ 10MB):

```bash
# Melihat log gabungan real-time
docker compose logs -f --tail=100

# Melihat log khusus web / db
docker compose logs -f web
docker compose logs -f db
```

---

## 8. Menghentikan & Pemeliharaan Layanan

```bash
# Menghentikan container tanpa menghapus volume data
docker compose down

# Peringatan: JANGAN jalankan 'docker compose down -v' di server produksi
# karena akan MENGHAPUS named volume 'mysql_data' dan seluruh data database!
```
