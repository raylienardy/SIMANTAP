<?php
$pageTitle = 'SIMANTAP - Edit Alat';
$currentNav = 'alat';
require_once __DIR__ . '/../layouts/header.php';
?>

        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <div class="card-header">
                <h2>Ubah Data: <?php echo htmlspecialchars($alat['nama_alat']); ?></h2>
                <a href="index.php?page=alat" class="btn btn-secondary">Kembali</a>
            </div>
            <form action="index.php?page=alat&action=update" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="id" value="<?php echo $alat['id']; ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Alat</label>
                        <input type="text" name="nama_alat" value="<?php echo htmlspecialchars($alat['nama_alat']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <input type="text" name="kategori" value="<?php echo htmlspecialchars($alat['kategori']); ?>" required>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label>Spesifikasi</label>
                        <input type="text" name="spesifikasi" value="<?php echo htmlspecialchars($alat['spesifikasi']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Jumlah Total</label>
                        <input type="number" name="jumlah_total" min="0" value="<?php echo (int) $alat['jumlah_total']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Tersedia</label>
                        <input type="number" name="jumlah_tersedia" min="0" value="<?php echo (int) $alat['jumlah_tersedia']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Rusak</label>
                        <input type="number" name="jumlah_rusak" min="0" value="<?php echo (int) $alat['jumlah_rusak']; ?>" required>
                    </div>
                </div>

                <div style="display: flex; gap: 0.75rem;">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="index.php?page=alat" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
