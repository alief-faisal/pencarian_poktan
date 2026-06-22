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
    <title>Logistik Pemesanan Harian</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="bg-gray-100 font-sans flex">

    <!-- SIDEBAR -->
    <aside class="w-64 bg-slate-900 text-slate-300 min-h-screen p-5 flex flex-col justify-between fixed left-0 top-0">
        <div>
            <div class="flex items-center gap-3 mb-8 px-2">
                <i class="fas fa-user-shield text-emerald-500 text-2xl"></i>
                <span class="text-white font-bold text-lg">Admin Poktan</span>
            </div>
            <nav class="space-y-1">
                <a href="dashboard.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition">
                    <i class="fas fa-chart-pie w-5"></i> Dashboard
                </a>
                <a href="data_poktan.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition">
                    <i class="fas fa-tractor w-5"></i> Kelompok Tani
                </a>
                <a href="data_user.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition">
                    <i class="fas fa-users w-5"></i> User Terdaftar
                </a>
                <a href="data_pesanan.php"
                    class="flex items-center gap-3 bg-emerald-600 text-white px-4 py-3 rounded-xl font-medium transition shadow-sm">
                    <i class="fas fa-shopping-cart w-5"></i> Pesanan Harian
                </a>
            </nav>
        </div>
        <a href="../auth/logout.php"
            class="flex items-center gap-3 hover:bg-red-900/40 text-red-400 px-4 py-3 rounded-xl font-medium transition">
            <i class="fas fa-sign-out-alt w-5"></i> Keluar Sistem
        </a>
    </aside>

    <!-- CONTENT -->
    <main class="flex-1 ml-64 p-8">
        <h1 class="text-3xl font-black text-slate-800 mb-6">Log Pemesanan Padi Per Hari</h1>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-700 uppercase text-xs border-b">
                    <tr>
                        <th class="px-6 py-4 font-bold">Tanggal Kirim</th>
                        <th class="px-6 py-4 font-bold">Pembari/User</th>
                        <th class="px-6 py-4 font-bold">Kelompok Tani</th>
                        <th class="px-6 py-4 font-bold">Volume Pesanan</th>
                        <th class="px-6 py-4 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if(empty($orders)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-8 text-gray-400 font-medium">Hari ini belum ada pesanan
                            masuk.</td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach($orders as $o): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-mono text-xs text-gray-900 font-bold"><?= $o['tanggal_pesan'] ?></td>
                        <td class="px-6 py-4 font-medium text-gray-800"><?= $o['nama_pembeli'] ?></td>
                        <td class="px-6 py-4 font-medium text-emerald-700"><?= $o['nama_kelompok'] ?></td>
                        <td class="px-6 py-4 font-bold text-gray-900"><?= $o['jumlah_kuintal'] ?> Kuintal</td>
                        <td class="px-6 py-4">
                            <span
                                class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-1 rounded-full uppercase  ">
                                <?= $o['status'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>

</html>