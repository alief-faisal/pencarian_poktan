<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';
$poktan_all = query("SELECT * FROM kelompok_tani ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Poktan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/data_poktan.css">
</head>

<body>

    <aside class="sidebar">
        <div>
            <div class="sidebar-brand">
                <i class="fas fa-user-shield"></i>
                <span>Admin Poktan</span>
            </div>
            <nav class="sidebar-nav">
                <a href="../index.php" class="sidebar-link">
                    <i class="fas fa-house w-5"></i> Beranda
                </a>
                <a href="dashboard.php" class="sidebar-link">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
                <a href="data_poktan.php" class="sidebar-link active">
                    <i class="fas fa-tractor"></i> Kelompok Tani
                </a>
                <a href="data_user.php" class="sidebar-link">
                    <i class="fas fa-users"></i> User Terdaftar
                </a>
                <a href="data_pesanan.php" class="sidebar-link">
                    <i class="fas fa-shopping-cart"></i> Pesanan Harian
                </a>
            </nav>
        </div>
        <a href="../auth/logout.php" class="sidebar-logout">
            <i class="fas fa-sign-out-alt"></i> Keluar Sistem
        </a>
    </aside>

    <main class="main-content">
        <header class="page-header">
            <h1 class="page-title">Manajemen Kelompok Tani</h1>
        </header>

        <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-circle-check"></i>
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-circle-exclamation"></i>
            <?= htmlspecialchars($_SESSION['flash_error']) ?>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <section class="card">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Kelompok</th>
                            <th>Ketua</th>
                            <th>Kecamatan</th>
                            <th>No Telp</th>
                            <th>Akomodasi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($poktan_all)): ?>
                        <?php foreach ($poktan_all as $p): ?>
                        <tr>
                            <td class="text-strong"><?= htmlspecialchars($p['nama_kelompok']) ?></td>
                            <td><?= htmlspecialchars($p['nama_ketua']) ?></td>
                            <td><span class="kecamatan-tag"><?= htmlspecialchars($p['kecamatan']) ?></span></td>
                            <td class="text-mono"><?= htmlspecialchars($p['no_telp']) ?></td>
                            <td class="akomodasi-value"><?= htmlspecialchars($p['akomodasi']) ?></td>
                            <td class="action-cell">
                                <form action="delete_poktan.php" method="POST"
                                    onsubmit="return confirm('Hapus kelompok tani ini? Tindakan ini tidak dapat dibatalkan.');">
                                    <input type="hidden" name="id" value="<?= intval($p['id']) ?>">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                Belum ada data kelompok tani.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

</body>

</html>