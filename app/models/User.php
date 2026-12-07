<?php
require_once __DIR__ . '/../config/database.php';

class User {
    public static function authenticate($username, $password) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM petugas WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public static function isLoginRateLimited($username, $ipAddress) {
        $pdo = Database::getConnection();

        // Per-username limit: 5 failed attempts in 15 minutes
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM login_attempts
            WHERE username = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE
        ");
        $stmt->execute([$username]);
        $userCount = (int) $stmt->fetchColumn();
        if ($userCount >= 5) {
            return true;
        }

        // Per-IP limit: 20 failed attempts in 15 minutes
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM login_attempts
            WHERE ip_address = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE
        ");
        $stmt->execute([$ipAddress]);
        $ipCount = (int) $stmt->fetchColumn();
        return $ipCount >= 20;
    }

    public static function recordFailedAttempt($username, $ipAddress) {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("INSERT INTO login_attempts (username, ip_address, attempted_at) VALUES (?, ?, NOW())");
        $stmt->execute([$username, $ipAddress]);

        $cleanupStmt = $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 24 HOUR LIMIT 10");
        if (rand(1, 100) === 1) {
            $cleanupStmt->execute();
        }
    }

    public static function clearFailedAttempts($username, $ipAddress) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE username = ? OR ip_address = ?");
        $stmt->execute([$username, $ipAddress]);
    }
}
