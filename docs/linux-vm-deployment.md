# SIMANTAP — Linux VM Deployment Guide

Panduan operasional dan deployment SIMANTAP untuk lingkungan produksi / staging pada Virtual Machine berbasis Linux (Ubuntu Server 22.04 LTS / Debian 12).

---

## 1. Prerequisites System

- **OS**: Ubuntu Server 22.04 LTS atau Debian 12
- **Hardware Minimum**: 1 vCPU, 2 GB RAM, 20 GB Disk
- **Software Minimum**:
  - Docker Engine v24.0+
  - Docker Compose v2.20+
  - Git

### Instalasi Docker Engine & Docker Compose di Ubuntu Server

```bash
# Update package index & install prerequisites
sudo apt update && sudo apt install -y ca-certificates curl gnupg lsb-release

# Add Docker Official GPG key
sudo install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
sudo chmod a+r /etc/apt/keyrings/docker.gpg

# Setup repository
echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu \
  $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | \
  sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

# Install Docker Engine & Compose plugin
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

# Enable & start Docker service
sudo systemctl enable --now docker

# Add deploy user to docker group
sudo usermod -aG docker $USER
newgrp docker
```

---

## 2. Environment Setup

1. **Clone Repository**:
   ```bash
   git clone https://github.com/organization/simantap.git /opt/simantap
   cd /opt/simantap
   ```

2. **Konfigurasi Production Environment (`.env`)**:
   ```bash
   cp .env.example .env
   chmod 600 .env
   ```

3. **Ubah Kredensial Sensitif di `.env`**:
   ```env
   MYSQL_ROOT_PASSWORD=StrongRootPassword_123!
   MYSQL_DATABASE=simantap_db
   MYSQL_USER=simantap_app
   MYSQL_PASSWORD=StrongAppPassword_456!
   ```

---

## 3. Deployment Steps

1. **Build & Start Services**:
   ```bash
   docker compose up -d --build
   ```

2. **Verifikasi Status Services**:
   ```bash
   docker compose ps
   ```
   Pastikan `simantap-db` berstatus `(healthy)` dan `simantap-web` berstatus `Up`.

3. **Verifikasi Network Isolation**:
   Port MySQL `3306` **TIDAK** boleh terekspos ke host/internet:
   ```bash
   netstat -tuln | grep 3306
   # Harus menghasilkan output kosong. Port 3306 hanya diakses internal container web.
   ```

4. **Konektivitas Web App**:
   Akses aplikasi dari browser: `http://<IP_VM_LINUX>:8080/health.php` (Output: `OK`).

---

## 4. Production Operations & Maintenance

### A. Operational Commands

- **Melihat Logs System (Log Rotation Active)**:
  ```bash
  docker compose logs -f --tail=100
  ```

- **Memeriksa Resource Usage (CPUs & Memory Limits)**:
  ```bash
  docker stats --no-stream
  ```

- **Smoke Test Koneksi Database**:
  ```bash
  docker exec simantap-web php /var/www/html/smoke_test.php
  ```

### B. Automated Backup Strategy (Crontab)

Buat script backup otomatis di `/opt/simantap/scripts/backup.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/opt/simantap/backups"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="${BACKUP_DIR}/simantap_${TIMESTAMP}.sql.gz"

mkdir -p "${BACKUP_DIR}"

DB_PASS=$(docker exec simantap-db printenv MYSQL_ROOT_PASSWORD | tr -d '\r')

docker exec -e MYSQL_PWD="${DB_PASS}" simantap-db mysqldump -h 127.0.0.1 -uroot simantap_db | gzip > "${BACKUP_FILE}"

# Retain backups for 30 days
find "${BACKUP_DIR}" -type f -name "simantap_*.sql.gz" -mtime +30 -delete

echo "[$(date)] Backup completed: ${BACKUP_FILE}"
```

Pasang pada Crontab (`crontab -e`):
```cron
# Run backup daily at 02:00 AM
0 2 * * * /bin/bash /opt/simantap/scripts/backup.sh >> /var/log/simantap_backup.log 2>&1
```

### C. Disaster Recovery (Restore Procedure)

Untuk merekonstruksi database dari file backup jika terjadi insiden:

```bash
# 1. Decompress backup
gunzip -c /opt/simantap/backups/simantap_20261128_020000.sql.gz > /tmp/restore.sql

# 2. Extract DB password
DB_PASS=$(docker exec simantap-db printenv MYSQL_ROOT_PASSWORD | tr -d '\r')

# 3. Copy & execute restore into container
docker cp /tmp/restore.sql simantap-db:/tmp/restore.sql
docker exec -e MYSQL_PWD="${DB_PASS}" simantap-db sh -c "mysql -h 127.0.0.1 -uroot simantap_db < /tmp/restore.sql"

# 4. Clean up temporary files
rm -f /tmp/restore.sql
docker exec simantap-db rm -f /tmp/restore.sql

echo "Disaster recovery restore completed successfully."
```

### D. System Restart & Recovery

- Jika VM di-reboot, service akan otomatis menyala kembali karena `restart: unless-stopped`.
- Jika database mengalami gangguan sementara, healthcheck `simantap-db` akan mendeteksi dan `simantap-web` tidak akan mengirimkan traffic hingga status kembali `healthy`.
