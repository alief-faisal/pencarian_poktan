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
    <title>Pilih Jenis Pendaftaran</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }
    </style>
</head>

<body class="bg-slate-50 text-slate-900 flex items-center justify-center min-h-screen px-4 antialiased">

    <div class="bg-white p-8 rounded-2xl border border-slate-200 w-full max-w-md shadow-sm">

        <!-- Header -->
        <div class="text-center mb-8">
            <h2 class="text-xl font-bold text-slate-900 tracking-tight">Selamat Datang</h2>
            <p class="text-sm text-slate-500 mt-2">Silakan pilih jenis akun pendaftaran Anda untuk melanjutkan akses
                layanan</p>
        </div>

        <!-- Kontainer Pilihan -->
        <div class="space-y-4">

            <!-- Pilihan 1: Sebagai User Umum / Petani -->
            <a href="register_user.php"
                class="flex items-start gap-4 p-5 border border-slate-200 rounded-xl hover:bg-emerald-50/20 transition-all duration-200 text-left group">

                <div
                    class="bg-emerald-50 text-emerald-600 h-14 w-14 rounded-xl flex items-center justify-center shrink-0 p-2.5">
                    <object data="../assets/images/icons/user.svg" type="image/svg+xml"
                        class="w-full h-full pointer-events-none"></object>
                </div>

                <div class="space-y-1 pt-1">
                    <h3 class="text-sm font-semibold text-slate-800 group-hover:text-emerald-700 transition-colors">
                        Daftar sebagai Petani / Umum
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Cari kelompok tani, lihat detail layanan, dan lakukan booking penanganan lahan dengan mudah.
                    </p>
                </div>
            </a>

            <!-- Pilihan 2: Sebagai Kelompok Tani (Poktan) -->
            <a href="register_poktan.php"
                class="flex items-start gap-4 p-5 border border-slate-200 rounded-xl hover:bg-emerald-50/20 transition-all duration-200 text-left group">

                <div
                    class="bg-emerald-50 text-emerald-600 h-14 w-14 rounded-xl flex items-center justify-center shrink-0 p-2.5">
                    <object data="../assets/images/icons/farmer.svg" type="image/svg+xml"
                        class="w-full h-full pointer-events-none"></object>
                </div>

                <div class="space-y-1 pt-1">
                    <h3 class="text-sm font-semibold text-slate-800 group-hover:text-emerald-700 transition-colors">
                        Daftar sebagai Kelompok Tani
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Daftarkan kelompok Anda secara resmi untuk menawarkan jasa manajemen dan penanganan lahan
                        pertanian.
                    </p>
                </div>
            </a>

        </div>

        <!-- Bagian Bawah Card (Sudah Memiliki Akun) -->
        <div class="mt-8 pt-5 border-t border-slate-100 text-center text-sm text-slate-500">
            Sudah memiliki akun?
            <a href="login_user_poktan.php"
                class="text-emerald-600 font-semibold hover:text-emerald-700 hover:underline transition-colors ml-1">
                Masuk disini
            </a>
        </div>

        <!-- Tombol Beranda Modern (Di bawah navigasi masuk) -->
        <div class="mt-4 text-center">
            <a href="../index.php"
                class="inline-flex items-center gap-2 text-xs font-medium text-slate-500 hover:text-slate-600 hover:underline transition-colors py-1.5 px-3">
                <!-- Ikon Panah Kiri minimalis menggunakan SVG inline bawaan Tailwind -->
                Kembali ke Beranda
            </a>
        </div>

    </div>

</body>

</html>