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
}
