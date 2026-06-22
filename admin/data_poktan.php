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
    <title>Manajemen Data Poktan</title>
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
                    class="flex items-center gap-3 bg-emerald-600 text-white px-4 py-3 rounded-xl font-medium transition shadow-sm">
                    <i class="fas fa-tractor w-5"></i> Kelompok Tani
                </a>
                <a href="data_user.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition">
                    <i class="fas fa-users w-5"></i> User Terdaftar
                </a>
                <a href="data_pesanan.php"
                    class="flex items-center gap-3 hover:bg-slate-800 px-4 py-3 rounded-xl font-medium transition">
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
        <h1 class="text-3xl font-black text-slate-800 mb-6">Manajemen Kelompok Tani</h1>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-700 uppercase text-xs border-b">
                    <tr>
                        <th class="px-6 py-4 font-bold">Nama Kelompok</th>
                        <th class="px-6 py-4 font-bold">Ketua</th>
                        <th class="px-6 py-4 font-bold">Kecamatan</th>
                        <th class="px-6 py-4 font-bold">No Telp</th>
                        <th class="px-6 py-4 font-bold">Akomodasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($poktan_all as $p): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-bold text-gray-900"><?= $p['nama_kelompok'] ?></td>
                        <td class="px-6 py-4 font-medium"><?= $p['nama_ketua'] ?></td>
                        <td class="px-6 py-4"><span
                                class="bg-slate-100 text-slate-800 text-xs font-semibold px-2.5 py-1 rounded-md"><?= $p['kecamatan'] ?></span>
                        </td>
                        <td class="px-6 py-4 font-mono text-xs"><?= $p['no_telp'] ?></td>
                        <td class="px-6 py-4 text-emerald-600 font-bold"><?= $p['akomodasi'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>

</html>