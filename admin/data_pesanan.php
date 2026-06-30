<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';

$orders = query("SELECT pemesanan.*, users.nama as nama_pembeli, kelompok_tani.nama_kelompok 
                 FROM pemesanan 
                 JOIN users ON pemesanan.user_id = users.id 
                 JOIN kelompok_tani ON pemesanan.poktan_id = kelompok_tani.id 
                 ORDER BY pemesanan.tanggal_pesan DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logistik Pemesanan Harian</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/data_pesanan.css">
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
                <a href="data_user.php" class="sidebar-link">
                    <i class="fas fa-users"></i> User Terdaftar
                </a>
                <a href="data_pesanan.php" class="sidebar-link active">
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
            <h1 class="page-title">Pemesanan Per Hari</h1>
        </header>

        <section class="card">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal Kirim</th>
                            <th>Pembeli / User</th>
                            <th>Kelompok Tani</th>
                            <th>Volume Pesanan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                Hari ini belum ada pesanan masuk.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td class="text-mono text-strong"><?= htmlspecialchars($o['tanggal_pesan']) ?></td>
                            <td><?= htmlspecialchars($o['nama_pembeli']) ?></td>
                            <td class="text-strong"><?= htmlspecialchars($o['nama_kelompok']) ?></td>
                            <td class="volume-value"><?= htmlspecialchars($o['jumlah_kuintal']) ?> Kuintal</td>
                            <td><span class="status-badge"><?= htmlspecialchars($o['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

</body>

</html>