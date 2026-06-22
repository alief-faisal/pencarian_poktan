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
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="bg-gray-100 font-sans antialiased flex">

    <!-- SIDEBAR -->
    <aside
        class="w-64 bg-slate-900 text-slate-300 min-h-screen p-5 flex flex-col justify-between fixed left-0 top-0 shadow-xl">
        <div>
            <div class="flex items-center gap-3 mb-8 px-2">
                <i class="fas fa-user-shield text-emerald-500 text-2xl"></i>
                <span class="text-white font-bold text-lg ">Admin Poktan</span>
            </div>
            <nav class="space-y-1">
                <a href="dashboard.php"
                    class="flex items-center gap-3 bg-emerald-600 text-white px-4 py-3 rounded-xl font-medium transition duration-200 shadow-sm">
                    <i class="fas fa-chart-pie w-5"></i> Dashboard
                </a>
                <a href="data_poktan.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition duration-200">
                    <i class="fas fa-tractor w-5"></i> Kelompok Tani
                </a>
                <a href="data_user.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition duration-200">
                    <i class="fas fa-users w-5"></i> User Terdaftar
                </a>
                <a href="data_pesanan.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition duration-200">
                    <i class="fas fa-shopping-cart w-5"></i> Pesanan Harian
                </a>
            </nav>
        </div>
        <a href="../auth/logout.php"
            class="flex items-center gap-3 hover:bg-red-900/40 text-red-400 px-4 py-3 rounded-xl font-medium transition duration-200">
            <i class="fas fa-sign-out-alt w-5"></i> Keluar Sistem
        </a>
    </aside>

    <!-- CONTENT -->
    <main class="flex-1 ml-64 p-8 min-h-screen">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Dashboard Ringkasan</h1>
            <div class="text-sm font-semibold text-slate-500"><?= date('D, d M Y') ?></div>
        </header>

        <!-- Statistik Cards -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div
                class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex items-center justify-between hover:shadow-md transition duration-200">
                <div>
                    <span class="block text-xs text-gray-500 font-semibold uppercase  r">Total POKTAN</span>
                    <span class="text-3xl font-black text-gray-900"><?= $total_poktan ?></span>
                </div>
                <div
                    class="bg-emerald-100 h-12 w-12 rounded-xl flex items-center justify-center text-emerald-600 text-xl">
                    <i class="fas fa-tractor"></i>
                </div>
            </div>

            <div
                class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex items-center justify-between hover:shadow-md transition duration-200">
                <div>
                    <span class="block text-xs text-gray-500 font-semibold uppercase  r">User
                        Terdaftar</span>
                    <span class="text-3xl font-black text-gray-900"><?= $total_user ?></span>
                </div>
                <div class="bg-blue-100 h-12 w-12 rounded-xl flex items-center justify-center text-blue-600 text-xl">
                    <i class="fas fa-users"></i>
                </div>
            </div>

            <div
                class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex items-center justify-between hover:shadow-md transition duration-200">
                <div>
                    <span class="block text-xs text-gray-500 font-semibold uppercase  r">Total
                        Pesanan</span>
                    <span class="text-3xl font-black text-gray-900"><?= $total_pesanan ?></span>
                </div>
                <div class="bg-amber-100 h-12 w-12 rounded-xl flex items-center justify-center text-amber-600 text-xl">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
        </section>

        <!-- Tabel Distribusi -->
        <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h2 class="text-lg font-bold text-gray-900 mb-4">
                <i class="fas fa-map-location-dot text-emerald-600 mr-2"></i>
                Distribusi Kelompok Tani per Kecamatan
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-gray-700 uppercase text-xs font-semibold  r border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4">Kecamatan</th>
                            <th class="px-6 py-4 text-center">Jumlah Kelompok Tani</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if(!empty($distribusi_kecamatan)): ?>
                        <?php foreach($distribusi_kecamatan as $dist): ?>
                        <tr class="hover:bg-gray-50 transition duration-150">
                            <td class="px-6 py-4 font-semibold text-gray-900">
                                <?= htmlspecialchars($dist['kecamatan']) ?>
                            </td>
                            <td class="px-6 py-4 text-center font-bold text-emerald-600">
                                <?= intval($dist['jumlah']) ?> Kelompok
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="2" class="px-6 py-8 text-center text-gray-400 italic">
                                <i class="fas fa-inbox text-2xl block mb-2"></i>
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