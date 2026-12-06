<?php
$pageTitle = 'SIMANTAP - Pengembalian Alat';
$currentNav = 'peminjaman';
require_once __DIR__ . '/../layouts/header.php';
?>

        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>

        <form action="index.php?page=peminjaman&action=return" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="peminjaman_id" value="<?php echo $peminjaman['id']; ?>">

            <div class="card">
                <div class="card-header">
                    <h2>Informasi Transaksi: <?php echo htmlspecialchars($peminjaman['kode_transaksi']); ?></h2>
                    <a href="index.php?page=peminjaman&action=detail&id=<?php echo $peminjaman['id']; ?>" class="btn btn-secondary">Batal</a>
                </div>
                <p>Peminjam: <strong><?php echo htmlspecialchars($peminjaman['nama_peminjam']); ?></strong> (<?php echo htmlspecialchars($peminjaman['identitas_peminjam']); ?>)</p>
            </div>

            <div class="card">
                <h2>Alat yang Dikembalikan</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Alat</th>
                                <th>Jumlah Dipinjam</th>
                                <th>Sudah Kembali</th>
                                <th>Sisa</th>
                                <th style="width: 130px;">Kondisi Baik</th>
                                <th style="width: 130px;">Kondisi Rusak</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                                <?php 
                                    $returned = $returnMap[$d['id']] ?? 0;
                                    $sisa = $d['jumlah_dipinjam'] - $returned;
                                    if ($sisa <= 0) continue;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($d['nama_alat']); ?></strong>
                                        <input type="hidden" name="detail_peminjaman_id[]" value="<?php echo $d['id']; ?>">
                                    </td>
                                    <td><?php echo $d['jumlah_dipinjam']; ?></td>
                                    <td><?php echo $returned; ?></td>
                                    <td><strong><?php echo $sisa; ?></strong></td>
                                    <td>
                                        <input type="number" name="jumlah_kondisi_baik[]" value="<?php echo $sisa; ?>" min="0" max="<?php echo $sisa; ?>">
                                    </td>
                                    <td>
                                        <input type="number" name="jumlah_kondisi_rusak[]" value="0" min="0" max="<?php echo $sisa; ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h2>Informasi Tambahan</h2>
                <div class="form-group">
                    <label>Keterangan (Opsional)</label>
                    <textarea name="keterangan" rows="3" placeholder="Misal: Dikembalikan tepat waktu, ada sedikit goresan, dll."></textarea>
                </div>
            </div>

            <div style="margin-top: 1rem;">
                <button type="submit" class="btn btn-primary">Simpan Pengembalian</button>
                <a href="index.php?page=peminjaman&action=detail&id=<?php echo $peminjaman['id']; ?>" class="btn btn-secondary">Batal</a>
            </div>
        </form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
