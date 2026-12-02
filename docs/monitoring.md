# Monitoring & Observability Design (Rencana — Belum Diimplementasi)

> **Status**: **PLANNED** (Tahap 4). Belum ada komponen monitoring yang dijalankan di repository ini.

## 1. Konsep Dasar (Pembedaan Wajib)

| Konsep | Fungsi | Implementasi saat ini |
| :--- | :--- | :--- |
| **Metrics** | Nilai numerik berkelanjutan dari waktu ke waktu (time-series), mis. CPU, memori, jumlah koneksi DB. | Belum ada (hanya `docker stats` manual). |
| **Logs** | Catatan peristiwa teks (event log Apache, MySQL error, output container). | Sudah ada: Docker driver `json-file` dengan rotasi 10MB × 3 file per service (`docker compose logs`). |
| **Healthchecks** | Pemeriksaan biner (sehat/tidak) terhadap satu service. | Sudah ada: `mysqladmin ping` pada service `db`. **Ini bukan monitoring** — tidak menyimpan data historis. |
| **Alerts** | Notifikasi saat metrik melewati ambang batas. | Belum ada (direncanakan, lihat §5). |

Prometheus **tidak** menggantikan healthcheck Docker; keduanya saling melengkapi.

## 2. Arsitektur Monitoring yang Dirancang

```mermaid
graph TD
    subgraph "Target Scrape"
        NodeExp[Node Exporter]
        Cadvisor[cAdvisor]
        MySQLExp[MySQL Exporter]
        NginxExp[Nginx Exporter - opsional]
        PHPFpmExp[PHP-FPM Exporter - opsional]
    end

    NodeExp --> Prometheus[Prometheus]
    Cadvisor --> Prometheus
    MySQLExp --> Prometheus
    NginxExp -.-> Prometheus
    PHPFpmExp -.-> Prometheus

    Prometheus --> Grafana[Grafana Dashboard]
```

## 3. Fungsi Setiap Komponen

| Komponen | Fungsi | Status |
| :--- | :--- | :--- |
| **Prometheus** | Mengumpulkan (scrape) dan menyimpan metrik time-series. | PLANNED |
| **Grafana** | Memvisualisasikan metrik dari Prometheus (dashboard, panel, grafik). | PLANNED |
| **Node Exporter** | Mengekspos metrik **host Linux** (CPU, RAM, disk, jaringan). Di Docker Desktop Windows, metrik host tidak mewakili host VM produksi. | PLANNED |
| **cAdvisor** | Mengekspos metrik **container** (CPU/RAM per container, I/O). | PLANNED |
| **MySQL Exporter** | Mengekspos metrik **MySQL** (koneksi aktif, query, ukuran database, status InnoDB). | PLANNED |
| **Nginx Exporter** | Opsional — hanya relevan setelah Tahap 3 (Nginx diimplementasikan). | OPSIONAL |
| **PHP-FPM Exporter** | Opsional — hanya relevan setelah Tahap 3 (PHP-FPM diimplementasikan). | OPSIONAL |

Catatan: `mysqldump` adalah alat **backup**, bukan monitoring (lihat `docs/deployment.md` §7).

## 4. Target Scrape & Storage

- **Scrape target**: endpoint `/metrics` dari masing-masing exporter, berada di dalam network `simantap-net` (isolasi internal).
- **Persistence**: Named volume untuk data Prometheus (time-series) dan provisioning dashboard Grafana.
- **Retention**: Direncanakan ~15 hari (disesuaikan dengan kapasitas disk VM).
- **Resource**: Direncanakan batas CPU/RAM sendiri untuk Prometheus & Grafana agar tidak mengganggu service utama.
- **Keamanan**: Dashboard Grafana tidak diekspos ke publik tanpa autentikasi; port hanya dibuka via firewall pada akses admin.

## 5. Alerts (Rencana, Bukan Implementasi)

Kandidat alert yang relevan untuk demonstrasi akademik:

| Alert | Sumber Metrik | Ambang (usulan) |
| :--- | :--- | :--- |
| Container down | `up == 0` (Prometheus) | selama 1 menit |
| CPU container tinggi | cAdvisor | > 80% selama 5 menit |
| Memori container tinggi | cAdvisor | > 85% selama 5 menit |
| Koneksi DB mendekati limit | MySQL Exporter | > 80% dari `max_connections` |
| Disk host hampir penuh | Node Exporter | > 85% |

Belum ditentukan kanal notifikasi (email/Slack) — perlu keputusan dosen.

## 6. Rencana Pengujian (Belum Dijalankan)

1. Scrape target berstatus `up == 1` di Prometheus.
2. Panel Grafana menampilkan data container (cocokkan dengan `docker stats`).
3. Restart salah satu container → metrik mencatat peristiwa.
4. Verifikasi volume Prometheus bertahan setelah `docker compose down` + `up -d`.

## 7. Referensi
- Arsitektur aktual & target: `docs/architecture.md`
- Tahapan: `docs/roadmap.md` (Tahap 4 & 5)
