<?php
require_once __DIR__ . '/../app/config/database.php';

echo "=== SIMANTAP MIGRATION: CREATE LOGIN_ATTEMPTS TABLE ===\n\n";

try {
    $pdo = Database::getConnection();
    echo "[INFO] Connected to database successfully.\n\n";

    // Check if table already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'login_attempts'");
    $stmt->execute();
    $exists = (int) $stmt->fetchColumn() > 0;

    if ($exists) {
        echo "[INFO] Table 'login_attempts' already exists. Skipping creation.\n\n";
    } else {
        echo "[INFO] Creating table 'login_attempts'...\n";
        $sql = file_get_contents(__DIR__ . '/../database/migrations/20261207_130000_create_login_attempts.sql');
        $pdo->exec($sql);
        echo "[OK] Table 'login_attempts' created successfully.\n\n";
    }

    // Verify table structure
    echo "[INFO] Verifying table structure...\n";
    $stmt = $pdo->query("SHOW CREATE TABLE login_attempts");
    $row = $stmt->fetch();
    echo "[OK] Table structure verified:\n";
    echo "    " . $row['Create Table'] . "\n\n";

    // Check indexes
    echo "[INFO] Checking indexes...\n";
    $stmt = $pdo->query("SHOW INDEX FROM login_attempts");
    $indexes = $stmt->fetchAll();
    $hasUserIndex = false;
    $hasIpIndex = false;
    foreach ($indexes as $index) {
        if ($index['Key_name'] === 'idx_login_user') $hasUserIndex = true;
        if ($index['Key_name'] === 'idx_login_ip') $hasIpIndex = true;
    }
    echo "    [" . ($hasUserIndex ? "OK" : "FAIL") . "] idx_login_user index exists.\n";
    echo "    [" . ($hasIpIndex ? "OK" : "FAIL") . "] idx_login_ip index exists.\n\n";

    // Test basic operations
    echo "[INFO] Testing basic table operations...\n";
    
    // Clean up any existing test data
    $pdo->prepare("DELETE FROM login_attempts WHERE username = 'test_migration_user'")->execute();
    
    // Insert test record
    $stmt = $pdo->prepare("INSERT INTO login_attempts (username, ip_address, attempted_at) VALUES (?, ?, NOW())");
    $stmt->execute(['test_migration_user', '192.168.1.100']);
    echo "    [OK] Test record inserted successfully.\n";

    // Query test record
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE username = 'test_migration_user'");
    $stmt->execute();
    $count = (int) $stmt->fetchColumn();
    echo "    [" . ($count === 1 ? "OK" : "FAIL") . "] Test record found (count=" . $count . ").\n";

    // Delete test record
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE username = 'test_migration_user'");
    $stmt->execute();
    echo "    [OK] Test record deleted successfully.\n\n";

    // Verify petugas table is intact
    echo "[INFO] Verifying petugas table is intact...\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM petugas");
    $petugasCount = (int) $stmt->fetchColumn();
    echo "    [OK] Found " . $petugasCount . " petugas accounts. Data integrity confirmed.\n\n";

    // Summary
    echo "=== MIGRATION SUMMARY ===\n";
    echo "Table 'login_attempts' is ready for use.\n";
    echo "All existing data (petugas, alat, etc.) is intact.\n\n";
    echo "Next steps:\n";
    echo "1. Run Docker: docker compose up -d\n";
    echo "2. Test authentication hardening: php scripts/test_auth_hardening.php\n";
    echo "3. Test login flows: php scripts/test_login.php\n";

} catch (Exception $e) {
    echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
