<?php
$pageTitle = 'SIMANTAP - Dashboard';
$currentNav = 'dashboard';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../../models/Peminjaman.php';
$stats = Peminjaman::getDashboardStats();
?>

        <div class="card-header">
            <h2>Dashboard Manajemen Laboratorium</h2>
            <a href="index.php?page=peminjaman&action=create" class="btn btn-primary">+ Transaksi Baru</a>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <div class="card" style="margin-bottom: 0;">
                <h3>Total Alat Aktif</h3>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary);"><?php echo (int) $stats['total_alat']; ?></div>
            </div>
            <div class="card" style="margin-bottom: 0;">
                <h3>Unit Alat Sedang Dipinjam</h3>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary);"><?php echo (int) $stats['total_dipinjam']; ?></div>
            </div>
            <div class="card" style="margin-bottom: 0;">
                <h3>Transaksi Aktif</h3>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary);"><?php echo (int) $stats['total_transaksi_aktif']; ?></div>
            </div>
            <div class="card" style="margin-bottom: 0;">
                <h3>Transaksi Selesai</h3>
                <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary);"><?php echo (int) $stats['total_transaksi_selesai']; ?></div>
            </div>
        </div>

        <div class="card">
            <h2>Akses Cepat</h2>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="index.php?page=alat" class="btn btn-secondary">Kelola Alat</a>
                <a href="index.php?page=peminjaman" class="btn btn-secondary">Daftar Peminjaman</a>
                <a href="index.php?page=pengembalian" class="btn btn-secondary">Riwayat Pengembalian</a>
            </div>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
