# Architecture Decision Record (ADR)

## ADR 001: Monolithic Apache-PHP Container
- **Status**: Accepted (Current Implementation).
- **Context**: Project started as a simple, integrated Apache-PHP environment for simplicity and academic use.
- **Decision**: Initial monolithic approach (Apache + PHP in one container).
- **Consequence**: Tight coupling, limitation in individual service scaling.

## ADR 002: Internal Network Isolation
- **Status**: Accepted.
- **Context**: Database traffic must not be accessible from the host.
- **Decision**: Use Docker Bridge Network `simantap-net` and do not expose port 3306 on the host.
- **Consequence**: Improved service isolation; DB only accessible via internal hostname `db`.

## ADR 003: MySQL Healthcheck & Dependency
- **Status**: Accepted.
- **Context**: Web service must not start until the database is ready for queries.
- **Decision**: Use `mysqladmin ping` for healthchecks and `depends_on` with `service_healthy`.
- **Consequence**: This enforces initialization **startup order** but does not provide runtime High Availability or auto-restart during runtime failures.

## ADR 004: Backup Strategy
- **Status**: Accepted (pending production validation).
- **Context**: Data protection and disaster recovery requirements; backup scripts extract credentials from container environment.
- **Decision**: Scripted `mysqldump` using container environment variables for credentials, with output directed to the host.
- **Consequence**: Backup mechanism avoids hardcoding credentials in scripts, but this does not constitute production-grade secret management; Docker container environment variables remain accessible to any process with Docker runtime privileges, and dedicated secret stores (e.g., Swarm/Kubernetes secrets) should be evaluated before production deployment.

## ADR 005: Decoupled Services (Nginx + PHP-FPM)
- **Status**: Accepted.
- **Context**: Decouple web server from PHP runtime for better resource allocation, security, and independent scaling.
- **Decision**: 
  - Use `nginx:alpine` as web server.
  - Use `php:8.2-fpm` as PHP runtime.
  - Mount application code `./app` as read-only to both containers.
- **Consequence**: Added complexity in inter-container communication (FastCGI:9000); requires shared network `simantap-net`. Improved security by using `try_files $uri =404` and denying sensitive file access at the Nginx level.

## ADR 006: Healthcheck Implementation for Decoupled Stack
- **Status**: Accepted.
- **Context**: Each service needs to be health-checked independently.
- **Decision**: 
  - **MySQL**: `mysqladmin ping` (unchanged).
  - **Nginx**: HTTP local check to `/nginx-health`.
  - **PHP-FPM**: Custom FastCGI probe (`probe.php`) that executes real PHP script via port 9000.
- **Consequence**: Health checks prove the functionality of the entire chain (Nginx can answer HTTP, FPM can execute PHP).
- **Operational Finding (Verified in Fase 3)**: `unhealthy` status is observational only. It does not trigger automatic Docker Compose restart of a stopped/running container. No HA claim can be made solely from `HEALTHCHECK` + `restart: unless-stopped`.
- **Restart Policy Clarification (Verified in Fase 3 Follow-up)**: `restart: unless-stopped` **DOES restart** a container when its main process crashes internally (e.g., `kill 1` inside the container; observed `RestartCount` 0 -> 2). It **DOES NOT restart** after an explicit `docker stop` or `docker kill`, because those are treated as intentional manual stops by the Docker daemon. The earlier `docker kill` result (`RestartCount=0`) was therefore **not valid evidence** of a failed restart policy.

## ADR 009: Deny Direct HTTP Access to Internal Source Directories
- **Status**: Accepted.
- **Context**: Audit found `/config/database.php`, `/controllers/*.php`, `/models/*.php` accessible via HTTP (HTTP 200, executed by PHP-FPM, no source leak but not required).
- **Decision**: Add `location ^~ /config/`, `/controllers/`, `/models/`, `/views/` blocks with `deny all` in Nginx. `^~` prefix takes precedence over the `\.php$` regex so internal PHP files are never routed to FPM via HTTP.
- **Consequence**: Direct HTTP access to internal directories now returns HTTP 403. PHP `include`/`require` still work because they are filesystem operations inside PHP-FPM, unaffected by Nginx HTTP rules. Public endpoints (`/index.php`, `/health.php`, `/smoke_test.php`) remain functional. No application source code was modified.

## ADR 007: Resource Constraints and Worker Limits (Estimate)
- **Status**: Accepted.
- **Context**: Prevent resource exhaustion for each decoupled service.
- **Decision**: 
  - **Nginx**: 0.25 CPU / 64M RAM.
  - **PHP-FPM**: 0.50 CPU / 384M RAM.
  - **MySQL**: 1.00 CPU / 1024M RAM.
  - **FPM Workers**: Set `pm.max_children = 3` with `memory_limit = 64M` to fit within 384M limit (arithmetic estimate: 3x64M + master overhead = ~210M < 384M).
- **Consequence**: Conservative limits until full-load testing can be performed. Light-load validation (180 requests) showed memory usage far below limits with no OOM.

## ADR 010: Authentication & Session Hardening
- **Status**: Accepted.
- **Context**: Audit found session configuration missing (no `cookie_secure`, `cookie_httponly`, `samesite`, `use_strict_mode`), logout via GET, no CSRF on login/logout, no idle timeout, no rate limiting, no protection against brute-force.
- **Decision**:
  - Harden session before `session_start()`: `use_strict_mode`, `cookie_httponly`, `cookie_samesite=Lax`, `cookie_secure` via `APP_SECURE_COOKIE` env var.
  - CSRF protection on login POST and logout POST.
  - Idle timeout 30 minutes with `last_activity` tracking.
  - Rate limiting via MySQL table `login_attempts`: 5 failed per username, 20 per IP per 15 minutes.
  - Generic error messages for all auth failures.
  - `APP_SECURE_COOKIE=false` for HTTP dev, `true` for HTTPS prod.
- **Consequence**: Login/logout flows require POST + CSRF. Session cookie attributes configurable per environment. Rate limiting persists across sessions (DB-backed). No data loss; existing accounts remain intact.
