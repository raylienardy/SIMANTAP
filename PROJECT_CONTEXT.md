# SIMANTAP - Project Context

## 1. Project Overview
**SIMANTAP** (Sistem Manajemen Peminjaman Alat Laboratorium Berbasis Web) is a laboratory equipment lending management system developed as a workload for a **Cloud Computing** academic project.

The primary goal is to demonstrate infrastructure capabilities such as containerization, orchestration, persistence, observability, and disaster recovery.

## 2. Technology Stack
- **Web Server**: Apache (running PHP 8.2)
- **Database**: MySQL 8.0
- **Orchestration**: Docker Compose v2
- **Infrastructure**: Docker Engine
- **OS Environment**: Development on Windows 11 (PowerShell/Docker Desktop), Target on Ubuntu Server.

## 3. Current Implementation Status (Stage 2: Reliability & Operations)
Stage 2 status: **PARTIALLY COMPLETED — FINAL VALIDATION PENDING**.

### Verified Features (PASSED):
- **Resource Management**: CPU and Memory limits applied via Docker Compose.
  - `web`: 512MB RAM, 0.5 CPU
  - `db`: 1024MB RAM, 1.0 CPU
- **Observability**: Log rotation configured (`json-file`, max-size 10MB, max-file 3 per service); HTTP `/health.php` endpoint available.
- **Networking**: Custom bridge network `simantap-net`; Port 3306 isolated from host.
- **Persistence**: Named volume `mysql_data` verified to persist after container removal.
- **Disaster Recovery**: Automated backup/restore scripts (`mysqldump`) verified using test databases.
- **Connectivity**: Internal PHP-PDO connectivity smoke test verified.

### Pending/Failed Issues (NOT VERIFIED):
- **Restart Policy**: A SIGKILL test on Docker Desktop Windows previously resulted in container status `exited` with `RestartCount=0`. Docker Engine was subsequently unavailable in the local environment. Root cause is not yet confirmed.
- **Healthcheck Recovery**: Transition from `unhealthy` back to `healthy` has not been fully verified during container recovery on target infrastructure.

## 4. Proposed Target Architecture
Based on instructor feedback, the project aims to transition to a more decoupled architecture:
- **Web Server**: Nginx (dedicated container).
- **Application**: PHP-FPM (dedicated container).
- **Monitoring**: Prometheus + Grafana stack.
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
