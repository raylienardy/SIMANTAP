# SIMANTAP Restore Script (PowerShell compatible)
# Memulihkan backup ke database UJI terpisah, tidak menyentuh simantap_db asli.
# Restore adalah operasi admin: kredensial root diambil dari environment container.
param(
    [string]$BackupFile = "",
    [string]$TargetDb = "simantap_restore_test"
)

$dbContainer = "simantap-db"

if (-not $BackupFile) {
    $latest = Get-ChildItem "backups/simantap_db_*.sql" | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if (-not $latest) {
        Write-Host "Restore FAILED: no backup file found in backups/." -ForegroundColor Red
        exit 1
    }
    $BackupFile = $latest.FullName
}

Write-Host "Using backup: $BackupFile"
$envVars = docker inspect $dbContainer --format='{{range .Config.Env}}{{println .}}{{end}}'
$rootUser = "root"
$rootPass = (($envVars | Where-Object { $_ -like 'MYSQL_ROOT_PASSWORD=*' }) -split '=', 2)[1]

$userArg = "--user=$rootUser"
$passArg = "--password=$rootPass"

# Buat database uji terpisah (idempoten) dan restore ke dalamnya.
docker exec $dbContainer mysql $userArg $passArg -e "CREATE DATABASE IF NOT EXISTS $TargetDb;"
Get-Content $BackupFile -Raw | docker exec -i $dbContainer mysql $userArg $passArg $TargetDb

# Verifikasi jumlah tabel di database uji.
$tableCount = docker exec $dbContainer mysql $userArg $passArg -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$TargetDb';"
$tableCount = ($tableCount | Select-String '\d+').Matches.Value

if ([int]$tableCount -ge 6) {
    Write-Host "Restore SUCCESS into '$TargetDb' ($tableCount tables)" -ForegroundColor Green
    exit 0
} else {
    Write-Host "Restore FAILED: only $tableCount tables found in '$TargetDb'." -ForegroundColor Red
    exit 1
}
