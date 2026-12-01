# Backup & Restore Verification Script for SIMANTAP
# Credentials are extracted from the db container environment,
# never assumed to exist in the PowerShell host environment.
$ErrorActionPreference = "Stop"

Write-Host "1. Extracting DB password from container environment..."
$dbPass = (docker exec simantap-db printenv MYSQL_ROOT_PASSWORD).Trim()
if (-not $dbPass) {
    throw "Failed to retrieve MYSQL_ROOT_PASSWORD from container."
}

$backupDir = "E:\kampus\Belajar\cloudComputing\SIMANTAP\backups"
if (-not (Test-Path $backupDir)) {
    New-Item -ItemType Directory -Path $backupDir | Out-Null
}
$backupFile = Join-Path $backupDir "simantap_backup_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"

Write-Host "2. Creating database backup..."
# Write dump inside container to avoid PowerShell UTF-16 redirection issues
docker exec -e MYSQL_PWD=$dbPass simantap-db sh -c "mysqldump -h 127.0.0.1 -uroot simantap_db > /tmp/backup.sql"
docker cp simantap-db:/tmp/backup.sql $backupFile
docker exec simantap-db sh -c "rm -f /tmp/backup.sql"

$fileInfo = Get-Item $backupFile
Write-Host "Backup created: $($fileInfo.FullName) ($($fileInfo.Length) bytes)"
if ($fileInfo.Length -eq 0) {
    throw "Backup file is empty!"
}

Write-Host "3. Testing restore into a new test database (simantap_test_restore)..."
docker exec -e MYSQL_PWD=$dbPass simantap-db mysql -h 127.0.0.1 -uroot -e "CREATE DATABASE IF NOT EXISTS simantap_test_restore;"

# Copy backup into container and restore (safe test target, not production data)
docker cp $backupFile simantap-db:/tmp/restore.sql
docker exec -e MYSQL_PWD=$dbPass simantap-db sh -c "mysql -h 127.0.0.1 -uroot simantap_test_restore < /tmp/restore.sql"
if ($LASTEXITCODE -ne 0) {
    throw "Restore failed with exit code $LASTEXITCODE"
}

Write-Host "4. Verifying restored test database..."
$tables = docker exec -e MYSQL_PWD=$dbPass simantap-db mysql -h 127.0.0.1 -uroot simantap_test_restore -N -e "SHOW TABLES;"
Write-Host "Tables in restored database:`n$tables"
$tableCount = ($tables | Where-Object { $_ -ne "" }).Count
if ($tableCount -lt 6) {
    throw "Expected 6 tables in restored database, found $tableCount"
}

# Cleanup test restore database only (production volume untouched)
docker exec simantap-db sh -c "rm -f /tmp/restore.sql"
docker exec -e MYSQL_PWD=$dbPass simantap-db mysql -h 127.0.0.1 -uroot -e "DROP DATABASE simantap_test_restore;"
Write-Host "SUCCESS: Backup and Restore test completed successfully!"
