<?php
$pageTitle = 'SIMANTAP - Manajemen Alat';
$currentNav = 'alat';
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
                <h2>Daftar Inventaris Alat Laboratorium</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Alat</th>
                            <th>Kategori</th>
                            <th>Spesifikasi</th>
                            <th>Total</th>
                            <th>Tersedia</th>
                            <th>Dipinjam</th>
                            <th>Rusak</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alatList)): ?>
                            <tr><td colspan="9" style="text-align: center; color: var(--muted);">Belum ada data alat.</td></tr>
                        <?php else: ?>
                            <?php foreach ($alatList as $a): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($a['nama_alat']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($a['kategori']); ?></td>
                                    <td style="font-size: 0.85rem; color: var(--muted);"><?php echo htmlspecialchars($a['spesifikasi']); ?></td>
                                    <td><?php echo (int) $a['jumlah_total']; ?></td>
                                    <td style="color: var(--success); font-weight: 600;"><?php echo (int) $a['jumlah_tersedia']; ?></td>
                                    <td><?php echo (int) ($a['jumlah_total'] - $a['jumlah_tersedia'] - $a['jumlah_rusak']); ?></td>
                                    <td style="color: var(--danger);"><?php echo (int) $a['jumlah_rusak']; ?></td>
                                    <td>
                                        <?php if ($a['is_active']): ?>
                                            <span class="badge badge-active">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($a['is_active']): ?>
                                            <a href="index.php?page=alat&action=edit&id=<?php echo $a['id']; ?>" class="btn btn-warning" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">Edit</a>
                                            <form action="index.php?page=alat&action=delete" method="POST" style="display: inline-block; margin-left: 0.3rem;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;" onclick="return confirm('Yakin nonaktifkan alat ini?');">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Tambah Alat Baru</h2>
            <form action="index.php?page=alat&action=add" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Alat</label>
                        <input type="text" name="nama_alat" placeholder="Misal: Mikroskop Optik" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <input type="text" name="kategori" placeholder="Misal: Optik, Umum, Pecah Belah" required>
                    </div>
                    <div class="form-group">
                        <label>Spesifikasi</label>
                        <input type="text" name="spesifikasi" placeholder="Keterangan teknis (opsional)">
                    </div>
                    <div class="form-group">
                        <label>Jumlah Total</label>
                        <input type="number" name="jumlah_total" min="0" value="0" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Tersedia</label>
                        <input type="number" name="jumlah_tersedia" min="0" value="0" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Rusak</label>
                        <input type="number" name="jumlah_rusak" min="0" value="0" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Alat</button>
            </form>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
