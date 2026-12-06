# SIMANTAP Operational Runbook (Windows PowerShell)

Dokumen ini berisi prosedur operasional pada lingkungan pengembangan **Windows 11 + PowerShell 5.1 + Docker Desktop**. Perintah ditulis agar kompatibel dengan PowerShell (hindari `grep`, `ss`, atau sintaks bash).

---

## 1. Pemeriksaan Status

```powershell
# Status container dan healthcheck
docker compose ps
docker inspect --format='{{json .State.Health.Status}}' simantap-db

# Endpoint kesehatan HTTP (gunakan curl.exe, bukan alias curl PowerShell)
curl.exe -i http://localhost:18080/health.php
```

Harapan: `simantap-db` = `healthy`, `simantap-web` = `Up`, endpoint mengembalikan `200 OK`.

## 2. Monitoring Resource

```powershell
# Konsumsi aktual (dinamis)
docker stats --no-stream

# Batas yang benar-benar diterapkan (konfigurasi)
docker inspect simantap-web --format='Memory={{.HostConfig.Memory}} NanoCpus={{.HostConfig.NanoCpus}}'
docker inspect simantap-db  --format='Memory={{.HostConfig.Memory}} NanoCpus={{.HostConfig.NanoCpus}}'
```

Catatan: `docker stats` hanya menunjukkan konsumsi, **bukan bukti** limit diterapkan. Gunakan `docker inspect`.

## 3. Log (Observability)

```powershell
# Log gabungan (rotasi aktif: 3 file × 10MB per service)
docker compose logs -f --tail=50

# Log per service — gunakan NAMA SERVICE ("db"/"web"), bukan nama container
docker compose logs -f db
docker compose logs -f web
```

## 4. Smoke Test Konektivitas PHP → MySQL

```powershell
docker exec simantap-web php /var/www/html/smoke_test.php
```

Harapan: `SUCCESS: PDO Connection established.` dan daftar 6 tabel.

## 5. Troubleshooting Umum

| Gejala | Pemeriksaan | Tindakan |
| :--- | :--- | :--- |
| Web tidak bisa diakses di :18080 | `docker compose ps` | Pastikan `simantap-nginx` berstatus `Up`; cek konflik port di host. |
| `db` berstatus `unhealthy` | `docker compose logs db` | Cek log MySQL; pastikan `.env` berisi kredensial yang konsisten. |
| PDO gagal konek | Jalankan smoke test §4 | Pastikan `DB_HOST=db` dan container berada di network `simantap-net`. |
| Container `exited` | `docker inspect simantap-db --format='{{.State.ExitCode}}'` | Lihat §6 restart manual. |

Catatan penting:
- Status `unhealthy` **tidak** membuktikan container otomatis dipulihkan. Docker standalone tidak me-restart container karena status health.
- Restart manual (di bawah) **bukan** bukti restart policy otomatis. Bukti restart policy harus berasal dari pengujian crash terkendali (lihat `docs/testing.md`).

## 6. Restart Manual

```powershell
# Mulai ulang satu container
docker start simantap-db

# Recreate seluruh service tanpa menghapus volume
docker compose up -d
```

## 7. Backup Database (PowerShell)

```powershell
powershell.exe -ExecutionPolicy Bypass -File scripts/backup.ps1
```

- Skrip mengambil kredensial dari environment container (`docker inspect`), bukan environment host.
- Backup tersimpan di folder `backups/`.
- Verifikasi cepat: pastikan file berukuran wajar dan memuat `CREATE TABLE` (skrip memeriksanya).
- **Batasan**: verifikasi integritas data penuh (perbandingan row count / checksum) **belum dilakukan** (lihat `docs/testing.md`).

## 8. Restore (Database Uji)

```powershell
powershell.exe -ExecutionPolicy Bypass -File scripts/restore.ps1
```

- Restore dilakukan ke database **uji** `simantap_restore_test`, tidak menimpa `simantap_db`.
- Skrip memverifikasi jumlah tabel hasil restore (6 tabel).
- **Batasan**: verifikasi integritas data penuh (row count / checksum per tabel) masih **NOT VERIFIED**.
- Setelah verifikasi, database uji dapat dihapus manual (opsional).

## 9. Uji Persistence Named Volume

```powershell
powershell.exe -ExecutionPolicy Bypass -File scripts/verify-persistence.ps1
```

- Menyisipkan baris penanda, menjalankan `docker compose down` (tanpa `-v`), lalu `up -d`.
- **Peringatan**: jangan pernah memakai `docker compose down -v` pada data yang belum dibackup.

## 10. Peringatan Operasional

- `docker compose down` menghapus container & network, tetapi **mempertahankan** named volume `mysql_data`.
- `docker compose down -v` **menghapus** volume `mysql_data` beserta seluruh data.
- Backup terverifikasi wajib ada sebelum tindakan destruktif apa pun.
