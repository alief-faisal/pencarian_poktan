<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    global $conn;

    // Account fields for user login
    $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, trim($_POST['email'])) : '';
    $password_raw = isset($_POST['password']) ? $_POST['password'] : '';

    // Profile fields for kelompok
    $nama_kelompok      = mysqli_real_escape_string($conn, $_POST['nama_kelompok']);
    $kecamatan          = mysqli_real_escape_string($conn, $_POST['kecamatan']);
    $nama_ketua         = mysqli_real_escape_string($conn, $_POST['nama_ketua']);
    // no_telp (kontak) dihapus sesuai permintaan; jika masih dikirim, abaikan
    $no_telp = '-';
    $akomodasi          = mysqli_real_escape_string($conn, $_POST['akomodasi']);
    $jumlah_anggota     = intval($_POST['jumlah_anggota']);
    $harga_sewa         = intval($_POST['harga_sewa']); 
    $daftar_nama_petani = mysqli_real_escape_string($conn, $_POST['daftar_nama_petani']);

    // Coordinates (required for poktan)
    $latitude = isset($_POST['latitude']) ? mysqli_real_escape_string($conn, trim($_POST['latitude'])) : '';
    $longitude = isset($_POST['longitude']) ? mysqli_real_escape_string($conn, trim($_POST['longitude'])) : '';

    $foto_poktan = "default.jpg";

    // Basic validation: email & password required for account
    if (empty($email) || empty($password_raw)) {
        $error = 'Email dan kata sandi wajib diisi untuk membuat akun Poktan.';
    }

    // Check duplicate email
    if (!isset($error)) {
        $cek_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
        if ($cek_email && mysqli_num_rows($cek_email) > 0) {
            $error = 'Email sudah terdaftar. Gunakan email lain.';
        }
    }

    // If no error, create user account first (wrapped to catch duplicate-email exception)
    $created_user_id = null;
    if (!isset($error)) {
        $password_hash = password_hash($password_raw, PASSWORD_BCRYPT);
        $nama_for_user = $nama_kelompok; // gunakan nama kelompok sebagai nama user/pemilik
        $sql_user = "INSERT INTO users (nama, email, password, role) VALUES ('$nama_for_user', '$email', '$password_hash', 'poktan')";
        try {
            if (mysqli_query($conn, $sql_user)) {
                $created_user_id = mysqli_insert_id($conn);
            } else {
                $error = 'Gagal membuat akun pengguna: ' . mysqli_error($conn);
            }
        } catch (mysqli_sql_exception $e) {
            // Common case: duplicate entry for unique email
            $errMsg = $e->getMessage();
            if (stripos($errMsg, 'Duplicate entry') !== false && stripos($errMsg, 'email') !== false) {
                $error = 'Email sudah terdaftar atau ada entri email kosong di database. Gunakan email lain atau bersihkan data lama.';
            } else {
                $error = 'Gagal membuat akun pengguna: ' . $errMsg;
            }
        }
    }

    // Tangani upload file gambar (opsional) -- mendukung beberapa file
    $pending_uploads = [];
    if (isset($_FILES['foto_poktan'])) {
        // normalize single vs multiple
        $files = $_FILES['foto_poktan'];
        if (is_array($files['name'])) {
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $pending_uploads[] = [
                        'tmp_name' => $files['tmp_name'][$i],
                        'orig_name' => basename($files['name'][$i]),
                        'size' => $files['size'][$i]
                    ];
                }
            }
        } else {
            if ($files['error'] === UPLOAD_ERR_OK) {
                $pending_uploads[] = [
                    'tmp_name' => $files['tmp_name'],
                    'orig_name' => basename($files['name']),
                    'size' => $files['size']
                ];
            }
        }
    }
    // Limit uploads to max 4 images for a poktan
    if (count($pending_uploads) > 4) {
        $pending_uploads = array_slice($pending_uploads, 0, 4);
    }

    // Lakukan insert hanya jika belum ada error dari upload dan user sudah dibuat
    if (!isset($error) && $created_user_id) {
        // prepare latitude/longitude values (allow NULL if empty)
        $lat_sql = ($latitude !== '') ? "'" . mysqli_real_escape_string($conn, $latitude) . "'" : "NULL";
        $lng_sql = ($longitude !== '') ? "'" . mysqli_real_escape_string($conn, $longitude) . "'" : "NULL";

        // Build INSERT dynamically to be tolerant terhadap DB yang belum memiliki kolom latitude/longitude
        // include email/password in kelompok_tani because table requires them and has UNIQUE index on email
        $cols = [
            'user_id','nama_kelompok','email','password','kecamatan','nama_ketua','akomodasi','foto_poktan','jumlah_anggota','harga_sewa','daftar_nama_petani'
        ];
        $vals = [
            $created_user_id,
            "'" . mysqli_real_escape_string($conn, $nama_kelompok) . "'",
            "'" . mysqli_real_escape_string($conn, $email) . "'",
            "'" . mysqli_real_escape_string($conn, $password_hash) . "'",
            "'" . mysqli_real_escape_string($conn, $kecamatan) . "'",
            "'" . mysqli_real_escape_string($conn, $nama_ketua) . "'",
            "'" . mysqli_real_escape_string($conn, $akomodasi) . "'",
            "'default.jpg'",
            intval($jumlah_anggota),
            intval($harga_sewa),
            "'" . mysqli_real_escape_string($conn, $daftar_nama_petani) . "'"
        ];

        // Check if latitude column exists; if yes, include it
        $has_latlng = false;
        $check = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kelompok_tani' AND COLUMN_NAME IN ('latitude','longitude')");
        if ($check && mysqli_num_rows($check) > 0) {
            // determine which of latitude/longitude exist
            $found = [];
            while ($r = mysqli_fetch_assoc($check)) { $found[] = $r['COLUMN_NAME']; }
            if (in_array('latitude', $found)) {
                $cols[] = 'latitude';
                $vals[] = ($latitude !== '') ? "'" . mysqli_real_escape_string($conn, $latitude) . "'" : "NULL";
                $has_latlng = true;
            }
            if (in_array('longitude', $found)) {
                $cols[] = 'longitude';
                $vals[] = ($longitude !== '') ? "'" . mysqli_real_escape_string($conn, $longitude) . "'" : "NULL";
                $has_latlng = true;
            }
        }

        $sql = "INSERT INTO kelompok_tani (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";
        try {
            if (mysqli_query($conn, $sql)) {
                $new_poktan_id = mysqli_insert_id($conn);

                // process pending uploads and move them to assets/images/poktan/{id}/
                if (!empty($pending_uploads)) {
                    $destDir = dirname(__DIR__) . '/assets/images/poktan/' . $new_poktan_id . '/';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $firstImg = null;
                    $allowed = ['jpg','jpeg','png','gif'];
                    $maxSize = 2 * 1024 * 1024;
                    foreach ($pending_uploads as $u) {
                        $ext = strtolower(pathinfo($u['orig_name'], PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowed)) continue;
                        if ($u['size'] > $maxSize) continue;
                        $newName = uniqid('img_') . '.' . $ext;
                        $destPath = $destDir . $newName;
                        if (move_uploaded_file($u['tmp_name'], $destPath)) {
                            if ($firstImg === null) $firstImg = $new_poktan_id . '/' . $newName;
                        }
                    }
                    if ($firstImg !== null) {
                        // update kelompok_tani foto_poktan to point to folder/id/filename
                        mysqli_query($conn, "UPDATE kelompok_tani SET foto_poktan = '" . mysqli_real_escape_string($conn, $firstImg) . "' WHERE id = $new_poktan_id");
                    }
                }

                header("Location: ../auth/login_user_poktan.php?status=registered");
                exit;
                } else {
                    // jika insert kelompok gagal, hapus user yang baru saja dibuat agar tidak orphan
                    $dbErr = mysqli_error($conn);
                    if ($created_user_id) {
                        mysqli_query($conn, "DELETE FROM users WHERE id = " . intval($created_user_id));
                    }
                    $error = "Gagal mendaftarkan kelompok tani: " . $dbErr;
                }
        } catch (mysqli_sql_exception $e) {
            // rollback user creation jika terjadi exception saat membuat kelompok
            $errMsg = $e->getMessage();
            if ($created_user_id) {
                mysqli_query($conn, "DELETE FROM users WHERE id = " . intval($created_user_id));
            }
            $error = 'Gagal mendaftarkan kelompok tani: ' . $errMsg;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Pendaftaran Kelompok Tani — Sipoktan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }
    </style>
</head>

<body class="bg-[#f9fafb] py-8 px-4 flex justify-center items-center min-h-screen text-xs">
    <div class="bg-white p-6 rounded-lg border border-slate-200 w-full max-w-md shadow-sm">
        <h2 class="text-base font-medium text-center mb-3 text-slate-800">Registrasi Akun Baru</h2>

        <!-- Tab Pengalih Peran yang Jelas -->
        <div class="bg-slate-100 p-1 rounded flex items-center mb-4 text-center text-[11px]">
            <a href="register_user.php"
                class="w-1/2 py-1.5 rounded text-slate-500 font-medium hover:text-slate-700">Petani / Umum</a>
            <div class="w-1/2 py-1.5 rounded bg-white text-emerald-800 font-bold shadow-sm">Kelompok Tani</div>
        </div>

        <?php if(isset($error)): ?>
        <div class="bg-rose-50 border border-rose-100 text-rose-600 p-2.5 rounded mb-3"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-3" enctype="multipart/form-data">
            <div>
                <label class="block text-slate-500 mb-0.5">Alamat Email (untuk login)</label>
                <input type="email" name="email" required placeholder="nama@domain.com"
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Kata Sandi</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter"
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Nama Kelompok Tani</label>
                <input type="text" name="nama_kelompok" required
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Kecamatan</label>
                <select name="kecamatan" required
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                    <?php
                    $kecList = [
                        'Angsana','Banjar','Bojong','Cadasari','Carita','Cibaliung','Cibitung','Cigeulis','Cikedal','Cikeusik','Cimanggu','Cimanuk','Cipeucang','Cisata','Jiput','Kaduhejo','Karang Tanjung','Koroncong','Labuan','Majasari','Mandalawangi','Mekarjaya','Menes','Munjul','Pagelaran','Pandeglang','Panimbang','Patia','Picung','Pulosari','Saketi','Sindangresmi','Sobang','Sukaresmi','Sumur'
                    ];
                    foreach($kecList as $k) {
                        $sel = (isset($kecamatan) && $kecamatan == $k) ? 'selected' : '';
                        echo "<option value=\"".htmlspecialchars($k)."\" $sel>".htmlspecialchars($k)."</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Nama Ketua Poktan</label>
                <input type="text" name="nama_ketua" required
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Nomor HP / WhatsApp</label>
                <input type="text" name="no_telp" required
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Fokus Keahlian Lahan</label>
                <input type="text" name="akomodasi" placeholder="Contoh: Bajak Sawah & Irigasi" required
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-500 mb-0.5">Jumlah Anggota</label>
                    <input type="number" name="jumlah_anggota" required
                        class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                </div>
                <div>
                    <label class="block text-slate-500 mb-0.5">Tarif Kontrak / Hari (Rp)</label>
                    <input type="number" name="harga_sewa" required placeholder="150000"
                        class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                </div>
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Nama Anggota (Pisahkan dengan tanda koma `,` )</label>
                <textarea name="daftar_nama_petani" rows="3" placeholder="Supardi, Jajang, Ahmad, Maman" required
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600"></textarea>
            </div>
            <div>
                <label class="block text-slate-500 mb-0.5">Foto Kelompok (opsional)</label>
                <input type="file" name="foto_poktan" accept="image/*"
                    class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none bg-white">
                <p class="text-[11px] text-slate-400 mt-1">Maksimal 2MB. Format: jpg, jpeg, png, gif.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 items-end">
                <div>
                    <label class="block text-slate-500 mb-0.5">Latitude (Koordinat)</label>
                    <input id="latitude" type="text" name="latitude" required placeholder="Contoh: -6.3111"
                        class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                </div>
                <div>
                    <label class="block text-slate-500 mb-0.5">Longitude (Koordinat)</label>
                    <input id="longitude" type="text" name="longitude" required placeholder="Contoh: 106.1051"
                        class="w-full px-3 py-1.5 border border-slate-300 rounded outline-none focus:border-emerald-600">
                </div>
                <div class="col-span-2">
                    <button type="button" id="useLocationBtn" class="mt-2 bg-slate-100 text-slate-700 text-xs px-3 py-1 rounded">Gunakan Lokasi Perangkat (Izinkan)</button>
                    <p class="text-[11px] text-slate-400 mt-1">Klik untuk mengisi koordinat otomatis menggunakan lokasi perangkat. Anda akan diminta izin oleh browser.</p>
                </div>
            </div>
            <button type="submit"
                class="w-full bg-[#1a7431] hover:bg-[#135624] text-white py-2 rounded font-medium transition-colors">Daftarkan
                Kelompok</button>
        </form>
    </div>
</body>

</html>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const btn = document.getElementById('useLocationBtn');

    function setStatus(msg) {
        btn.textContent = msg;
    }

    btn.addEventListener('click', function() {
        if (!navigator.geolocation) {
            setStatus('Geolocation tidak didukung di browser ini');
            return;
        }
        setStatus('Mencari lokasi...');
        navigator.geolocation.getCurrentPosition(function(pos) {
            const lat = pos.coords.latitude.toFixed(6);
            const lng = pos.coords.longitude.toFixed(6);
            latInput.value = lat;
            lngInput.value = lng;
            setStatus('Lokasi terisi otomatis');
            setTimeout(() => setStatus('Gunakan Lokasi Perangkat (Izinkan)'), 3000);
        }, function(err) {
            console.error(err);
            if (err.code === 1) {
                setStatus('Izin lokasi ditolak');
            } else {
                setStatus('Gagal mendapatkan lokasi');
            }
            setTimeout(() => setStatus('Gunakan Lokasi Perangkat (Izinkan)'), 3000);
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
    });
});
</script>