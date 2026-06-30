<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';
$users_all = query("SELECT * FROM users WHERE role = 'user' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data User</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/data_user.css">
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
                <a href="data_poktan.php" class="sidebar-link">
                    <i class="fas fa-tractor"></i> Kelompok Tani
                </a>
                <a href="data_user.php" class="sidebar-link active">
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
            <h1 class="page-title">Manajemen User Terdaftar</h1>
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
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>No Telp</th>
                            <th>Kecamatan</th>
                            <th>Umur</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users_all)): ?>
                        <?php foreach ($users_all as $u): ?>
                        <tr>
                            <td class="text-strong"><?= htmlspecialchars($u['nama']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td class="text-mono"><?= htmlspecialchars($u['no_telp']) ?></td>
                            <td><?= htmlspecialchars($u['lokasi_kecamatan']) ?></td>
                            <td class="umur-value"><?= intval($u['umur']) ?> Tahun</td>
                            <td class="action-cell">
                                <form action="delete_user.php" method="POST"
                                    onsubmit="return confirm('Hapus user ini? Tindakan ini tidak dapat dibatalkan.');">
                                    <input type="hidden" name="id" value="<?= intval($u['id']) ?>">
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
                                Belum ada user terdaftar.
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