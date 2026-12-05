# SIMANTAP - Project Context

## 1. Project Overview
**SIMANTAP** (Sistem Manajemen Peminjaman Alat Laboratorium Berbasis Web) is a laboratory equipment lending management system developed as a workload for a **Cloud Computing** academic project.

The primary goal is to demonstrate infrastructure capabilities such as containerization, orchestration, persistence, observability, and disaster recovery.

## 2. Technology Stack
- **Web Server**: Nginx (dedicated container)
- **Application Runtime**: PHP-FPM 8.2 (dedicated container)
- **Database**: MySQL 8.0
- **Orchestration**: Docker Compose v2
- **Infrastructure**: Docker Engine
- **OS Environment**: Development on Windows 11 (PowerShell/Docker Desktop), Target on Ubuntu Server.

## 3. Current Implementation Status (Stage 3 Fase 3: Validasi Integrasi Nginx + PHP-FPM)
Stage 3 status: **Fase 1, Fase 2 & Fase 3 COMPLETED — REVIEW PENDING**.

### Verified Features (PASSED — Fase 1, Fase 2 & Fase 3):
- **Architecture Migration**: Apache monolith (`simantap-web`) successfully split into `simantap-nginx` and `simantap-php-fpm`.
- **PHP-FPM Image**: Custom image built with `pdo_mysql`, pool config (`pm=dynamic`, `max_children=3`), and custom FastCGI runtime healthcheck probe (`healthcheck/probe.php`).
- **FastCGI Healthcheck**: Validated to exit 0 when FPM is healthy (executes real PHP script) and exit 1 when FPM is unavailable. Image `HEALTHCHECK` directive uses this probe.
- **Nginx Security**: `try_files $uri =404` prevents execution of non-existent PHP files. Deny rules prevent access to `.env`, `.git`, `.htaccess`, backup files, and configuration dumps. PHP source code is never served as plaintext.
- **FastCGI Communication**: Nginx proxies PHP requests to `php-fpm:9000` via `fastcgi_pass`. `SCRIPT_FILENAME` correctly resolved.
- **Read-Only Mounts**: `./app` mounted with `:ro` to both Nginx and PHP-FPM (no application writes required).
- **Resource Limits**: 
  - `simantap-nginx`: 0.25 CPU / 64 MB RAM (actual idle usage: ~17 MB).
  - `simantap-php-fpm`: 0.50 CPU / 384 MB RAM (actual idle usage: ~22 MB).
  - `simantap-db`: 1.00 CPU / 1024 MB RAM (actual idle usage: ~365 MB).
- **Network Isolation**: Port 8080 published by Nginx only. FastCGI (9000) and MySQL (3306) are strictly internal.
- **Persistence**: Named volume `simantap_mysql_data` survived `docker restart simantap-db` without data loss.
- **Rollback**: Apache baseline (`docker-compose.baseline.yml`) verified; can be restored via `docker compose -f docker-compose.baseline.yml up -d web` after stopping Nginx/PHP-FPM.
- **Load Testing**: 180 requests (10 + 50 + 120 sequential) to `smoke_test.php` all returned HTTP 200; 0 failures; no OOM/restart.
- **Healthcheck Recovery**: PHP-FPM transition from `healthy` -> `unhealthy` (on stop) -> `healthy` (on start) verified. Note: `unhealthy` status does NOT trigger automatic Docker Compose restart (observational only).
- **Restart Policy Validation**: `restart: unless-stopped` validated for internal process crash (container `RestartCount` increased from 0 to 2 after `kill 1` on main process). Previous `docker kill` test was invalid because `docker kill`/`docker stop` is treated as manual stop by Docker and does not trigger restart policy. **No restart policy bug exists.**
- **Nginx Internal Directory Denial**: Added `location ^~ /config/`, `/controllers/`, `/models/`, `/views/` deny-all blocks to Nginx config (`docker/nginx/conf.d/default.conf`). PHP internal file reads via `include`/`require` remain unaffected because they use filesystem operations inside PHP-FPM, not HTTP requests through Nginx. Legacy endpoints (`/health.php`, `/smoke_test.php`, `/index.php`, `/nginx-health`) continue to work.

### Operational Finding (Informational)
- **Healthcheck unhealthy behavior**: Confirmed standard Docker Engine behavior — healthcheck `unhealthy` status is purely observational and does not cause Docker Compose to auto-restart a running/stopped container. No HA claims should be made based solely on healthcheck + `restart: unless-stopped`.

## 4. Target Architecture (Now Current)
The project now runs on a decoupled architecture:
- **Web Server**: Nginx (container `simantap-nginx`).
- **Application**: PHP-FPM (container `simantap-php-fpm`).
- **Monitoring**: Prometheus + Grafana stack (planned for Stage 4).
  - **Metrics**: cAdvisor (containers), Node Exporter (host), MySQL Exporter (DB).

## 5. Directory Structure
- `app/`: PHP Application source code.
- `database/`: SQL initialization scripts.
- `docker/`: Dockerfiles for service images.
- `docs/`: Technical documentation and guides.
- `scripts/`: Operational PowerShell scripts (Backup, Restore, Verification).

## 6. Guidelines for AI Agents
- **Context First**: Always read this file (`PROJECT_CONTEXT.md`) and `AGENTS.md` before starting work.
- **Single Source of Truth**: Use `docs/roadmap.md` to track progress and `docs/testing.md` for factual test results.
- **Don't Assume**: Verify runtime status before claiming a task is successful.
- **No Secrets**: Never commit `.env` files or hardcoded credentials.
- **Focus**: Prioritize infrastructure reliability and Cloud Computing concepts over PHP business logic.
