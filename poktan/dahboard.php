<?php
session_start();
// Proteksi halaman: Hanya akun ber-role 'poktan' yang boleh masuk ke panel ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'poktan') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';
global $conn;

$user_id = intval($_SESSION['id']);

// Ambil profil kelompok tani milik user yang sedang login
$poktan = query("SELECT * FROM kelompok_tani WHERE user_id = $user_id");
if (empty($poktan)) {
    // Jika data kelompok belum terbuat, coba buat data default secara aman.
    $owner_name = mysqli_real_escape_string($conn, $_SESSION['nama'] ?? 'Pemilik');
    // Fetch user email/password to populate kelompok_tani required fields
    $u = query("SELECT email, password FROM users WHERE id = $user_id LIMIT 1");
    $u = !empty($u) ? $u[0] : ['email' => '', 'password' => ''];
    $email_for_kelompok = mysqli_real_escape_string($conn, $u['email']);
    $pass_for_kelompok = mysqli_real_escape_string($conn, $u['password']);
    $insert_sql = "INSERT INTO kelompok_tani (user_id, nama_kelompok, email, password, kecamatan, nama_ketua, akomodasi, foto_poktan, jumlah_anggota, harga_sewa, daftar_nama_petani) VALUES ($user_id, '$owner_name', '$email_for_kelompok', '$pass_for_kelompok', 'Pandeglang', '$owner_name', '-', 'default.jpg', 0, 0, '-')";
    try {
        mysqli_query($conn, $insert_sql);
    } catch (mysqli_sql_exception $e) {
        // Tangani error DB secara lembut. Kemungkinan ada trigger/constraint yang menyebabkan error
        // (mis. duplicate email pada trigger). Jangan biarkan exception tidak tertangani.
        $dbErr = $e->getMessage();
        // Simpan pesan error untuk ditampilkan di UI (opsional)
        $error = 'Gagal membuat profil kelompok otomatis: ' . $dbErr;
    }

    $poktan = query("SELECT * FROM kelompok_tani WHERE user_id = $user_id");
    if (empty($poktan)) {
        // Buat objek fallback agar halaman tidak crash jika insert gagal
        $poktan = [
            ['id' => 0, 'nama_kelompok' => $owner_name, 'kecamatan' => 'Pandeglang', 'nama_ketua' => $owner_name, 'no_telp' => '-', 'akomodasi' => '-', 'foto_poktan' => 'default.jpg', 'jumlah_anggota' => 0, 'harga_sewa' => 0, 'daftar_nama_petani' => '-']
        ];
    }
    $poktan = $poktan[0];
} else {
    $poktan = $poktan[0];
}

$poktan_id = intval($poktan['id']);

// Ambil pesan masuk terbaru untuk pemberitahuan (notifikasi sederhana)
$recent_messages = query("SELECT m.*, u.nama as sender_name FROM messages m LEFT JOIN users u ON m.sender_id = u.id WHERE m.receiver_id = $user_id ORDER BY m.id DESC LIMIT 6");

// Hitung total pesanan kelompok ini dari tabel pemesanan
$total_order = query("SELECT COUNT(*) as total FROM pemesanan WHERE poktan_id = $poktan_id")[0]['total'];

// LOGIKA UPDATE DATA DATA UTAMA KELOMPOK (Kecamatan, Tarif, Jumlah Anggota, dll)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $nama_kelompok      = mysqli_real_escape_string($conn, $_POST['nama_kelompok']);
    $kecamatan          = mysqli_real_escape_string($conn, $_POST['kecamatan']);
    $nama_ketua         = mysqli_real_escape_string($conn, $_POST['nama_ketua']);
    $akomodasi          = mysqli_real_escape_string($conn, $_POST['akomodasi']);
    $jumlah_anggota     = intval($_POST['jumlah_anggota']);
    $harga_sewa         = intval($_POST['harga_sewa']);
    $daftar_nama_petani = mysqli_real_escape_string($conn, $_POST['daftar_nama_petani']);

        $sql_update = "UPDATE kelompok_tani SET 
                                        nama_kelompok = '$nama_kelompok', 
                                        kecamatan = '$kecamatan', 
                                        nama_ketua = '$nama_ketua', 
                                        akomodasi = '$akomodasi', 
                                        jumlah_anggota = $jumlah_anggota, 
                                        harga_sewa = $harga_sewa, 
                                        daftar_nama_petani = '$daftar_nama_petani' 
                                    WHERE id = $poktan_id";
                  
    if (mysqli_query($conn, $sql_update)) {
        header("Location: dashboard.php?status=updated");
        exit;
    } else {
        $error = "Gagal memperbarui profil lahan: " . mysqli_error($conn);
    }
}

// Ambil data pesanan masuk khusus untuk kelompok tani ini
$pesanan_masuk = query("SELECT * FROM pemesanan WHERE poktan_id = $poktan_id ORDER BY id DESC");

// Gallery files listing (per poktan folder)
$gallery_dir = dirname(__DIR__) . '/assets/images/poktan/' . $poktan_id . '/';
$gallery_files = [];
if (is_dir($gallery_dir)) {
    $scan = scandir($gallery_dir);
    foreach ($scan as $f) {
        if (in_array($f, ['.', '..'])) continue;
        $gallery_files[] = 'assets/images/poktan/' . $poktan_id . '/' . $f;
    }
}

// Handle image uploads/edits from panel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_upload_images'])) {
    if (!empty($_FILES['panel_images'])) {
        $files = $_FILES['panel_images'];
        $destDir = dirname(__DIR__) . '/assets/images/poktan/' . $poktan_id . '/';
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        $allowed = ['jpg','jpeg','png','gif'];
        $maxSize = 2 * 1024 * 1024;
        $added = 0;
        // count existing images
        $existing = is_dir($destDir) ? count(array_diff(scandir($destDir), ['.', '..'])) : 0;
        for ($i=0; $i<count($files['name']); $i++) {
            if ($existing + $added >= 4) break; // limit total to 4
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
            $orig = basename($files['name'][$i]);
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) continue;
            if ($files['size'][$i] > $maxSize) continue;
            $newName = uniqid('img_') . '.' . $ext;
            move_uploaded_file($files['tmp_name'][$i], $destDir . $newName);
            $added++;
        }
    }
    // refresh
    header('Location: dashboard.php');
    exit;
}

// Handle image deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_delete_image'])) {
    $del = basename($_POST['delete_path']);
    $full = dirname(__DIR__) . '/assets/images/poktan/' . $poktan_id . '/' . $del;
    if (file_exists($full)) unlink($full);
    // if deleted image was set as utama, clear foto_poktan or set to another
    $current_main = $poktan['foto_poktan'];
    if ($current_main && strpos($current_main, $del) !== false) {
        // try set to another image if exists
        $remaining = array_diff(scandir($gallery_dir), ['.', '..', $del]);
        $newMain = null;
        foreach ($remaining as $r) {
            if (in_array($r, ['.', '..'])) continue;
            $newMain = $poktan_id . '/' . $r;
            break;
        }
        if ($newMain) {
            mysqli_query($conn, "UPDATE kelompok_tani SET foto_poktan = '" . mysqli_real_escape_string($conn, $newMain) . "' WHERE id = $poktan_id");
        } else {
            mysqli_query($conn, "UPDATE kelompok_tani SET foto_poktan = 'default.jpg' WHERE id = $poktan_id");
        }
    }
    header('Location: dashboard.php');
    exit;
}

// Handle set utama
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_set_utama'])) {
    $set = basename($_POST['set_path']);
    $val = $poktan_id . '/' . $set;
    mysqli_query($conn, "UPDATE kelompok_tani SET foto_poktan = '" . mysqli_real_escape_string($conn, $val) . "' WHERE id = $poktan_id");
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Panel Mitra Poktan — Sipoktan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 flex min-h-screen text-xs">

    <aside
        class="w-64 bg-emerald-950 text-slate-300 p-5 flex flex-col justify-between fixed left-0 top-0 bottom-0 z-40 shadow-md">
        <div>
            <div class="flex items-center gap-3 mb-8 px-2">
                <i class="fas fa-tractor text-amber-400 text-2xl"></i>
                <span class="text-white font-bold text-base  ">Panel Mitra Poktan</span>
            </div>
            <nav class="space-y-1 text-xs">
                <a href="dashboard.php"
                    class="flex items-center gap-3 bg-emerald-700 text-white px-4 py-3 rounded font-medium shadow-sm">
                    <i class="fas fa-home w-4"></i> Dashboard Poktan
                </a>
            </nav>
        </div>
        <div class="space-y-2">
            <a href="../index.php"
                class="flex items-center gap-3 hover:bg-white/5 text-white px-4 py-3 rounded font-medium transition">
                <i class="fas fa-home w-4"></i> Beranda
            </a>
            <a href="../auth/logout.php"
                class="flex items-center gap-3 hover:bg-red-900/40 text-red-400 px-4 py-3 rounded font-medium transition">
                <i class="fas fa-sign-out-alt w-4"></i> Keluar Panel
            </a>
        </div>
    </aside>

    <main class="flex-1 ml-64 p-8">
        <header class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Manajemen Kelompok Anda</h1>
                <p class="text-slate-400 text-[11px] mt-0.5">Kelola data wilayah cakupan, tarif penanganan lahan, dan
                    anggota aktif.</p>
            </div>
            <div class="bg-white px-3 py-1.5 border border-slate-200 rounded font-medium text-slate-500">
                Kelompok: <span
                    class="text-emerald-700 font-bold"><?= htmlspecialchars($poktan['nama_kelompok']) ?></span>
            </div>
        </header>

        <!-- Notifikasi Pesan Masuk -->
        <div class="mb-4">
            <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <div class="text-sm font-semibold">Notifikasi Pesan & Booking</div>
                    <a href="../chat.php?receiver_id=<?= $user_id ?>" class="text-xs text-emerald-600">Lihat Semua</a>
                </div>
                <?php if(empty($recent_messages)): ?>
                <div class="text-slate-400 text-[12px]">Belum ada pesan masuk.</div>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach($recent_messages as $m): ?>
                    <a href="../chat.php?receiver_id=<?= intval($m['sender_id']) ?>"
                        class="block p-2 rounded hover:bg-slate-50">
                        <div class="text-sm font-medium"><?= htmlspecialchars($m['sender_name'] ?? 'Pengguna') ?></div>
                        <div class="text-[12px] text-slate-500 truncate"><?= htmlspecialchars($m['message_text']) ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if(isset($_GET['status']) && $_GET['status'] == 'updated'): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded mb-5 font-medium">Selamat! Data
            profil kelompok tani Anda berhasil diperbarui ke server utama.</div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <section class="lg:col-span-2 bg-white p-5 rounded border border-slate-200 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2 mb-4"><i
                        class="fas fa-edit text-emerald-600 mr-1.5"></i>Ubah Detail Kelompok & Lokasi Lahan</h2>

                <form method="POST" class="space-y-3">
                    <input type="hidden" name="update_profile" value="1">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-slate-500 mb-0.5">Nama Kelompok Tani</label>
                            <input type="text" name="nama_kelompok" required
                                value="<?= htmlspecialchars($poktan['nama_kelompok']) ?>"
                                class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                        </div>
                        <div>
                            <label class="block text-slate-500 mb-0.5">Kecamatan Lokasi Tugas</label>
                            <select name="kecamatan" required
                                class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                                <?php
                                $kecList = [
                                    'Angsana','Banjar','Bojong','Cadasari','Carita','Cibaliung','Cibitung','Cigeulis','Cikedal','Cikeusik','Cimanggu','Cimanuk','Cipeucang','Cisata','Jiput','Kaduhejo','Karang Tanjung','Koroncong','Labuan','Majasari','Mandalawangi','Mekarjaya','Menes','Munjul','Pagelaran','Pandeglang','Panimbang','Patia','Picung','Pulosari','Saketi','Sindangresmi','Sobang','Sukaresmi','Sumur'
                                ];
                                foreach($kecList as $k) {
                                    $sel = ($poktan['kecamatan'] == $k) ? 'selected' : '';
                                    echo "<option value=\"".htmlspecialchars($k)."\" $sel>".htmlspecialchars($k)."</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-slate-500 mb-0.5">Nama Ketua Kelompok</label>
                            <input type="text" name="nama_ketua" required
                                value="<?= htmlspecialchars($poktan['nama_ketua']) ?>"
                                class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                        </div>
                        <!-- Kontak dihapus sesuai permintaan; field kontak tidak lagi disimpan di DB -->
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-slate-500 mb-0.5">Jumlah Anggota Aktif (Orang)</label>
                            <input type="number" name="jumlah_anggota" required
                                value="<?= intval($poktan['jumlah_anggota']) ?>"
                                class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                        </div>
                        <div>
                            <label class="block text-slate-500 mb-0.5">Tarif Sewa Jasa Lahan / Hari (Rp)</label>
                            <input type="number" name="harga_sewa" required value="<?= intval($poktan['harga_sewa']) ?>"
                                class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                        </div>
                    </div>

                    <div>
                        <label class="block text-slate-500 mb-0.5">Fokus Keahlian Alat / Akomodasi</label>
                        <input type="text" name="akomodasi" required
                            value="<?= htmlspecialchars($poktan['akomodasi']) ?>"
                            placeholder="Contoh: Traktor Bajak Sawah & Gali Irigasi"
                            class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                    </div>

                    <div>
                        <label class="block text-slate-500 mb-0.5">Daftar Anggota Petani (Pisahkan dengan tanda koma `,`
                            )</label>
                        <textarea name="daftar_nama_petani" rows="4" required
                            class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600"><?= htmlspecialchars($poktan['daftar_nama_petani']) ?></textarea>
                    </div>

                    <button type="submit"
                        class="w-full bg-[#1a7431] hover:bg-[#135624] text-white py-2 rounded font-semibold transition-colors shadow-sm">Simpan
                        Perubahan Data Kelompok</button>
                </form>
            </section>

            <!-- Gallery Management -->
            <section class="bg-white p-4 rounded border border-slate-200 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Galeri Foto Kelompok</h2>
                <form method="POST" enctype="multipart/form-data" class="mb-3">
                    <input type="hidden" name="action_upload_images" value="1">
                    <input type="file" name="panel_images[]" accept="image/*" multiple class="mb-2">
                    <div><button class="bg-emerald-600 text-white px-3 py-1 rounded text-xs">Unggah Gambar</button>
                    </div>
                </form>

                <?php if(empty($gallery_files)): ?>
                <div class="text-slate-400 text-[12px]">Belum ada gambar di galeri.</div>
                <?php else: ?>
                <div class="grid grid-cols-3 gap-2">
                    <?php foreach($gallery_files as $gf): $bn = basename($gf); ?>
                    <div class="relative">
                        <img src="<?= htmlspecialchars($gf) ?>" class="w-full h-28 object-cover rounded">
                        <form method="POST" class="absolute top-1 right-1">
                            <input type="hidden" name="action_delete_image" value="1">
                            <input type="hidden" name="delete_path" value="<?= htmlspecialchars($bn) ?>">
                            <button type="submit"
                                class="bg-red-600 text-white text-[11px] px-2 py-0.5 rounded">Hapus</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <div class="space-y-4">
                <div class="bg-white p-4 rounded border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="block text-slate-400 text-[10px] uppercase font-semibold">Total Pesanan
                            Masuk</span>
                        <span class="text-2xl font-black text-slate-900"><?= $total_order ?></span>
                    </div>
                    <div class="bg-amber-100 text-amber-700 h-10 w-10 rounded flex items-center justify-center text-sm">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <!-- New: Chat list with users who booked this poktan -->
                <section class="bg-white p-4 rounded border border-slate-200 shadow-sm">
                    <h2 class="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 mb-3">Chat dengan Pemesan
                    </h2>
                    <?php
                    $bookers = query("SELECT DISTINCT users.id, users.nama FROM pemesanan JOIN users ON pemesanan.user_id = users.id WHERE pemesanan.poktan_id = $poktan_id ORDER BY users.nama ASC");
                    if (empty($bookers)) {
                        echo '<p class="text-center text-slate-400 py-6 text-[11px]">Belum ada pemesan.</p>';
                    } else {
                        echo '<div class="space-y-2">';
                        foreach($bookers as $b) {
                            echo '<a href="../chat.php?receiver_id='.intval($b['id']).'" class="flex items-center justify-between p-2 rounded hover:bg-slate-50">';
                            echo '<div class="text-sm font-medium">'.htmlspecialchars($b['nama']).'</div>';
                            echo '<div class="text-xs text-slate-400">Buka Chat →</div>';
                            echo '</a>';
                        }
                        echo '</div>';
                    }
                    ?>
                </section>

                <section class="bg-white p-4 rounded border border-slate-200 shadow-sm">
                    <h2 class="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 mb-3">Antrean Pesanan
                        Terbaru</h2>
                    <div class="space-y-2 max-h-[300px] overflow-y-auto">
                        <?php if(empty($pesanan_masuk)): ?>
                        <p class="text-center text-slate-400 py-6 text-[11px]">Belum ada pesanan masuk dari petani lain.
                        </p>
                        <?php else: ?>
                        <?php foreach($pesanan_masuk as $order): ?>
                        <div class="bg-slate-50 p-2.5 rounded border border-slate-200">
                            <div class="flex justify-between font-semibold text-slate-800">
                                <span>Order #ID-<?= $order['id'] ?></span>
                                <span class="text-emerald-700">Rp
                                    <?= number_format($order['total_harga'] ?? 0, 0, ',', '.') ?></span>
                            </div>
                            <span class="block text-slate-400 text-[10px] mt-0.5">Status Kontrak Lahan: <strong
                                    class="text-amber-600"><?= htmlspecialchars($order['status'] ?? 'Pending') ?></strong></span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

        </div>
    </main>

</body>

</html>