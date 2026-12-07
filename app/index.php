<?php
// Session Security Hardening
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');

$secureCookie = getenv('APP_SECURE_COOKIE');
if ($secureCookie === 'true') {
    ini_set('session.cookie_secure', '1');
} elseif ($secureCookie === 'false') {
    ini_set('session.cookie_secure', '0');
}

session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AlatController.php';
require_once __DIR__ . '/controllers/PeminjamanController.php';

$page = $_GET['page'] ?? 'login';
$action = $_GET['action'] ?? 'index';

switch ($page) {
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'login' || !isset($_GET['action']))) {
            AuthController::login();
        } else {
            AuthController::showLogin();
        }
        break;

    case 'logout':
        AuthController::logout();
        break;

    case 'dashboard':
        AuthController::requireLogin();
        require __DIR__ . '/views/dashboard/index.php';
        break;

    case 'alat':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            switch ($action) {
                case 'add':
                    AlatController::add();
                    break;
                case 'update':
                    AlatController::update();
                    break;
                case 'delete':
                    AlatController::delete();
                    break;
            }
        } else {
            if ($action === 'edit') {
                AlatController::edit();
            } else {
                AlatController::index();
            }
        }
        break;

    case 'peminjaman':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            switch ($action) {
                case 'store':
                    PeminjamanController::store();
                    break;
                case 'return':
                    PeminjamanController::returnStore();
                    break;
            }
        } else {
            switch ($action) {
                case 'create':
                    PeminjamanController::create();
                    break;
                case 'detail':
                    PeminjamanController::detail();
                    break;
                case 'return':
                    PeminjamanController::returnForm();
                    break;
                case 'index':
                    PeminjamanController::index();
                    break;
            }
        }
        break;

    case 'pengembalian':
        if ($action === 'detail') {
            PeminjamanController::detailPengembalian();
        } else {
            PeminjamanController::riwayat();
        }
        break;

    default:
        if (AuthController::isLoggedIn()) {
            header("Location: index.php?page=dashboard");
        } else {
            header("Location: index.php?page=login");
        }
        exit();
}
