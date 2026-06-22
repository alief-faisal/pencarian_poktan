<?php
session_start();
if (isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Jenis Pendaftaran — Sipoktan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }
    </style>
</head>

<body class="bg-[#f9fafb] text-slate-900 flex items-center justify-center min-h-screen px-4">
    <div class="bg-white p-6 rounded-lg border border-slate-200 w-full max-w-md shadow-sm text-center">

        <div class="mb-6">
            <h2 class="text-base font-bold text-slate-800 tracking-tight">Selamat Datang di Sipoktan</h2>
            <p class="text-xs text-slate-400 mt-1">Silakan pilih jenis akun pendaftaran Anda untuk melanjutkan</p>
        </div>

        <div class="space-y-3">
            <!-- Pilihan 1: Sebagai User Umum / Petani -->
            <a href="register_user.php"
                class="flex items-center gap-4 p-4 border border-slate-200 rounded-lg hover:border-emerald-600 hover:bg-emerald-50/30 transition-all text-left group">
                <div
                    class="bg-emerald-100 text-emerald-700 h-10 w-10 rounded-full flex items-center justify-center text-sm group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-slate-800">Daftar sebagai Petani / Umum</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Untuk mencari, melihat detail, dan melakukan booking
                        kelompok tani.</p>
                </div>
            </a>

            <!-- Pilihan 2: Sebagai Kelompok Tani (Poktan) -->
            <a href="register_poktan.php"
                class="flex items-center gap-4 p-4 border border-slate-200 rounded-lg hover:border-emerald-600 hover:bg-emerald-50/30 transition-all text-left group">
                <div
                    class="bg-amber-100 text-amber-700 h-10 w-10 rounded-full flex items-center justify-center text-sm group-hover:bg-amber-700 group-hover:text-white transition-colors">
                    <i class="fas fa-tractor"></i>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-slate-800">Daftar sebagai Kelompok Tani</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Daftarkan kelompok Anda untuk menawarkan jasa
                        penanganan lahan.</p>
                </div>
            </a>
        </div>

        <div class="mt-6 pt-4 border-t border-slate-100 text-xs text-slate-400">
            Sudah memiliki akun? <a href="login_user_poktan.php"
                class="text-[#1a7431] font-medium hover:underline">Masuk Aplikasi</a>
        </div>
    </div>
</body>

</html>