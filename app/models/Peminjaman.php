<?php
require_once __DIR__ . '/../config/database.php';

class Peminjaman {
    public static function getAll() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
            SELECT p.*, u.nama_lengkap AS nama_petugas 
            FROM peminjaman p 
            JOIN petugas u ON p.petugas_id = u.id 
            ORDER BY p.id DESC
        ");
        return $stmt->fetchAll();
    }

    public static function getById($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT p.*, u.nama_lengkap AS nama_petugas 
            FROM peminjaman p 
            JOIN petugas u ON p.petugas_id = u.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function getDetails($peminjamanId) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT dp.*, a.nama_alat, a.kategori 
            FROM detail_peminjaman dp 
            JOIN alat a ON dp.alat_id = a.id 
            WHERE dp.peminjaman_id = ?
        ");
        $stmt->execute([$peminjamanId]);
        return $stmt->fetchAll();
    }

    public static function create($kode, $namaPeminjam, $identitas, $tanggalPinjam, $tanggalKembali, $petugasId, $items) {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("INSERT INTO peminjaman (kode_transaksi, nama_peminjam, identitas_peminjam, tanggal_pinjam, tanggal_kembali_rencana, petugas_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$kode, $namaPeminjam, $identitas, $tanggalPinjam, $tanggalKembali, $petugasId]);
            $peminjamanId = $pdo->lastInsertId();

            $stmtDetail = $pdo->prepare("INSERT INTO detail_peminjaman (peminjaman_id, alat_id, jumlah_dipinjam) VALUES (?, ?, ?)");
            $stmtUpdateAlat = $pdo->prepare("UPDATE alat SET jumlah_tersedia = jumlah_tersedia - ? WHERE id = ? AND jumlah_tersedia >= ?");

            foreach ($items as $item) {
                $alatId = $item['alat_id'];
                $jumlah = $item['jumlah'];
                $stmtDetail->execute([$peminjamanId, $alatId, $jumlah]);
                $stmtUpdateAlat->execute([$jumlah, $alatId, $jumlah]);
                if ($stmtUpdateAlat->rowCount() === 0) {
                    throw new Exception("Stok alat tidak mencukupi atau tidak ditemukan.");
                }
            }

            $pdo->commit();
            return [true, 'Peminjaman berhasil dicatat.', $peminjamanId];
        } catch (Exception $e) {
            $pdo->rollBack();
            return [false, $e->getMessage(), null];
        }
    }

    public static function createPengembalian($peminjamanId, $petugasId, $items, $keterangan) {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("SELECT status FROM peminjaman WHERE id = ?");
            $stmt->execute([$peminjamanId]);
            $statusRow = $stmt->fetch();
            if (!$statusRow || $statusRow['status'] === 'dikembalikan') {
                throw new Exception("Transaksi peminjaman tidak ditemukan atau sudah selesai.");
            }

            $stmt = $pdo->prepare("INSERT INTO pengembalian (peminjaman_id, petugas_id, keterangan) VALUES (?, ?, ?)");
            $stmt->execute([$peminjamanId, $petugasId, $keterangan]);
            $pengembalianId = $pdo->lastInsertId();

            $stmtDetail = $pdo->prepare("INSERT INTO detail_pengembalian (pengembalian_id, detail_peminjaman_id, jumlah_kondisi_baik, jumlah_kondisi_rusak) VALUES (?, ?, ?, ?)");
            
            $stmtGetDpm = $pdo->prepare("
                SELECT dp.jumlah_dipinjam, dp.alat_id 
                FROM detail_peminjaman dp 
                WHERE dp.peminjaman_id = ? AND dp.id = ?
            ");
            
            $stmtReturnedSum = $pdo->prepare("
                SELECT IFNULL(SUM(dpp.jumlah_kondisi_baik + dpp.jumlah_kondisi_rusak), 0) 
                FROM detail_pengembalian dpp 
                JOIN pengembalian pg ON dpp.pengembalian_id = pg.id 
                WHERE pg.peminjaman_id = ? AND dpp.detail_peminjaman_id = ?
            ");
            
            $stmtAlatUpdate = $pdo->prepare("
                UPDATE alat SET 
                    jumlah_tersedia = jumlah_tersedia + ?, 
                    jumlah_rusak = jumlah_rusak + ? 
                WHERE id = ?
            ");

            foreach ($items as $item) {
                $dpmId = $item['detail_peminjaman_id'];
                $baik = $item['jumlah_kondisi_baik'];
                $rusak = $item['jumlah_kondisi_rusak'];

                if (($baik + $rusak) <= 0) {
                    continue;
                }

                $stmtGetDpm->execute([$peminjamanId, $dpmId]);
                $dpm = $stmtGetDpm->fetch();
                if (!$dpm) throw new Exception("Detail peminjaman ID $dpmId tidak valid.");

                $stmtReturnedSum->execute([$peminjamanId, $dpmId]);
                $returnedBefore = (int) $stmtReturnedSum->fetchColumn();
                $totalBorrowed = (int) $dpm['jumlah_dipinjam'];
                $newTotalReturned = $returnedBefore + $baik + $rusak;

                if ($newTotalReturned > $totalBorrowed) {
                    throw new Exception("Total pengembalian (" . $newTotalReturned . ") melebihi jumlah yang dipinjam (" . $totalBorrowed . ").");
                }

                $stmtDetail->execute([$pengembalianId, $dpmId, $baik, $rusak]);
                $stmtAlatUpdate->execute([$baik, $rusak, $dpm['alat_id']]);
            }

            // Check if all items in this loan have been fully returned
            $stmtCheckRemaining = $pdo->prepare("
                SELECT dp.id, dp.jumlah_dipinjam, 
                       IFNULL(SUM(dpp.jumlah_kondisi_baik + dpp.jumlah_kondisi_rusak), 0) as returned
                FROM detail_peminjaman dp
                LEFT JOIN detail_pengembalian dpp ON dpp.detail_peminjaman_id = dp.id
                WHERE dp.peminjaman_id = ?
                GROUP BY dp.id, dp.jumlah_dipinjam
            ");
            $stmtCheckRemaining->execute([$peminjamanId]);
            $rows = $stmtCheckRemaining->fetchAll();

            $allReturned = true;
            $anyReturned = false;

            foreach ($rows as $r) {
                if ((int)$r['returned'] < (int)$r['jumlah_dipinjam']) {
                    $allReturned = false;
                }
                if ((int)$r['returned'] > 0) {
                    $anyReturned = true;
                }
            }

            if ($allReturned) {
                $pdo->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali_aktual = CURDATE() WHERE id = ?")->execute([$peminjamanId]);
            } elseif ($anyReturned) {
                $pdo->prepare("UPDATE peminjaman SET status = 'sebagian_dikembalikan' WHERE id = ?")->execute([$peminjamanId]);
            }

            $pdo->commit();
            return [true, 'Pengembalian berhasil dicatat.'];
        } catch (Exception $e) {
            $pdo->rollBack();
            return [false, $e->getMessage()];
        }
    }

    public static function getAllPengembalian() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
            SELECT pg.*, p.kode_transaksi, p.nama_peminjam, u.nama_lengkap AS nama_petugas 
            FROM pengembalian pg 
            JOIN peminjaman p ON pg.peminjaman_id = p.id 
            JOIN petugas u ON pg.petugas_id = u.id 
            ORDER BY pg.id DESC
        ");
        return $stmt->fetchAll();
    }

    public static function getDetailsPengembalian($pengembalianId) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT dpp.*, a.nama_alat, a.kategori 
            FROM detail_pengembalian dpp 
            JOIN detail_peminjaman dpm ON dpp.detail_peminjaman_id = dpm.id 
            JOIN alat a ON dpm.alat_id = a.id 
            WHERE dpp.pengembalian_id = ?
        ");
        $stmt->execute([$pengembalianId]);
        return $stmt->fetchAll();
    }

    public static function getDashboardStats() {
        $pdo = Database::getConnection();
        $totalAlat = $pdo->query("SELECT COUNT(*) FROM alat WHERE is_active = 1")->fetchColumn();
        $totalDipinjam = $pdo->query("SELECT IFNULL(SUM(jumlah_total - jumlah_tersedia - jumlah_rusak), 0) FROM alat WHERE is_active = 1")->fetchColumn();
        $totalTransaksiAktif = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status IN ('dipinjam', 'sebagian_dikembalikan')")->fetchColumn();
        $totalTransaksiSelesai = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'dikembalikan'")->fetchColumn();
        return [
            'total_alat' => $totalAlat,
            'total_dipinjam' => $totalDipinjam,
            'total_transaksi_aktif' => $totalTransaksiAktif,
            'total_transaksi_selesai' => $totalTransaksiSelesai,
        ];
    }
}
