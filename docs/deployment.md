# SIMANTAP — Panduan Deployment Linux VM

> **Status dokumen ini**: **DOCUMENTED, NOT DEPLOYED**.
> Belum ada deployment nyata yang dilakukan ke server eksternal. Panduan ini disusun berdasarkan konfigurasi aktual repository (lihat `PROJECT_CONTEXT.md`).

Panduan operasional deployment SIMANTAP pada **Ubuntu Server 22.04/24.04 LTS** menggunakan Docker Engine dan Docker Compose v2.

---

## 1. Persyaratan Server (VM)

| Komponen | Minimum | Rekomendasi |
| :--- | :--- | :--- |
| OS | Ubuntu Server 22.04 LTS / 24.04 LTS | Ubuntu Server 24.04 LTS |
| CPU | 1 vCPU | 2 vCPU |
| RAM | 2 GB | 4 GB (resource limits: web 512M + db 1024M) |
| Disk | 20 GB | 20 GB+ SSD |
| Software | Docker Engine 24.0+, Docker Compose v2, Git | — |

---

## 2. Instalasi Docker Engine

### Metode A: Script resmi (singkat)

```bash
sudo apt update && sudo apt install -y curl git ufw
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo usermod -aG docker $USER
# Logout dan login kembali agar keanggotaan group docker aktif
```

### Metode B: Repository resmi Docker (lebih terkontrol)

```bash
sudo apt update && sudo apt install -y ca-certificates curl gnupg lsb-release
sudo install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
sudo chmod a+r /etc/apt/keyrings/docker.gpg
echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu \
  $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | \
  sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
sudo usermod -aG docker $USER
```

---

## 3. Firewall (UFW) & Keamanan Port

Database MySQL (`3306`) **tidak pernah diekspos ke host**; hanya port web dan SSH yang dibuka:

```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp comment 'SSH'
sudo ufw allow 8080/tcp comment 'SIMANTAP Web HTTP'
sudo ufw enable
sudo ufw status verbose
```

> **Catatan Penting**: Docker memodifikasi aturan iptables secara langsung, yang dapat melewati aturan UFW untuk port yang dipublikasikan (`ports:` di Compose). Pastikan konfigurasi firewall divalidasi terhadap perilaku iptables/nftables Docker di VM target. Aturan UFW yang ditampilkan di atas **tidak** secara otomatis menjamin port yang di-publish Docker terlindungi dari akses eksternal.

---

## 4. Setup Environment Production

```bash
git clone <url-repository> /opt/simantap
cd /opt/simantap
cp .env.example .env
chmod 600 .env
```

Isi `.env` dengan kredensial produksi yang kuat. **Jangan pernah commit `.env`** (sudah dikecualikan di `.gitignore`).

---

## 5. Menjalankan Layanan

```bash
docker compose up -d --build
docker compose ps
```

Harapan: `simantap-db` berstatus `Up (healthy)`, `simantap-web` berstatus `Up`.

---

## 6. Verifikasi Deployment

### A. Isolasi Port Database
```bash
netstat -tuln | grep 3306
# Output harus kosong — port 3306 hanya terikat di dalam container.
```

### B. Endpoint Kesehatan HTTP
```bash
curl -i http://localhost:18080/health.php
# Expected: HTTP/1.1 200 OK, body: OK
```

### C. Smoke Test Koneksi Database Internal
```bash
docker exec simantap-web php /var/www/html/smoke_test.php
# Expected: SUCCESS: PDO Connection established.
```

### D. Pembatasan Resource (CPU & RAM)
```bash
docker inspect simantap-web --format='Memory: {{.HostConfig.Memory}} bytes | CPU: {{.HostConfig.NanoCpus}}'
docker inspect simantap-db --format='Memory: {{.HostConfig.Memory}} bytes | CPU: {{.HostConfig.NanoCpus}}'
docker stats --no-stream
```

---

## 7. Backup Otomatis (Crontab)

Buat `/opt/simantap/scripts/backup.sh` (script Linux, terpisah dari `scripts/backup.ps1` yang digunakan di Windows):

```bash
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/opt/simantap/backups"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="${BACKUP_DIR}/simantap_${TIMESTAMP}.sql.gz"

mkdir -p "${BACKUP_DIR}"

# Ambil kredensial dari container (jangan echo/print password)
DB_PASS=$(docker exec simantap-db printenv MYSQL_ROOT_PASSWORD | tr -d '\r')

# Jalankan mysqldump dan kompresi; tangkap status pipeline tanpa keluar sebelum cleanup
set +e

docker exec -e MYSQL_PWD="${DB_PASS}" simantap-db \
    mysqldump --no-tablespaces -h 127.0.0.1 -uroot simantap_db \
    | gzip > "${BACKUP_FILE}"

PIPE_STATUS=("${PIPESTATUS[@]}")
set -e

DUMP_STATUS=${PIPE_STATUS[0]}
GZIP_STATUS=${PIPE_STATUS[1]}

if [ "$DUMP_STATUS" -ne 0 ] || [ "$GZIP_STATUS" -ne 0 ]; then
    echo "[$(date)] Backup FAILED: mysqldump=$DUMP_STATUS gzip=$GZIP_STATUS" >&2
    rm -f "${BACKUP_FILE}"
    exit 1
fi

if ! gzip -t "${BACKUP_FILE}"; then
    echo "[$(date)] Backup FAILED: gzip archive integrity check error" >&2
    rm -f "${BACKUP_FILE}"
    exit 1
fi

if [ ! -s "${BACKUP_FILE}" ]; then
    echo "[$(date)] Backup FAILED: output file is empty" >&2
    rm -f "${BACKUP_FILE}"
    exit 1
fi

# Retain backups for 30 days
find "${BACKUP_DIR}" -type f -name "simantap_*.sql.gz" -mtime +30 -delete

echo "[$(date)] Backup completed: ${BACKUP_FILE}"
```

Jadwal cron (`crontab -e`):

```cron
# Backup harian pukul 02:00
0 2 * * * /bin/bash /opt/simantap/scripts/backup.sh >> /var/log/simantap_backup.log 2>&1
```

---

## 8. Disaster Recovery (Restore)

```bash
# 1. Dekompress backup
gunzip -c /opt/simantap/backups/simantap_20261128_020000.sql.gz > /tmp/restore.sql

# 2. Ambil password dari environment container (jangan echo/print password)
DB_PASS=$(docker exec simantap-db printenv MYSQL_ROOT_PASSWORD | tr -d '\r')

# 3. Restore
docker cp /tmp/restore.sql simantap-db:/tmp/restore.sql
docker exec -e MYSQL_PWD="${DB_PASS}" simantap-db sh -c "mysql -h 127.0.0.1 -uroot simantap_db < /tmp/restore.sql"
RESTORE_STATUS=$?
if [ "$RESTORE_STATUS" -ne 0 ]; then
    echo "Restore FAILED with exit code $RESTORE_STATUS" >&2
    exit 1
fi

# 4. Bersihkan file sementara
rm -f /tmp/restore.sql
docker exec simantap-db rm -f /tmp/restore.sql
```

Prosedur restore terverifikasi untuk **database uji** lihat `docs/operations-runbook.md`. Verifikasi integritas data penuh (row count / checksum) masih **NOT VERIFIED**.

---

## 9. Pemantauan & Log

```bash
# Log gabungan dengan rotasi aktif (json-file, 3 x 10MB)
docker compose logs -f --tail=100

# Penggunaan resource container
docker stats --no-stream
```

---

## 10. Restart & Recovery Sistem

- Jika VM reboot, container dengan `restart: unless-stopped` akan otomatis menyala kembali.
- Jika database tidak sehat, `simantap-db` berstatus `unhealthy` dan service `web` yang baru dibuat akan menunggu (dependency `service_healthy`).

---

## 11. Menghentikan Layanan

```bash
# Hentikan tanpa menghapus data
docker compose down

# PERINGATAN: 'docker compose down -v' MENGHAPUS named volume mysql_data
# (seluruh data database hilang). Hanya untuk lingkungan uji.
```

---

## 12. Catatan Target Arsitektur (Belum Diimplementasi)

- Pemisahan Nginx + PHP-FPM (Tahap 3) belum dilakukan; panduan ini mengasumsikan arsitektur aktual (Apache + PHP satu container). Lihat `docs/architecture.md`.
- Monitoring Prometheus + Grafana (Tahap 4) belum diimplementasi. Lihat `docs/monitoring.md`.
