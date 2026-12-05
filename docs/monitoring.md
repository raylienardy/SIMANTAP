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
- **Prometheus tidak dipublikasikan ke host**: Service `prometheus` di `docker-compose.yml` **tidak memiliki blok `ports:`**, sehingga port 9090 hanya dapat diakses dari dalam network `monitoring-net` (mis. datasource Grafana `http://prometheus:9090`). Jangan menyebut `http://localhost:9090` sebagai endpoint yang dapat diakses langsung dari browser host. Akses manual dari host tanpa mengubah konfigurasi: `docker exec simantap-prometheus wget -qO- http://localhost:9090/api/v1/targets`.
- **Risiko Docker socket cAdvisor**: Service `cadvisor` memount `/var/run/docker.sock` dengan flag `:ro`. Flag `:ro` pada socket **tidak membatasi operasi API Docker** — container yang terkompromi tetap dapat mengirim permintaan API ke Docker daemon (dampak setara root pada host). Mount ini dipertahankan karena dibutuhkan untuk pengumpulan metrik container; risiko diterima (*accepted risk*) untuk lingkungan akademik dan tidak boleh digunakan sebagai pola keamanan produksi.
- **Restart policy bukan high availability**: `restart: unless-stopped` memberikan *automatic recovery* (container dijalankan ulang saat proses internal crash), **bukan** high availability. Tidak ada replica, failover, atau orkestrasi multi-node (lihat `docs/decisions.md`).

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

## 7. Hasil Verifikasi Terkini & Keterbatasan Label cAdvisor (Docker Desktop)

Hasil BUILD terakhir menunjukkan bahwa pada Docker Desktop (Engine 29.9.1, storage overlayfs, driver `io.containerd.snapshotter.v1`), cAdvisor versi custom commit `ddc2d54` dapat berjalan stabil dan mengekspor metrik per-container. Pada titik ini, **label `name` tidak tersedia** pada series `container_cpu_usage_seconds_total`, `container_memory_working_set_bytes`, dan `container_spec_memory_limit_bytes`. Label yang tersedia pada environment ini adalah: `id`, `cpu` (hanya bernilai `total` pada environment ini), `instance`, dan `job`.

Penyebab logisnya (telah diverifikasi): registrasi Docker container factory pada cAdvisor gagal karena socket containerd (`/run/containerd/containerd.sock`) tidak dapat dial (mencari `failed to identify the read-write layer ID` pada 0.49.1 dan `unable to create containerd client` pada custom commit). Akibatnya cAdvisor jatuh ke *raw factory*, sehingga series hanya membawa label `id`.

Disebabkan itu, dashboard Grafana dan alert Prometheus menggunakan pendekatan berbasis **ID container** sebagai berikut.

### A. Query PromQL Final (berbasis ID)

Daftar prefiks ID SIMANTAP (sudah diverifikasi via `docker ps`):

- nginx: `7850a7812f33`
- php-fpm: `74a81f008472`
- db: `81a198c1849c`
- prometheus: `77ef041eb2ee`
- grafana: `e2fdd186f4d8`
- cadvisor: `433fc0d63144`
- node-exporter: `2b9517b81eb4`
- mysql-exporter: `21772aeb4d6e`

Selector:

```promql
id=~"/docker/(7850a7812f33|74a81f008472|81a198c1849c|77ef041eb2ee|e2fdd186f4d8|433fc0d63144|2b9517b81eb4|21772aeb4d6e)[a-f0-9]*"
```

Container CPU usage per core:

```promql
sum by (id) (
  rate(container_cpu_usage_seconds_total{id=~"/docker/(7850a7812f33|74a81f008472|81a198c1849c|77ef041eb2ee|e2fdd186f4d8|433fc0d63144|2b9517b81eb4|21772aeb4d6e)[a-f0-9]*"}[5m])
) * 100
```

Container CPU usage host capacity:

```promql
(
  sum by (id) (
    rate(container_cpu_usage_seconds_total{id=~"/docker/(7850a7812f33|74a81f008472|81a198c1849c|77ef041eb2ee|e2fdd186f4d8|433fc0d63144|2b9517b81eb4|21772aeb4d6e)[a-f0-9]*"}[5m])
  )
  /
  scalar(count(node_cpu_seconds_total{mode="idle"}))
) * 100
```

Container RAM usage (% limit):

```promql
(
  sum by (id) (
    container_memory_working_set_bytes{id=~"/docker/(7850a7812f33|74a81f008472|81a198c1849c|77ef041eb2ee|e2fdd186f4d8|433fc0d63144|2b9517b81eb4|21772aeb4d6e)[a-f0-9]*"}
  )
  /
  on (id) group_left()
  (
    max by (id) (
      container_spec_memory_limit_bytes{id=~"/docker/(7850a7812f33|74a81f008472|81a198c1849c|77ef041eb2ee|e2fdd186f4d8|433fc0d63144|2b9517b81eb4|21772aeb4d6e)[a-f0-9]*"} > 0
    )
    < scalar(node_memory_MemTotal_bytes)
  )
) * 100
```

### B. Metode agregasi

- CPU: `sum by (id)` pada rate container CPU.
- RAM: `sum by (id)` atas working set dan `max by (id)` atas memory limit (bagi `on (id) group_left()`).
- Satuan RAM: persen (%) terhadap `container_spec_memory_limit_bytes`.
- Filter `> 0` dan `< scalar(node_memory_MemTotal_bytes)` mencegah pembagian nol / limit tak-terhingga.

### C. Keterbatasan

- Identitas `id` dapat berubah ketika container dibuat ulang. Dashboard dan alert harus diperbarui jika ID berubah.
- Keterangan container pada legend saat ini menggunakan `{{id}}`.
- Tidak tersedia label nama layanan secara otomatis pada environment ini.

## 8. Referensi
- Arsitektur aktual & target: `docs/architecture.md`
- Tahapan: `docs/roadmap.md` (Tahap 4 & 5)
