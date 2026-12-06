<?php
$pageTitle = 'SIMANTAP - Riwayat Pengembalian';
$currentNav = 'pengembalian';
require_once __DIR__ . '/../layouts/header.php';
?>

        <?php if (!empty($_SESSION['flash_message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Daftar Riwayat Pengembalian Alat</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID Pengembalian</th>
                            <th>Kode Transaksi</th>
                            <th>Peminjam</th>
                            <th>Waktu Pengembalian</th>
                            <th>Petugas</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($riwayat)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--muted);">Belum ada riwayat pengembalian.</td></tr>
                        <?php else: ?>
                            <?php foreach ($riwayat as $r): ?>
                                <tr>
                                    <td>#<?php echo $r['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($r['kode_transaksi']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($r['nama_peminjam']); ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($r['tanggal_pengembalian'])); ?></td>
                                    <td><?php echo htmlspecialchars($r['nama_petugas']); ?></td>
                                    <td><?php echo htmlspecialchars($r['keterangan'] ?: '-'); ?></td>
                                    <td>
                                        <a href="index.php?page=pengembalian&action=detail&id=<?php echo $r['id']; ?>" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
