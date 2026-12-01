<?php
header('Content-Type: text/plain');

$host = getenv('DB_HOST') ?: 'db';
$db   = getenv('DB_NAME') ?: 'simantap_db';
$user = getenv('DB_USER') ?: 'app_user';
$pass = getenv('DB_PASS') ?: '';

echo "Attempting connection to $host / $db as $user...\n";

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "SUCCESS: PDO Connection established.\n";
    
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Found " . count($tables) . " tables: " . implode(', ', $tables) . "\n";
    
} catch (PDOException $e) {
    echo "FAILURE: Connection failed - " . $e->getMessage() . "\n";
    exit(1);
}
