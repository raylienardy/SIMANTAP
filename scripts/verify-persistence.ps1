# SIMANTAP Persistence Test (PowerShell compatible)
# Membuktikan named volume mysql_data bertahan setelah container dihapus/dibuat ulang.
# TIDAK menggunakan `docker compose down -v` (volume tidak dihapus).

$ErrorActionPreference = "Stop"
$dbContainer = "simantap-db"
$envVars = docker inspect $dbContainer --format='{{range .Config.Env}}{{println .}}{{end}}'
$rootPass = (($envVars | Where-Object { $_ -like 'MYSQL_ROOT_PASSWORD=*' }) -split '=', 2)[1]
$userArg = "--user=root"
$passArg = "--password=$rootPass"

Write-Host "Creating marker row in petugas..."
docker exec $dbContainer mysql $userArg $passArg simantap_db -e "INSERT INTO petugas (username, password, nama_lengkap) VALUES ('smoke_persistence', 'x', 'Smoke Test');"

Write-Host "Stopping and removing containers (volume retained)..."
docker compose down

Write-Host "Recreating containers..."
docker compose up -d

Write-Host "Waiting for database healthcheck..."
$healthy = $false
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Seconds 2
    $status = docker inspect --format='{{json .State.Health.Status}}' simantap-db
    if ($status -match 'healthy') { $healthy = $true; break }
}

if (-not $healthy) {
    Write-Host "Persistence test FAILED: database not healthy." -ForegroundColor Red
    exit 1
}

$count = docker exec simantap-db mysql $userArg $passArg simantap_db -N -e "SELECT COUNT(*) FROM petugas WHERE username='smoke_persistence';"
$countText = ($count | Select-String '\d+').Matches.Value

if ([int]$countText -ge 1) {
    Write-Host "Persistence SUCCESS: marker row survived container recreation." -ForegroundColor Green
    docker exec simantap-db mysql $userArg $passArg simantap_db -e "DELETE FROM petugas WHERE username='smoke_persistence';"
    exit 0
} else {
    Write-Host "Persistence FAILED: marker row was lost." -ForegroundColor Red
    exit 1
}
