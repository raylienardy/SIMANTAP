<?php
$pageTitle = 'SIMANTAP - Login';
$currentNav = 'login';
require_once __DIR__ . '/../layouts/header.php';
?>

        <div style="display: flex; align-items: center; justify-content: center; min-height: 70vh;">
            <div class="card" style="width: 100%; max-width: 400px; padding: 2.5rem;">
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <h1 style="color: var(--primary); font-size: 1.8rem; margin-bottom: 0.25rem;">SIMANTAP</h1>
                    <p style="color: var(--muted); font-size: 0.9rem;">Sistem Manajemen Peminjaman Alat Lab</p>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="index.php?page=login" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Masuk</button>
                </form>
            </div>
        </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
