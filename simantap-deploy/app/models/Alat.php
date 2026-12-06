<?php
require_once __DIR__ . '/../config/database.php';

class Alat {
    public static function getAll() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM alat WHERE is_active = 1 ORDER BY nama_alat");
        return $stmt->fetchAll();
    }

    public static function getById($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM alat WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create($nama, $kategori, $spesifikasi, $total, $tersedia, $rusak) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO alat (nama_alat, kategori, spesifikasi, jumlah_total, jumlah_tersedia, jumlah_rusak) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $kategori, $spesifikasi, $total, $tersedia, $rusak]);
        return $pdo->lastInsertId();
    }

    public static function update($id, $nama, $kategori, $spesifikasi, $total, $tersedia, $rusak) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE alat SET nama_alat = ?, kategori = ?, spesifikasi = ?, jumlah_total = ?, jumlah_tersedia = ?, jumlah_rusak = ? WHERE id = ?");
        $stmt->execute([$nama, $kategori, $spesifikasi, $total, $tersedia, $rusak, $id]);
        return $stmt->rowCount();
    }

    public static function delete($id) {
        $pdo = Database::getConnection();
        
        // Check if Alat is referenced in any transaction
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM detail_peminjaman WHERE alat_id = ?");
        $stmt->execute([$id]);
        $referenced = (int) $stmt->fetchColumn();

        if ($referenced > 0) {
            return [false, 'Alat tidak dapat dihapus karena masih terikat transaksi peminjaman.'];
        }

        $stmt = $pdo->prepare("UPDATE alat SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
        return [true, 'Alat berhasil dinonaktifkan.'];
    }

    public static function getAllWithHistory() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM alat ORDER BY is_active DESC, nama_alat");
        return $stmt->fetchAll();
    }
}
