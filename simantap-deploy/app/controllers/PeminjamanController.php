<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/Peminjaman.php';
require_once __DIR__ . '/../models/Alat.php';

class PeminjamanController {
    public static function index() {
        AuthController::requireLogin();
        $peminjamanList = Peminjaman::getAll();
        $message = $_SESSION['flash_message'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_message'], $_SESSION['flash_error']);
        require __DIR__ . '/../views/peminjaman/index.php';
    }

    public static function create() {
        AuthController::requireLogin();
        $alatList = Alat::getAll();
        require __DIR__ . '/../views/peminjaman/create.php';
    }

    public static function store() {
        AuthController::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=peminjaman");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $_SESSION['flash_error'] = "Invalid CSRF token.";
            header("Location: index.php?page=peminjaman");
            exit();
        }

        $namaPeminjam = trim($_POST['nama_peminjam'] ?? '');
        $identitas = trim($_POST['identitas_peminjam'] ?? '');
        $tanggalPinjam = $_POST['tanggal_pinjam'] ?? date('Y-m-d');
        $tanggalKembali = $_POST['tanggal_kembali_rencana'] ?? date('Y-m-d', strtotime('+7 days'));

        $items = [];
        $alatIds = $_POST['alat_id'] ?? [];
        $jumlahDipinjam = $_POST['jumlah_dipinjam'] ?? [];

        foreach ($alatIds as $index => $alatId) {
            $qty = (int) ($jumlahDipinjam[$index] ?? 0);
            if ($qty > 0 && $alatId > 0) {
                $items[] = ['alat_id' => (int) $alatId, 'jumlah' => $qty];
            }
        }

        if (empty($namaPeminjam) || empty($identitas) || empty($items)) {
            $_SESSION['flash_error'] = "Nama peminjam, identitas, dan minimal satu alat wajib diisi.";
            header("Location: index.php?page=peminjaman&action=create");
            exit();
        }

        $petugasId = $_SESSION['user_id'];
        $kode = 'TRX-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));

        [$success, $msg, $peminjamanId] = Peminjaman::create($kode, $namaPeminjam, $identitas, $tanggalPinjam, $tanggalKembali, $petugasId, $items);

        if ($success) {
            $_SESSION['flash_message'] = "$msg Kode: $kode";
            header("Location: index.php?page=peminjaman&action=detail&id=$peminjamanId");
        } else {
            $_SESSION['flash_error'] = $msg;
            header("Location: index.php?page=peminjaman&action=create");
        }
        exit();
    }

    public static function detail() {
        AuthController::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $peminjaman = Peminjaman::getById($id);
        $details = Peminjaman::getDetails($id);

        if (!$peminjaman) {
            $_SESSION['flash_error'] = "Transaksi peminjaman tidak ditemukan.";
            header("Location: index.php?page=peminjaman");
            exit();
        }

        // Check returned quantities per item
        $pdo = \Database::getConnection();
        $stmtReturnSum = $pdo->prepare("
            SELECT dpp.detail_peminjaman_id, 
                   SUM(dpp.jumlah_kondisi_baik + dpp.jumlah_kondisi_rusak) as returned 
            FROM detail_pengembalian dpp 
            JOIN pengembalian pg ON dpp.pengembalian_id = pg.id 
            WHERE pg.peminjaman_id = ? 
            GROUP BY dpp.detail_peminjaman_id
        ");
        $stmtReturnSum->execute([$id]);
        $returnMap = [];
        foreach ($stmtReturnSum->fetchAll() as $r) {
            $returnMap[$r['detail_peminjaman_id']] = (int) $r['returned'];
        }

        require __DIR__ . '/../views/peminjaman/detail.php';
    }

    public static function returnForm() {
        AuthController::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $peminjaman = Peminjaman::getById($id);
        $details = Peminjaman::getDetails($id);

        if (!$peminjaman) {
            $_SESSION['flash_error'] = "Transaksi peminjaman tidak ditemukan.";
            header("Location: index.php?page=peminjaman");
            exit();
        }

        $pdo = \Database::getConnection();
        $stmtReturnSum = $pdo->prepare("
            SELECT dpp.detail_peminjaman_id, 
                   SUM(dpp.jumlah_kondisi_baik + dpp.jumlah_kondisi_rusak) as returned 
            FROM detail_pengembalian dpp 
            JOIN pengembalian pg ON dpp.pengembalian_id = pg.id 
            WHERE pg.peminjaman_id = ? 
            GROUP BY dpp.detail_peminjaman_id
        ");
        $stmtReturnSum->execute([$id]);
        $returnMap = [];
        foreach ($stmtReturnSum->fetchAll() as $r) {
            $returnMap[$r['detail_peminjaman_id']] = (int) $r['returned'];
        }

        require __DIR__ . '/../views/peminjaman/return.php';
    }

    public static function returnStore() {
        AuthController::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=peminjaman");
            exit();
        }

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $_SESSION['flash_error'] = "Invalid CSRF token.";
            header("Location: index.php?page=peminjaman");
            exit();
        }

        $peminjamanId = (int) ($_POST['peminjaman_id'] ?? 0);
        $petugasId = $_SESSION['user_id'];
        $keterangan = trim($_POST['keterangan'] ?? '');

        $items = [];
        $dpmIds = $_POST['detail_peminjaman_id'] ?? [];
        $baikArr = $_POST['jumlah_kondisi_baik'] ?? [];
        $rusakArr = $_POST['jumlah_kondisi_rusak'] ?? [];

        foreach ($dpmIds as $index => $dpmId) {
            $b = (int) ($baikArr[$index] ?? 0);
            $r = (int) ($rusakArr[$index] ?? 0);
            if (($b + $r) > 0) {
                $items[] = [
                    'detail_peminjaman_id' => (int) $dpmId,
                    'jumlah_kondisi_baik' => $b,
                    'jumlah_kondisi_rusak' => $r
                ];
            }
        }

        if (empty($items)) {
            $_SESSION['flash_error'] = "Minimal satu alat harus dikembalikan.";
            header("Location: index.php?page=peminjaman&action=return&id=$peminjamanId");
            exit();
        }

        [$success, $msg] = Peminjaman::createPengembalian($peminjamanId, $petugasId, $items, $keterangan);
        if ($success) {
            $_SESSION['flash_message'] = $msg;
            header("Location: index.php?page=peminjaman&action=detail&id=$peminjamanId");
        } else {
            $_SESSION['flash_error'] = $msg;
            header("Location: index.php?page=peminjaman&action=return&id=$peminjamanId");
        }
        exit();
    }

    public static function riwayat() {
        AuthController::requireLogin();
        $pengembalianList = Peminjaman::getAllPengembalian();
        require __DIR__ . '/../views/peminjaman/riwayat.php';
    }

    public static function detailPengembalian() {
        AuthController::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $pdo = \Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT pg.*, p.kode_transaksi, p.nama_peminjam, u.nama_lengkap AS nama_petugas 
            FROM pengembalian pg 
            JOIN peminjaman p ON pg.peminjaman_id = p.id 
            JOIN petugas u ON pg.petugas_id = u.id 
            WHERE pg.id = ?
        ");
        $stmt->execute([$id]);
        $pengembalian = $stmt->fetch();

        if (!$pengembalian) {
            $_SESSION['flash_error'] = "Data pengembalian tidak ditemukan.";
            header("Location: index.php?page=pengembalian");
            exit();
        }

        $details = Peminjaman::getDetailsPengembalian($id);
        require __DIR__ . '/../views/peminjaman/detail_pengembalian.php';
    }
}
