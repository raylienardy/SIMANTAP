<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    public static function showLogin() {
        if (isset($_SESSION['user_id'])) {
            header("Location: index.php?page=dashboard");
            exit();
        }
        require __DIR__ . '/../views/auth/login.php';
    }

    public static function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=login");
            exit();
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = "Username dan password wajib diisi.";
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $user = User::authenticate($username, $password);
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            header("Location: index.php?page=dashboard");
            exit();
        } else {
            $error = "Username atau password salah.";
            require __DIR__ . '/../views/auth/login.php';
            exit();
        }
    }

    public static function logout() {
        session_destroy();
        header("Location: index.php?page=login");
        exit();
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: index.php?page=login");
            exit();
        }
    }
}
