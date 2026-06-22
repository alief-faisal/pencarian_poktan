<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    global $conn;
    
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $role     = mysqli_real_escape_string($conn, $_POST['role']); // 'user' atau 'poktan'

    // Cek apakah email sudah terdaftar
    $cek_email = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        $error = "Email sudah terdaftar! Gunakan email lain.";
    } else {
        // Insert ke tabel users
        $sql_user = "INSERT INTO users (nama, email, password, role) VALUES ('$nama', '$email', '$password', '$role')";
        
        if (mysqli_query($conn, $sql_user)) {
            $user_id = mysqli_insert_id($conn);

            // JIKA MENDAFTAR SEBAGAI POKTAN, buatkan profile default di tabel kelompok_tani
            if ($role === 'poktan') {
                // Include email/password fields to match kelompok_tani schema
                $u = mysqli_query($conn, "SELECT email, password FROM users WHERE id = $user_id LIMIT 1");
                $urow = $u ? mysqli_fetch_assoc($u) : ['email' => '', 'password' => ''];
                $email = mysqli_real_escape_string($conn, $urow['email']);
                $pwd = mysqli_real_escape_string($conn, $urow['password']);
                mysqli_query($conn, "INSERT INTO kelompok_tani (user_id, nama_kelompok, email, password, kecamatan, nama_ketua, no_telp, akomodasi, foto_poktan, jumlah_anggota, harga_sewa, daftar_nama_petani) 
                VALUES ($user_id, '$nama', '$email', '$pwd', 'Belum Diatur', '$nama', '-', '-', 'default.jpg', 0, 0, '-')");
            }

            header("Location: login_user_poktan.php?status=registered");
            exit;
        } else {
            $error = "Gagal mendaftar: " . mysqli_error($conn);
        }
    }
}
// Tentukan role yang akan ditampilkan/di-submit: ambil dari POST (jika submit gagal) atau GET (dari register_choose.php)
$prefilled_role = 'user';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $prefilled_role = isset($_POST['role']) && in_array($_POST['role'], ['user', 'poktan']) ? $_POST['role'] : 'user';
} else {
    $prefilled_role = isset($_GET['role']) && in_array($_GET['role'], ['user', 'poktan']) ? $_GET['role'] : 'user';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Daftar Akun Baru — Sipoktan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }
    </style>
</head>

<body class="bg-[#f9fafb] text-slate-900 flex items-center justify-center min-h-screen px-4 py-8">
    <div class="bg-white p-6 rounded-lg border border-slate-200 w-full max-w-sm shadow-sm">
        <div class="text-center mb-4">
            <h2 class="text-base font-medium text-slate-900">Buat Akun Baru Sipoktan</h2>
            <p class="text-xs text-slate-400 mt-0.5">Silakan isi data diri Anda dengan benar</p>
        </div>

        <?php if(isset($error)): ?>
        <div class="bg-rose-50 border border-rose-100 text-rose-600 text-xs p-2.5 rounded mb-4"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-3 text-xs">
            <div>
                <label class="block text-slate-500 mb-1">Nama Lengkap / Nama Kelompok</label>
                <input type="text" name="nama" required placeholder="Contoh: Tani Makmur"
                    class="w-full px-3 py-2 border border-slate-300 rounded focus:outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-1">Alamat Email</label>
                <input type="email" name="email" required placeholder="name@domain.com"
                    class="w-full px-3 py-2 border border-slate-300 rounded focus:outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-1">Kata Sandi</label>
                <input type="password" name="password" required placeholder="••••••••"
                    class="w-full px-3 py-2 border border-slate-300 rounded focus:outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-1 font-semibold text-emerald-800">Mendaftar Sebagai:</label>
                <input type="hidden" name="role" value="<?= htmlspecialchars($prefilled_role) ?>">
                <div class="w-full px-3 py-2 border border-slate-300 bg-slate-50 rounded text-slate-700">
                    <?= $prefilled_role === 'poktan' ? 'Kelompok Tani / Poktan (Menawarkan Jasa Lahan)' : 'Petani / Pengguna Umum (Untuk Booking Lahan)' ?>
                </div>
            </div>
            <button type="submit"
                class="w-full bg-[#1a7431] hover:bg-[#135624] text-white font-medium py-2 rounded transition-colors">Daftar
                Sekarang</button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-400">
            Sudah punya akun? <a href="login_user_poktan.php" class="text-emerald-700 font-medium hover:underline">Masuk
                Di Sini</a>
        </div>
    </div>
</body>

</html>