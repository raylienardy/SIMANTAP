<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/Alat.php';

class AlatController {
    public static function index() {
        AuthController::requireLogin();
        $alatList = Alat::getAllWithHistory();
        $message = $_SESSION['flash_message'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_message'], $_SESSION['flash_error']);
        require __DIR__ . '/../views/alat/index.php';
    }

    public static function add() {
        AuthController::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=alat");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $_SESSION['flash_error'] = "Invalid CSRF token.";
            header("Location: index.php?page=alat");
            exit();
        }

        $nama = trim($_POST['nama_alat'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $spesifikasi = trim($_POST['spesifikasi'] ?? '');
        $total = (int) ($_POST['jumlah_total'] ?? 0);
        $tersedia = (int) ($_POST['jumlah_tersedia'] ?? 0);
        $rusak = (int) ($_POST['jumlah_rusak'] ?? 0);

        if (empty($nama) || empty($kategori)) {
            $_SESSION['flash_error'] = "Nama alat dan kategori wajib diisi.";
            header("Location: index.php?page=alat");
            exit();
        }

        if ($tersedia + $rusak > $total) {
            $_SESSION['flash_error'] = "Jumlah tersedia + rusak tidak boleh melebihi jumlah total.";
            header("Location: index.php?page=alat");
            exit();
        }

        Alat::create($nama, $kategori, $spesifikasi, $total, $tersedia, $rusak);
        $_SESSION['flash_message'] = "Alat '$nama' berhasil ditambahkan.";
        header("Location: index.php?page=alat");
        exit();
    }

    public static function edit() {
        AuthController::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $alat = Alat::getById($id);
        if (!$alat) {
            $_SESSION['flash_error'] = "Alat tidak ditemukan.";
            header("Location: index.php?page=alat");
            exit();
        }
        require __DIR__ . '/../views/alat/edit.php';
    }

    public static function update() {
        AuthController::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=alat");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $_SESSION['flash_error'] = "Invalid CSRF token.";
            header("Location: index.php?page=alat");
            exit();
        }

        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_alat'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $spesifikasi = trim($_POST['spesifikasi'] ?? '');
        $total = (int) ($_POST['jumlah_total'] ?? 0);
        $tersedia = (int) ($_POST['jumlah_tersedia'] ?? 0);
        $rusak = (int) ($_POST['jumlah_rusak'] ?? 0);

        if (empty($nama) || empty($kategori)) {
            $_SESSION['flash_error'] = "Nama alat dan kategori wajib diisi.";
            header("Location: index.php?page=alat");
            exit();
        }

        if ($tersedia + $rusak > $total) {
            $_SESSION['flash_error'] = "Jumlah tersedia + rusak tidak boleh melebihi jumlah total.";
            header("Location: index.php?page=alat");
            exit();
        }

        Alat::update($id, $nama, $kategori, $spesifikasi, $total, $tersedia, $rusak);
        $_SESSION['flash_message'] = "Alat berhasil diperbarui.";
        header("Location: index.php?page=alat");
        exit();
    }

    public static function delete() {
        AuthController::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=alat");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $_SESSION['flash_error'] = "Invalid CSRF token.";
            header("Location: index.php?page=alat");
            exit();
        }

        $id = (int) ($_POST['id'] ?? 0);
        [$success, $msg] = Alat::delete($id);
        if ($success) {
            $_SESSION['flash_message'] = $msg;
        } else {
            $_SESSION['flash_error'] = $msg;
        }
        header("Location: index.php?page=alat");
        exit();
    }
}
