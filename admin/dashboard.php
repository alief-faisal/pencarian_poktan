<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';

$total_poktan = query("SELECT COUNT(*) as total FROM kelompok_tani")[0]['total'];
$total_user = query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")[0]['total'];
$total_pesanan = query("SELECT COUNT(*) as total FROM pemesanan")[0]['total'];
$distribusi_kecamatan = query("SELECT kecamatan, COUNT(*) as jumlah FROM kelompok_tani GROUP BY kecamatan");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Kontrol Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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
                <a href="dashboard.php" class="sidebar-link active">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
                <a href="data_poktan.php" class="sidebar-link">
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
            <h1 class="page-title">Dashboard Ringkasan</h1>
            <div class="page-date"><?= date('D, d M Y') ?></div>
        </header>

        <section class="stat-grid">
            <div class="stat-card">
                <div>
                    <span class="stat-label">Total POKTAN</span>
                    <span class="stat-value"><?= $total_poktan ?></span>
                </div>
                <div class="stat-icon stat-icon-green">
                    <i class="fas fa-tractor"></i>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <span class="stat-label">User Terdaftar</span>
                    <span class="stat-value"><?= $total_user ?></span>
                </div>
                <div class="stat-icon stat-icon-blue">
                    <i class="fas fa-users"></i>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <span class="stat-label">Total Pesanan</span>
                    <span class="stat-value"><?= $total_pesanan ?></span>
                </div>
                <div class="stat-icon stat-icon-amber">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <i class="fas fa-map-location-dot"></i>
                Distribusi Kelompok Tani per Kecamatan
            </div>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kecamatan</th>
                            <th class="text-center">Jumlah Kelompok Tani</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($distribusi_kecamatan)): ?>
                        <?php foreach ($distribusi_kecamatan as $dist): ?>
                        <tr>
                            <td class="text-strong"><?= htmlspecialchars($dist['kecamatan']) ?></td>
                            <td class="text-center badge-green"><?= intval($dist['jumlah']) ?> Kelompok</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="2" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                Belum ada data kecamatan.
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