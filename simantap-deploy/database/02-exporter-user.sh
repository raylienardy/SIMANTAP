#!/bin/bash
# Create MySQL exporter user with minimal privileges (read-only monitoring).
# Reads credentials from environment variables set via .env.
set -e

EXPORTER_USER="${EXPORTER_USER:-exporter}"
EXPORTER_PASSWORD="${EXPORTER_PASSWORD:-ChangeMeExporterPass123!}"

mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" <<-EOSQL
CREATE USER IF NOT EXISTS '${EXPORTER_USER}'@'%' IDENTIFIED BY '${EXPORTER_PASSWORD}';
GRANT PROCESS, REPLICATION CLIENT, SELECT ON *.* TO '${EXPORTER_USER}'@'%';
FLUSH PRIVILEGES;
EOSQL
