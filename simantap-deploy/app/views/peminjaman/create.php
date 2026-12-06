<?php
$pageTitle = 'SIMANTAP - Catat Peminjaman';
$currentNav = 'peminjaman';
require_once __DIR__ . '/../layouts/header.php';
?>

        <form action="index.php?page=peminjaman&action=store" method="POST" id="formPeminjaman">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <div class="card">
                <h2>1. Data Peminjam</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Peminjam</label>
                        <input type="text" name="nama_peminjam" placeholder="Nama mahasiswa/praktikan" required>
                    </div>
                    <div class="form-group">
                        <label>Identitas (NIM/No. KTP)</label>
                        <input type="text" name="identitas_peminjam" placeholder="Nomor identitas peminjam" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Pinjam</label>
                        <input type="date" name="tanggal_pinjam" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Kembali Rencana</label>
                        <input type="date" name="tanggal_kembali_rencana" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>2. Detail Alat yang Dipinjam</h2>
                <button type="button" class="btn btn-primary" onclick="addAlatRow()" style="margin-bottom: 1rem;">+ Tambah Alat</button>
                <div class="table-responsive">
                    <table id="tableAlat">
                        <thead>
                            <tr>
                                <th style="width: 50%;">Pilih Alat</th>
                                <th style="width: 25%;">Jumlah Dipinjam</th>
                                <th style="width: 25%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Rows added dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; align-items: center;">
                <button type="submit" class="btn btn-primary">Simpan Transaksi Peminjaman</button>
                <a href="index.php?page=peminjaman" class="btn btn-secondary">Batal</a>
            </div>
        </form>

    <script>
        const alatList = <?php echo json_encode(array_map(function($a) {
            return [
                'id' => $a['id'],
                'nama' => $a['nama_alat'],
                'kategori' => $a['kategori'],
                'tersedia' => $a['jumlah_tersedia']
            ];
        }, $alatList)); ?>;

        let rowIndex = 0;
        function addAlatRow() {
            const tbody = document.querySelector('#tableAlat tbody');
            const tr = document.createElement('tr');
            tr.id = 'row-' + rowIndex;

            let options = '<option value="">-- Pilih Alat --</option>';
            alatList.forEach(a => {
                options += `<option value="${a.id}" data-tersedia="${a.tersedia}">${a.nama} (${a.kategori}) - Stok: ${a.tersedia}</option>`;
            });

            tr.innerHTML = `
                <td>
                    <select name="alat_id[]" class="alat-select" required>
                        ${options}
                    </select>
                </td>
                <td>
                    <input type="number" name="jumlah_dipinjam[]" min="1" value="1" required>
                </td>
                <td>
                    <button type="button" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;" onclick="removeRow('row-${rowIndex}')">Hapus</button>
                </td>
            `;

            tbody.appendChild(tr);
            rowIndex++;
        }

        function removeRow(id) {
            const row = document.getElementById(id);
            if (row) row.remove();
        }

        document.addEventListener('DOMContentLoaded', function() {
            addAlatRow();
        });
    </script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
