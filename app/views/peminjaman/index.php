<?php
$pageTitle = 'SIMANTAP - Peminjaman';
$currentNav = 'peminjaman';
require_once __DIR__ . '/../layouts/header.php';
?>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Daftar Transaksi Peminjaman</h2>
                <a href="index.php?page=peminjaman&action=create" class="btn btn-primary">+ Catat Peminjaman Baru</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Nama Peminjam</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali Rencana</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($peminjamanList)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--muted);">Belum ada transaksi peminjaman.</td></tr>
                        <?php else: ?>
                            <?php foreach ($peminjamanList as $p): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($p['kode_transaksi']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($p['nama_peminjam']); ?> <br><small style="color:var(--muted)"><?php echo htmlspecialchars($p['identitas_peminjam']); ?></small></td>
                                    <td><?php echo date('d M Y', strtotime($p['tanggal_pinjam'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($p['tanggal_kembali_rencana'])); ?></td>
                                    <td><?php echo htmlspecialchars($p['nama_petugas']); ?></td>
                                    <td>
                                        <?php
                                            $statusClass = '';
                                            $statusLabel = '';
                                            switch ($p['status']) {
                                                case 'dipinjam': $statusClass = 'badge-dipinjam'; $statusLabel = 'Masih Dipinjam'; break;
                                                case 'sebagian_dikembalikan': $statusClass = 'badge-sebagian'; $statusLabel = 'Sebagian Dikembalikan'; break;
                                                case 'dikembalikan': $statusClass = 'badge-dikembalikan'; $statusLabel = 'Dikembalikan'; break;
                                            }
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.3rem;">
                                            <a href="index.php?page=peminjaman&action=detail&id=<?php echo $p['id']; ?>" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">Detail</a>
                                            <?php if ($p['status'] !== 'dikembalikan'): ?>
                                                <a href="index.php?page=peminjaman&action=return&id=<?php echo $p['id']; ?>" class="btn btn-success" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">Kembalikan</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
