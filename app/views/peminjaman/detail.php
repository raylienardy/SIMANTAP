<?php
$pageTitle = 'SIMANTAP - Detail Peminjaman';
$currentNav = 'peminjaman';
require_once __DIR__ . '/../layouts/header.php';
?>

        <?php if (!empty($_SESSION['flash_message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Informasi Transaksi</h2>
                <div style="display: flex; gap: 0.75rem;">
                    <a href="index.php?page=peminjaman" class="btn btn-secondary">Kembali</a>
                    <?php if ($peminjaman['status'] !== 'dikembalikan'): ?>
                        <a href="index.php?page=peminjaman&action=return&id=<?php echo $peminjaman['id']; ?>" class="btn btn-success">+ Proses Pengembalian</a>
                    <?php endif; ?>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <div class="info-label" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Kode Transaksi</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($peminjaman['kode_transaksi']); ?></div>
                </div>
                <div>
                    <div class="info-label" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Nama Peminjam</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($peminjaman['nama_peminjam']); ?> (<?php echo htmlspecialchars($peminjaman['identitas_peminjam']); ?>)</div>
                </div>
                <div>
                    <div class="info-label" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Tanggal Pinjam</div>
                    <div style="font-weight: 600;"><?php echo date('d M Y', strtotime($peminjaman['tanggal_pinjam'])); ?></div>
                </div>
                <div>
                    <div class="info-label" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Rencana Pengembalian</div>
                    <div style="font-weight: 600;"><?php echo date('d M Y', strtotime($peminjaman['tanggal_kembali_rencana'])); ?></div>
                </div>
                <div>
                    <div class="info-label" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Status</div>
                    <div>
                        <?php
                            $statusClass = '';
                            $statusLabel = '';
                            switch ($peminjaman['status']) {
                                case 'dipinjam': $statusClass = 'badge-dipinjam'; $statusLabel = 'Masih Dipinjam'; break;
                                case 'sebagian_dikembalikan': $statusClass = 'badge-sebagian'; $statusLabel = 'Sebagian Dikembalikan'; break;
                                case 'dikembalikan': $statusClass = 'badge-dikembalikan'; $statusLabel = 'Dikembalikan'; break;
                            }
                        ?>
                        <span class="badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                    </div>
                </div>
                <div>
                    <div class="info-label" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Petugas Pencatat</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($peminjaman['nama_petugas']); ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Rincian Alat yang Dipinjam</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Alat</th>
                            <th>Kategori</th>
                            <th>Jumlah Dipinjam</th>
                            <th>Sudah Dikembalikan</th>
                            <th>Sisa Dipinjam</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $d): ?>
                            <?php 
                                $returned = $returnMap[$d['id']] ?? 0;
                                $sisa = $d['jumlah_dipinjam'] - $returned;
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($d['nama_alat']); ?></strong></td>
                                <td><?php echo htmlspecialchars($d['kategori']); ?></td>
                                <td><?php echo (int) $d['jumlah_dipinjam']; ?> unit</td>
                                <td style="color: var(--success);"><?php echo $returned; ?> unit</td>
                                <td style="color: <?php echo $sisa > 0 ? 'var(--warning)' : 'var(--muted)'; ?>; font-weight: 600;">
                                    <?php echo $sisa; ?> unit
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
