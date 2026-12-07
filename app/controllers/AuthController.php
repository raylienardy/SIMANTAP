<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    public static function showLogin() {
        if (isset($_SESSION['user_id'])) {
            header("Location: index.php?page=dashboard");
            exit();
        }
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../views/auth/login.php';
    }

    public static function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=login");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
            require __DIR__ . '/../views/auth/login.php';
            exit();
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        if (empty($username) || empty($password)) {
            $error = "Username dan password wajib diisi.";
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        if (User::isLoginRateLimited($username, $ipAddress)) {
            $error = "Username atau password salah atau akses dibatasi sementara.";
            require __DIR__ . '/../views/auth/login.php';
            exit();
        }

        $user = User::authenticate($username, $password);
        if ($user) {
            User::clearFailedAttempts($username, $ipAddress);
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['last_activity'] = time();
            header("Location: index.php?page=dashboard");
            exit();
        } else {
            User::recordFailedAttempt($username, $ipAddress);
            $error = "Username atau password salah atau akses dibatasi sementara.";
            require __DIR__ . '/../views/auth/login.php';
            exit();
        }
    }

    public static function logout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=dashboard");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            header("Location: index.php?page=dashboard");
            exit();
        }

        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        header("Location: index.php?page=login");
        exit();
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function requireLogin() {
        $now = time();
        $last_activity = $_SESSION['last_activity'] ?? null;

        if (!self::isLoggedIn() || ($last_activity !== null && $now - $last_activity > 1800)) {
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            session_destroy();
            session_start();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['flash_error'] = "Sesi Anda telah habis karena tidak ada aktivitas. Silakan masuk kembali.";
            header("Location: index.php?page=login");
            exit();
        }

        $_SESSION['last_activity'] = $now;
    }
}
