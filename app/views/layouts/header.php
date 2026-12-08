<?php
// app/views/layouts/header.php
if (!isset($pageTitle)) { $pageTitle = 'SIMANTAP'; }
$currentNav = $currentNav ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --bg: #f3f4f6;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --success: #059669;
            --danger: #dc2626;
            --warning: #d97706;
            --info: #2563eb;
            --radius: 8px;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; line-height: 1.5; }
        
        /* Navbar */
        .navbar { background: var(--primary); color: white; padding: 0 2rem; height: 64px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        .navbar h1 { font-size: 1.25rem; font-weight: 600; letter-spacing: 0.5px; }
        .nav-links { display: flex; gap: 0.5rem; align-items: center; height: 100%; }
        .nav-links a { color: rgba(255,255,255,0.85); text-decoration: none; font-weight: 500; font-size: 0.925rem; padding: 0.5rem 0.75rem; border-radius: var(--radius); transition: all 0.2s; height: 40px; display: flex; align-items: center; }
        .nav-links a:hover, .nav-links a.active { color: white; background: var(--primary-dark); }
        .nav-user { margin-left: 1rem; padding-left: 1rem; border-left: 1px solid rgba(255,255,255,0.2); font-size: 0.9rem; color: rgba(255,255,255,0.9); display: flex; align-items: center; gap: 0.75rem; }
        .nav-user a { color: #fca5a5; background: transparent; padding: 0.3rem 0.6rem; border-radius: 4px; }
        .nav-user a:hover { background: rgba(220, 38, 38, 0.2); color: white; }

        /* Container */
        .container { padding: 2rem; flex: 1; max-width: 1200px; width: 100%; margin: 0 auto; }

        /* Card */
        .card { background: var(--card); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow); border: 1px solid var(--border); margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border); }
        .card-header h2 { font-size: 1.1rem; font-weight: 600; color: var(--text); }
        .card h2 { font-size: 1.1rem; font-weight: 600; color: var(--text); margin-bottom: 1rem; }

        /* Tables */
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.925rem; }
        th, td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--border); }
        th { background: #f9fafb; font-weight: 600; color: var(--muted); font-size: 0.825rem; text-transform: uppercase; letter-spacing: 0.5px; }
        tr:hover { background: #fcfcfc; }

        /* Buttons */
        .btn { padding: 0.5rem 1rem; border-radius: var(--radius); text-decoration: none; font-weight: 500; font-size: 0.9rem; cursor: pointer; border: 1px solid transparent; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; transition: background 0.2s, border-color 0.2s; }
        .btn-primary { background: var(--primary); color: white; border-color: var(--primary); }
        .btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }
        .btn-secondary { background: white; color: var(--text); border-color: #d1d5db; }
        .btn-secondary:hover { background: #f3f4f6; }
        .btn-success { background: #d1fae5; color: var(--success); border-color: #a7f3d0; }
        .btn-success:hover { background: #a7f3d0; }
        .btn-warning { background: #fef3c7; color: var(--warning); border-color: #fcd34d; }
        .btn-warning:hover { background: #fde68a; }
        .btn-danger { background: #fee2e2; color: var(--danger); border-color: #fecaca; }
        .btn-danger:hover { background: #fecaca; }

        /* Forms */
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .form-group { display: flex; flex-direction: column; margin-bottom: 1rem; }
        label { font-size: 0.875rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text); }
        input, select, textarea { padding: 0.6rem 0.8rem; border: 1px solid #d1d5db; border-radius: var(--radius); font-size: 0.95rem; background: white; color: var(--text); outline: none; transition: border-color 0.2s, box-shadow 0.2s; width: 100%; }
        input:focus, select:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1); }

        /* Alerts & Badges */
        .alert { padding: 0.85rem 1rem; border-radius: var(--radius); margin-bottom: 1.25rem; font-weight: 500; font-size: 0.925rem; }
        .alert-success { background: #d1fae5; color: var(--success); border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: var(--danger); border: 1px solid #fecaca; }
        
        .badge { padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; display: inline-block; text-align: center; }
        .badge-active, .badge-dikembalikan { background: #d1fae5; color: var(--success); }
        .badge-inactive, .badge-danger { background: #fee2e2; color: var(--danger); }
        .badge-dipinjam { background: #dbeafe; color: var(--info); }
        .badge-sebagian { background: #fef3c7; color: var(--warning); }

        /* Utilities */
        .flex-between { display: flex; justify-content: space-between; align-items: center; }
        .mb-4 { margin-bottom: 1.5rem; }
        
        /* Responsive Mobile */
        @media(max-width: 768px) {
            .navbar { padding: 0 1rem; height: auto; padding-top: 0.75rem; padding-bottom: 0.75rem; flex-direction: column; gap: 0.75rem; }
            .nav-links { flex-wrap: wrap; justify-content: center; height: auto; }
            .container { padding: 1rem; }
            .nav-user { border-left: none; border-top: 1px solid rgba(255,255,255,0.2); padding-left: 0; padding-top: 0.5rem; width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>SIMANTAP</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="nav-links">
            <a href="index.php?page=dashboard" class="<?php echo $currentNav === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
            <a href="index.php?page=alat" class="<?php echo $currentNav === 'alat' ? 'active' : ''; ?>">Alat Laboratorium</a>
            <a href="index.php?page=peminjaman" class="<?php echo $currentNav === 'peminjaman' ? 'active' : ''; ?>">Peminjaman</a>
            <a href="index.php?page=pengembalian" class="<?php echo $currentNav === 'pengembalian' ? 'active' : ''; ?>">Riwayat Pengembalian</a>
            <div class="nav-user">
                <span>Halo, <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Petugas'); ?></strong></span>
                <form action="index.php?page=logout" method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                    <button type="submit" style="background: transparent; border: none; color: #fca5a5; cursor: pointer; padding: 0.3rem 0.6rem; border-radius: 4px; font-weight: 500; font-size: 0.9rem;">Keluar</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </nav>
    <main class="container">
