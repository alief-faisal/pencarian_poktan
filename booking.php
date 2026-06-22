<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id'])) {
    header("Location: auth/login_user_poktan.php");
    exit;
}

// Hanya role 'user' yang boleh melakukan booking
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    $error = 'Hanya akun Petani / Pengguna Umum yang dapat membuat booking.';
}

$poktan_id = isset($_GET['poktan_id']) ? intval($_GET['poktan_id']) : 0;
$user_id = $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tgl = mysqli_real_escape_string($conn, $_POST['tanggal']);
    
    if (!isset($error)) {
        $insert = mysqli_query($conn, "INSERT INTO bookings (user_id, poktan_id, tanggal_booking) VALUES ($user_id, $poktan_id, '$tgl')");
        if ($insert) {
            // notify poktan owner via messages table (so they see unread chat/notification)
            $success = "Pengajuan jadwal berhasil dikirimkan ke pihak kelompok tani.";
            // find owner user_id for this poktan
            $owner_q = mysqli_query($conn, "SELECT user_id, nama_kelompok FROM kelompok_tani WHERE id = $poktan_id LIMIT 1");
            if ($owner_q && mysqli_num_rows($owner_q) > 0) {
                $owner_row = mysqli_fetch_assoc($owner_q);
                $owner_id = intval($owner_row['user_id']);
                $poktan_name = mysqli_real_escape_string($conn, $owner_row['nama_kelompok']);
                if ($owner_id > 0) {
                    $user_name = isset($_SESSION['nama']) ? mysqli_real_escape_string($conn, $_SESSION['nama']) : 'Pengguna';
                    $msg = "Permintaan booking pada poktan: $poktan_name. Tanggal: $tgl. Pengaju: $user_name (user id: $user_id).";
                    mysqli_query($conn, "INSERT INTO messages (sender_id, receiver_id, message_text) VALUES ($user_id, $owner_id, '" . mysqli_real_escape_string($conn, $msg) . "')");
                }
            }
        } else {
            $error = "Terjadi kegagalan memproses pengajuan jadwal booking.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Formulir Booking Hasil Tani</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-['Inter'] text-xs text-slate-800 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white border border-slate-200 rounded-lg p-6 max-w-sm w-full shadow-sm">
        <h2 class="text-sm font-medium text-slate-900 mb-1">Form Jadwal Booking Hasil Panen</h2>
        <p class="text-slate-400 mb-4">Pilih jadwal waktu temu konfirmasi stok ketersediaan gabah/padi.</p>

        <?php if(isset($success)): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-600 p-3 rounded mb-4"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-slate-500 mb-1">Rencana Tanggal Pengambilan / Pertemuan</label>
                <input type="date" name="tanggal" required
                    class="w-full px-3 py-2 border border-slate-300 rounded focus:outline-none focus:border-emerald-600">
            </div>
            <button type="submit"
                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-2 rounded font-medium transition-colors">Kirim
                Pengajuan</button>
        </form>
        <div class="mt-4 pt-3 border-t border-slate-100 text-center">
            <a href="index.php" class="text-slate-400 hover:text-slate-600">Kembali ke Beranda</a>
        </div>
    </div>
</body>

</html>