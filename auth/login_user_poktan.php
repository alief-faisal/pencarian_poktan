<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    global $conn; 
    
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];
            
            // REDIRECT BERDASARKAN HAK AKSES SISTEM
            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($user['role'] === 'poktan') {
                // Redirect to poktan panel (note: file is named dahboard.php)
                header("Location: ../poktan/dahboard.php");
            } else {
                header("Location: ../index.php");
            }
            exit;
        }
    }
    $error = "Kredensial akun tidak ditemukan. Periksa kembali email dan sandi Anda.";
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Masuk — Sipoktan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }
    </style>
</head>

<body class="bg-[#f9fafb] text-slate-900 flex items-center justify-center min-h-screen px-4">
    <div class="bg-white p-6 rounded-lg border border-slate-200 w-full max-w-sm shadow-sm">
        <div class="text-center mb-6">
            <h2 class="text-base font-medium text-slate-900 tracking-tight">Login Pengguna</h2>
            <p class="text-xs text-slate-400 mt-0.5">Masuk ke sistem Sipoktan</p>
        </div>

        <?php if(isset($_GET['status']) && $_GET['status'] == 'registered'): ?>
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs p-3 rounded mb-4">Registrasi
            sukses! Silakan login.</div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
        <div class="bg-rose-50 border border-rose-100 text-rose-600 text-xs p-3 rounded mb-4"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-4 text-xs">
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
            <button type="submit"
                class="w-full bg-[#1a7431] hover:bg-[#135624] text-white font-medium py-2 rounded transition-colors">Masuk
                Aplikasi</button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-400">
            Belum punya akun? <a href="register_user.php" class="text-emerald-700 font-medium hover:underline">Daftar
                Akun Baru</a>
        </div>
    </div>
</body>

</html>