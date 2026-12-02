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

## ADR 005: Decoupled Nginx + PHP-FPM (Proposed)
- **Status**: Proposed.
- **Context**: Dosen feedback on service separation.
- **Decision**: Plan to migrate to Nginx (web server) + PHP-FPM (application) for clear separation of concerns.
- **Consequence**: Increases operational complexity (two services instead of one) while improving management flexibility.
