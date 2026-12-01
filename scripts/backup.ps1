# SIMANTAP Backup Script (PowerShell compatible)
# Kredensial diambil dari environment container (bukan environment host).
$dbContainer = "simantap-db"

if (!(Test-Path "backups")) { New-Item -ItemType Directory -Path "backups" | Out-Null }
$timestamp = Get-Date -Format 'yyyyMMdd_HHmm'
$backupFile = "backups/simantap_db_${timestamp}.sql"

Write-Host "Fetching DB credentials from $dbContainer..."
$envVars = docker inspect $dbContainer --format='{{range .Config.Env}}{{println .}}{{end}}'
$dbUser = (($envVars | Where-Object { $_ -like 'MYSQL_USER=*' }) -split '=', 2)[1]
$dbPass = (($envVars | Where-Object { $_ -like 'MYSQL_PASSWORD=*' }) -split '=', 2)[1]
$dbName = (($envVars | Where-Object { $_ -like 'MYSQL_DATABASE=*' }) -split '=', 2)[1]

if (-not $dbUser -or -not $dbName) {
    Write-Host "Backup FAILED: credentials could not be read from container." -ForegroundColor Red
    exit 1
}

# Variabel dipisah eksplisit agar PowerShell benar-benar menginterpolasinya.
$userArg = "--user=$dbUser"
$passArg = "--password=$dbPass"

Write-Host "Exporting database '$dbName' using mysqldump..."
# --no-tablespaces: user aplikasi tidak memiliki privilege PROCESS di MySQL 8.0
docker exec $dbContainer mysqldump --no-tablespaces $userArg $passArg $dbName | Out-File -Encoding utf8 $backupFile

$content = Get-Content $backupFile -Raw
$tableCount = ([regex]::Matches($content, 'CREATE TABLE')).Count
$fileSize = (Get-Item $backupFile).Length

if ($tableCount -ge 6 -and $content -notmatch 'Access denied') {
    Write-Host "Backup SUCCESS: $backupFile ($fileSize bytes, $tableCount CREATE TABLE)" -ForegroundColor Green
    exit 0
} else {
    Write-Host "Backup FAILED: $backupFile ($fileSize bytes, $tableCount CREATE TABLE)" -ForegroundColor Red
    exit 1
}
