<?php
$pageTitle = 'SIMANTAP - Detail Pengembalian';
$currentNav = 'pengembalian';
require_once __DIR__ . '/../layouts/header.php';
?>

        <div class="card">
            <div class="card-header">
                <h2>Informasi Sesi Pengembalian</h2>
                <a href="index.php?page=pengembalian" class="btn btn-secondary">Kembali ke Riwayat</a>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Kode Transaksi</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($pengembalian['kode_transaksi']); ?></div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Peminjam</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($pengembalian['nama_peminjam']); ?></div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Waktu Pengembalian</div>
                    <div style="font-weight: 600;"><?php echo date('d M Y H:i', strtotime($pengembalian['tanggal_pengembalian'])); ?></div>
                </div>
                <div>
                    <div style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Petugas Penerima</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($pengembalian['nama_petugas']); ?></div>
                </div>
                <div style="grid-column: 1 / -1;">
                    <div style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">Keterangan</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($pengembalian['keterangan'] ?: '-'); ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Daftar Alat yang Dikembalikan</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Alat</th>
                            <th>Kategori</th>
                            <th style="text-align: center;">Kondisi Baik</th>
                            <th style="text-align: center;">Kondisi Rusak</th>
                            <th style="text-align: center;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $d): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($d['nama_alat']); ?></strong></td>
                                <td><?php echo htmlspecialchars($d['kategori']); ?></td>
                                <td style="text-align: center; color: var(--success); font-weight: 600;"><?php echo (int) $d['jumlah_kondisi_baik']; ?> unit</td>
                                <td style="text-align: center; color: var(--danger);"><?php echo (int) $d['jumlah_kondisi_rusak']; ?> unit</td>
                                <td style="text-align: center; font-weight: 600;"><?php echo (int)($d['jumlah_kondisi_baik'] + $d['jumlah_kondisi_rusak']); ?> unit</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="margin-top: 1rem;">
            <a href="index.php?page=peminjaman&action=detail&id=<?php echo $pengembalian['peminjaman_id']; ?>" class="btn btn-secondary">Lihat Status Peminjaman Keseluruhan</a>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
