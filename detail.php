<?php
/* ==========================================================================
   LOGIC: Inisialisasi Session, Database, prepared query data Poktan,
   riwayat booking, kalkulasi peta lokasi, dan notifikasi pesan unread.
   ========================================================================== */
session_start();
require_once 'config/database.php';

if (!function_exists('query')) {
    function query($sql) {
        global $conn;
        $result = mysqli_query($conn, $sql);
        $rows = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data = query("SELECT * FROM kelompok_tani WHERE id = $id");

if (empty($data)) {
    header("Location: index.php");
    exit;
}
$poktan = $data[0];

$kecamatan = isset($poktan['kecamatan']) ? $poktan['kecamatan'] : '';
$recommendations = [];
if (!empty($kecamatan)) {
    // Query ditingkatkan untuk menghitung total_booking masing-masing rekomendasi poktan secara langsung
    $recommendations = query("SELECT kt.*, COALESCE(b.total_booking, 0) AS total_booking 
                              FROM kelompok_tani kt 
                              LEFT JOIN (SELECT poktan_id, COUNT(*) as total_booking FROM bookings GROUP BY poktan_id) b 
                              ON kt.id = b.poktan_id 
                              WHERE kt.kecamatan = '" . addslashes($kecamatan) . "' AND kt.id != $id LIMIT 6");
}

$count_booking = query("SELECT COUNT(*) as total FROM bookings WHERE poktan_id = $id");
$total_booking = !empty($count_booking) ? $count_booking[0]['total'] : 0;

$lat = !empty($poktan['latitude']) ? $poktan['latitude'] : '-6.3111';
$lng = !empty($poktan['longitude']) ? $poktan['longitude'] : '106.1051';

$unread_chats = 0;
if (isset($_SESSION['id'])) {
    $uid = intval($_SESSION['id']);
    $notif_res = query("SELECT COUNT(*) as total FROM messages WHERE receiver_id = $uid");
    if (!empty($notif_res)) {
        $unread_chats = intval($notif_res[0]['total']);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kelompok - <?= htmlspecialchars($poktan['nama_kelompok']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
    body {
        font-family: 'Inter', sans-serif;
    }

    .ui-transition {
        transition: all 0.2s ease-in-out;
    }

    .bg-primary {
        background-color: #1a7431;
    }

    .bg-search-green {
        background-color: #114e20;
    }

    .mobile-menu {
        display: none;
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        min-width: 200px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border-radius: 0.5rem;
        padding: 0.5rem 0;
        z-index: 100;
        border: 1px solid #e5e7eb;
    }

    .mobile-menu.active {
        display: block;
    }

    .mobile-menu a {
        display: block;
        padding: 0.75rem 1.5rem;
        color: #1f2937;
        font-weight: 500;
        font-size: 0.875rem;
        border-bottom: 1px solid #f3f4f6;
    }

    .hamburger-btn {
        background: none;
        border: none;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        gap: 4px;
        width: 30px;
        justify-content: center;
        align-items: center;
    }

    .hamburger-btn span {
        display: block;
        width: 24px;
        height: 2px;
        background: white;
        border-radius: 2px;
        transition: all 0.3s ease;
    }

    @media (max-width: 768px) {
        .hide-mobile {
            display: none !important;
        }

        .logo-container {
            display: none !important;
        }

        .desktop-search {
            display: none !important;
        }

        .desktop-nav-actions {
            display: none !important;
        }
    }

    .self-disabled {
        position: relative;
        cursor: not-allowed;
        width: 100%;
    }

    .self-disabled .forbidden-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.85);
        opacity: 0;
        transition: opacity .12s ease;
        pointer-events: none;
        border-radius: inherit;
    }

    .self-disabled:hover .forbidden-overlay {
        opacity: 1;
    }

    #mainImage {
        transition: opacity 0.25s ease-in-out;
    }
    </style>
</head>

<body class="bg-[#f2f4f5] text-[#002f34] antialiased flex flex-col min-h-screen">

    <!-- NAVBAR PREMIUM -->
    <nav class="bg-primary text-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <!-- TOP BAR -->
            <div
                class="hide-mobile flex justify-between items-center py-1.5 text-[11px] border-b border-white/10 opacity-90">
                <div class="flex items-center gap-4">
                    <span>Bantuan</span>
                    <span class="text-white/30">|</span>
                    <span>Panduan Kemitraan Lahan</span>
                </div>
                <div class="flex items-center gap-4">
                    <?php if(isset($_SESSION['role'])): ?>
                    <span><i class="far fa-user-circle mr-1"></i>Halo, <span
                            class="font-semibold text-emerald-200"><?= htmlspecialchars($_SESSION['nama']) ?></span></span>
                    <span class="text-white/30">|</span>
                    <a href="auth/logout.php" class="text-rose-300 font-medium">Keluar</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- MAIN NAVBAR CONTENT -->
            <div class="py-3 flex items-center justify-between gap-4 md:gap-6 relative">
                <div class="logo-container flex-shrink-0">
                    <a href="index.php" class="block">
                        <img src="assets/images/logod.png" alt="Logo" class="h-9 w-auto object-contain">
                    </a>
                </div>

                <div class="flex-1 max-w-3xl relative">
                    <form action="index.php" method="GET" class="w-full">
                        <div class="bg-white p-1 rounded-xl shadow-sm flex items-center w-full">
                            <input type="text" name="search" autocomplete="off" placeholder="Cari kelompok tani ..."
                                class="w-full px-3 py-1.5 text-xs md:text-sm text-slate-800 placeholder-slate-400 bg-transparent focus:outline-none">
                            <button type="submit"
                                class="bg-search-green text-white px-4 md:px-6 py-2 rounded-xl text-xs md:text-sm font-medium hover:opacity-90 ui-transition">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="desktop-nav-actions flex items-center gap-4 text-xs font-semibold text-white">
                    <?php if(isset($_SESSION['role'])): ?>
                    <a href="chat.php" class="hover:scale-105 transition-transform relative text-lg block py-1">
                        <i class="far fa-comments"></i>
                        <?php if($unread_chats > 0): ?><span
                            class="absolute -top-1.5 -right-1.5 bg-rose-600 text-white text-[9px] font-bold px-1.5 rounded-full"><?= $unread_chats ?></span><?php endif; ?>
                    </a>
                    <?php else: ?>
                    <div class="flex items-center gap-3">
                        <a href="auth/login_user_poktan.php" class="hover:text-slate-200">Masuk</a>
                        <a href="auth/register_choose.php"
                            class="bg-white text-emerald-800 px-3 py-1.5 rounded-md shadow-sm">Daftar</a>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="md:hidden flex items-center gap-3 flex-shrink-0">
                    <?php if(isset($_SESSION['role'])): ?>
                    <a href="chat.php" class="relative text-lg block py-1">
                        <i class="far fa-comments"></i>
                        <?php if($unread_chats > 0): ?><span
                            class="absolute -top-1.5 -right-1.5 bg-rose-600 text-white text-[9px] font-bold px-1.5 rounded-full"><?= $unread_chats ?></span><?php endif; ?>
                    </a>
                    <?php endif; ?>
                    <button class="hamburger-btn" onclick="toggleMenu()">
                        <span></span><span></span><span></span>
                    </button>
                </div>

                <div id="mobileMenu" class="mobile-menu">
                    <?php if(isset($_SESSION['role'])): ?>
                    <a href="auth/logout.php" class="text-rose-600 font-medium"><i
                            class="fas fa-sign-out-alt mr-2"></i>Keluar</a>
                    <?php else: ?>
                    <a href="auth/login_user_poktan.php"><i class="fas fa-sign-in-alt mr-2"></i>Masuk</a>
                    <a href="auth/register_choose.php" class="font-medium text-emerald-600"><i
                            class="fas fa-user-plus mr-2"></i>Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- BREADCRUMB -->
    <div class="w-full bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 py-2.5 text-xs text-slate-500 flex items-center gap-1.5">
            <a href="index.php" class="hover:text-emerald-700">Beranda</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-400">Kec. <?= htmlspecialchars($poktan['kecamatan']) ?></span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-medium"><?= htmlspecialchars($poktan['nama_kelompok']) ?></span>
        </div>
    </div>

    <!-- MAIN CONTAINER -->
    <main class="flex-grow max-w-7xl mx-auto px-4 py-6 w-full">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            <!-- KOLOM KIRI -->
            <div class="lg:col-span-2 space-y-4">
                <!-- BALOK FOTO SLIDER -->
                <div class="bg-white border border-slate-200 rounded-md overflow-hidden p-4 shadow-sm relative group">
                    <?php
                    $fotoFile = isset($poktan['foto_poktan']) ? $poktan['foto_poktan'] : 'default.jpg';
                    $mainImg = 'assets/images/default.jpg';
                    if (strpos($fotoFile, '/') !== false) {
                        $candidate = __DIR__ . '/assets/images/poktan/' . $fotoFile;
                        if (file_exists($candidate)) $mainImg = 'assets/images/poktan/' . $fotoFile;
                    } else {
                        $p1 = __DIR__ . '/assets/images/poktan/' . $fotoFile;
                        $p2 = __DIR__ . '/assets/images/' . $fotoFile;
                        if (file_exists($p1)) $mainImg = 'assets/images/poktan/' . $fotoFile;
                        elseif (file_exists($p2)) $mainImg = 'assets/images/' . $fotoFile;
                    }
                    $galleryThumbs = [];
                    $folder = __DIR__ . '/assets/images/poktan/' . intval($poktan['id']) . '/';
                    if (is_dir($folder)) {
                        foreach (scandir($folder) as $f) {
                            if (in_array($f, ['.', '..'])) continue;
                            $galleryThumbs[] = 'assets/images/poktan/' . intval($poktan['id']) . '/' . $f;
                        }
                    }
                    ?>
                    <div class="w-full bg-black rounded flex justify-center items-center overflow-hidden relative"
                        style="height: 420px;">
                        <button onclick="navSlide(-1)"
                            class="absolute left-8 z-10 text-white/70 hover:text-white text-3xl focus:outline-none transition-colors"
                            aria-label="Previous image">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <img id="mainImage" src="<?= htmlspecialchars($mainImg) ?>" alt="Foto Utama"
                            class="w-full h-full object-contain">
                        <button onclick="navSlide(1)"
                            class="absolute right-8 z-10 text-white/70 hover:text-white text-3xl focus:outline-none transition-colors"
                            aria-label="Next image">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>

                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1" id="thumbWrapper">
                        <div
                            class="thumb-item w-20 h-20 border-2 border-emerald-600 rounded overflow-hidden flex-shrink-0 cursor-pointer transition-all">
                            <img class="detail-thumb-img w-full h-full object-cover"
                                src="<?= htmlspecialchars($mainImg) ?>" alt="thumb-main">
                        </div>
                        <?php foreach($galleryThumbs as $g): ?>
                        <div
                            class="thumb-item w-20 h-20 border border-slate-200 rounded overflow-hidden flex-shrink-0 cursor-pointer transition-all hover:border-emerald-500">
                            <img class="detail-thumb-img w-full h-full object-cover" src="<?= htmlspecialchars($g) ?>"
                                alt="thumb">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- BALOK DESKRIPSI -->
                <div class="bg-white border border-slate-200 rounded-md p-6 shadow-sm">
                    <h2 class="text-xl font-bold text-[#002f34] border-b border-slate-100 pb-3 mb-4">Detail Informasi
                    </h2>
                    <div class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                        <div>
                            <span class="text-slate-400 block text-xs">Nama Kelompok</span>
                            <span
                                class="font-medium text-slate-800 text-base"><?= htmlspecialchars($poktan['nama_kelompok']) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-xs">Nama Ketua</span>
                            <span
                                class="font-medium text-slate-800 text-base"><?= htmlspecialchars($poktan['nama_ketua']) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-xs">Wilayah Kecamatan</span>
                            <span class="font-medium text-slate-800 text-base">Kec.
                                <?= htmlspecialchars($poktan['kecamatan']) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-xs">Kapasitas Anggota</span>
                            <span
                                class="font-medium text-emerald-700 text-base"><?= intval($poktan['jumlah_anggota'] ?? 0) ?>
                                Anggota </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-xs">Total Riwayat Sewa Jasa</span>
                            <span class="font-semibold text-emerald-700 text-base"><?= $total_booking ?> Kali</span>
                        </div>
                    </div>
                </div>

                <!-- BALOK LIPAT ANGGOTA -->
                <div class="bg-white border border-slate-200 rounded-md p-6 shadow-sm">
                    <button id="daftarAnggotaBtn" aria-expanded="false" onclick="toggleAnggota()"
                        class="w-full flex items-center justify-between focus:outline-none">
                        <h2 class="text-lg font-bold text-[#002f34]">Daftar Anggota Tani Terintegrasi</h2>
                        <i class="fa fa-chevron-down ui-transition text-slate-400" style="transform:rotate(0deg);"></i>
                    </button>
                    <div id="daftarAnggotaList" class="mt-4 hidden">
                        <?php
                        if(!empty($poktan['daftar_nama_petani'])) {
                            $list_nama = explode(',', $poktan['daftar_nama_petani']);
                            echo '<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">';
                            $no = 1;
                            foreach($list_nama as $nama_petani) {
                                echo '<div class="flex items-center gap-2 border border-slate-100 bg-slate-50/70 p-2.5 rounded shadow-sm text-xs md:text-sm">';
                                echo '<span class="text-slate-400 font-semibold">' . $no++ . '.</span>';
                                echo '<span class="text-slate-700 font-medium truncate">' . htmlspecialchars(trim($nama_petani)) . '</span>';
                                echo '</div>';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="text-slate-400 italic text-sm py-1">Belum ada daftar nama petani terintegrasi.</div>';
                        }
                        ?>
                    </div>
                </div>

                <!-- BALOK LOKASI MAPS -->
                <div class="bg-white border border-slate-200 rounded-md p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-[#002f34] mb-3">Lokasi Pemetaan Kelompok</h2>
                    <div id="map" class="w-full h-64 border border-slate-200 rounded z-10 shadow-inner"></div>
                </div>
            </div>

            <!-- KOLOM KANAN (SIDEBAR) -->
            <div class="space-y-4 lg:sticky lg:top-40">
                <div class="bg-white border border-slate-200 rounded-md p-6 shadow-sm">
                    <?php if (!empty($poktan['harga_sewa'])): ?>
                    <div class="flex items-baseline mb-1">
                        <span class="text-3xl font-black text-[#002f34]">Rp
                            <?= number_format(intval($poktan['harga_sewa']), 0, ',', '.') ?></span>
                        <span class="text-xs text-slate-400 ml-1">/ hari</span>
                    </div>
                    <?php endif; ?>

                    <h1 class="text-base font-semibold text-slate-700 leading-snug line-clamp-2 mb-4">
                        <?= htmlspecialchars($poktan['nama_kelompok']) ?></h1>

                    <div class="text-slate-400 text-xs flex justify-between border-t border-slate-100 pt-3 mb-5">
                        <span><i class="fas fa-map-marker-alt mr-1"></i>Kec.
                            <?= htmlspecialchars($poktan['kecamatan']) ?>, Pandeglang</span>
                        <span>Aktif</span>
                    </div>

                    <?php
                        $owner_id = intval($poktan['user_id'] ?? 0);
                        $current_user_id = isset($_SESSION['id']) ? intval($_SESSION['id']) : 0;
                        $current_role = $_SESSION['role'] ?? null;
                        $is_owner = ($current_user_id > 0 && $owner_id > 0 && $current_user_id === $owner_id);
                        $chat_target = $owner_id > 0 ? $owner_id : $poktan['id'];
                    ?>

                    <?php if ($current_role === 'user'): ?>
                    <a href="booking.php?poktan_id=<?= $poktan['id'] ?>"
                        class="w-full bg-[#002f34] hover:bg-[#002f34]/90 text-white text-sm font-bold py-3 px-4 rounded flex items-center justify-center gap-2 transition-all shadow-sm">
                        <i class="far fa-calendar-check text-base"></i> Sewa Jasa Sekarang
                    </a>
                    <?php elseif ($current_role === 'poktan' && $is_owner): ?>
                    <div class="self-disabled">
                        <button type="button"
                            class="w-full bg-slate-200 text-slate-400 text-sm font-bold py-3 px-4 rounded flex items-center justify-center gap-2"
                            disabled>
                            <i class="far fa-calendar-check text-base"></i> Sewa Jasa Sekarang
                        </button>
                        <div class="forbidden-overlay text-xs font-semibold text-slate-500"
                            title="Tidak bisa menyewa diri sendiri"><i class="fas fa-ban mr-1"></i> Hak Akses Pemilik
                        </div>
                    </div>
                    <?php else: ?>
                    <a href="auth/login_user_poktan.php"
                        class="w-full bg-primary hover:bg-primary/80 text-white text-sm font-bold py-3 px-4 rounded flex items-center justify-center gap-2 transition-all shadow-sm">
                        <i class="far fa-calendar-check text-base"></i> Sewa Jasa Sekarang
                    </a>
                    <?php endif; ?>
                </div>

                <div class="bg-white border border-slate-200 rounded-md p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-4">
                        <div>
                            <span class="text-[11px] text-slate-400 block">Ketua</span>
                            <h3 class="text-sm font-bold text-[#002f34]"><?= htmlspecialchars($poktan['nama_ketua']) ?>
                            </h3>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['id'])): ?>
                    <?php if ($is_owner): ?>
                    <div class="self-disabled">
                        <button type="button"
                            class="w-full border-2 border-primary text-primary bg-transparent font-bold py-2.5 px-4 rounded text-xs flex items-center justify-center gap-2"
                            disabled>
                            <i class="far fa-comments text-base"></i> Chat Dengan Penjual
                        </button>
                        <div class="forbidden-overlay text-xs font-semibold text-slate-500"><i
                                class="fas fa-ban mr-1"></i> Ini Akun Anda</div>
                    </div>
                    <?php else: ?>
                    <a href="chat.php?receiver_id=<?= $chat_target ?>"
                        class="w-full border-2 border-[#002f34] text-[#002f34] bg-white hover:bg-slate-50 font-bold py-2.5 px-4 rounded text-xs flex items-center justify-center gap-2 transition-colors">
                        <i class="far fa-comments text-base"></i> Chat Dengan Penjual
                    </a>
                    <?php endif; ?>
                    <?php else: ?>
                    <a href="auth/login_user_poktan.php"
                        class="w-full border-2 border-green-700 text-green-700 bg-white font-bold py-2.5 px-4 rounded text-xs flex items-center justify-center gap-2 transition-colors">
                        <i class="far fa-comments text-base"></i> Chat Dengan Penjual
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- BALOK REKOMENDASI: Menggunakan Struktur Card Premium h-96 Terbaru -->
        <?php if(!empty($recommendations)): ?>
        <section class="mt-8 border-t border-slate-200 pt-6">
            <h2 class="text-[20px] font-bold text-[#002f34] mb-4">Rekomendasi dari wilayah yang sama (Kecamatan
                <?= htmlspecialchars($kecamatan) ?>)</h2>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                <?php 
                foreach($recommendations as $rec_item): 
                    $rFoto = !empty($rec_item['foto_poktan']) ? $rec_item['foto_poktan'] : 'default.jpg';
                    $imgSrc = file_exists(__DIR__ . '/assets/images/poktan/' . $rFoto) ? 'assets/images/poktan/' . $rFoto : 'assets/images/default.jpg';
                ?>
                <article
                    class="bg-white border border-slate-200 rounded-sm overflow-hidden flex flex-col justify-between h-96 cursor-pointer relative shadow-sm hover:shadow-md transition-shadow"
                    onclick="window.location.href='detail.php?id=<?= $rec_item['id'] ?>'">

                    <div class="w-full aspect-[4/3] bg-slate-50 overflow-hidden relative">
                        <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Foto Kelompok"
                            class="w-full h-full object-cover">
                        <?php if(isset($rec_item['jarak'])): ?>
                        <div
                            class="absolute top-0 right-0 bg-emerald-600 text-white px-2 py-0.5 text-[9px] font-medium rounded-bl shadow-sm">
                            <i class="fas fa-location-arrow mr-1"></i><?= number_format($rec_item['jarak'], 1) ?> km
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="p-3.5 flex-grow flex flex-col justify-between bg-white">
                        <div class="mb-2">
                            <h3 class="text-[13px] font-semibold text-slate-800 line-clamp-2 leading-snug mb-1">
                                <?= htmlspecialchars($rec_item['nama_kelompok']) ?>
                            </h3>
                            <p class="text-[10px] text-slate-400 font-medium mb-3">
                                Kec. <?= htmlspecialchars($rec_item['kecamatan']) ?>
                            </p>

                            <div
                                class="flex flex-col gap-1.5 text-[10px] text-slate-500 border-t border-slate-100 pt-2.5">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas fa-users text-slate-400 w-3"></i>
                                    <?= intval($rec_item['jumlah_anggota'] ?? 0) ?> Anggota
                                </span>
                                <span class="flex items-center gap-1.5">
                                    <i class="fas fa-calendar-check text-slate-400 w-3"></i>
                                    <?= intval($rec_item['total_booking']) ?>x Booking
                                </span>
                            </div>
                        </div>

                        <div
                            class="pt-2 text-[10px] border-t border-slate-100 flex justify-between items-center bg-white">
                            <div>
                                <span class="text-[9px] text-slate-400 block mb-0.5">Tarif Sewa</span>
                                <span class="text-xs font-semibold text-green-700">
                                    Rp <?= number_format($rec_item['harga_sewa'] ?? 150000, 0, ',', '.') ?>
                                    <span class="text-[9px] text-slate-400 font-normal">/ Hari</span>
                                </span>
                            </div>
                            <div class="flex items-center">
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                                <a href="chat.php?receiver_id=<?= $rec_item['id'] ?>" onclick="event.stopPropagation();"
                                    class="border border-slate-200 text-slate-600 hover:bg-slate-50 p-1.5 rounded-md text-xs flex items-center justify-center transition-colors"
                                    aria-label="Chat">
                                    <i class="far fa-comments"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        var map = L.map('map').setView([<?= $lat ?>, <?= $lng ?>], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.marker([<?= $lat ?>, <?= $lng ?>]).addTo(map)
            .bindPopup(
                '<b><?= htmlspecialchars($poktan['nama_kelompok']) ?></b><br>Kecamatan <?= htmlspecialchars($poktan['kecamatan']) ?>'
            )
            .openPopup();
    });

    function toggleMenu() {
        const menu = document.getElementById('mobileMenu');
        menu.classList.toggle('active');
    }

    function toggleAnggota() {
        const btn = document.getElementById('daftarAnggotaBtn');
        const list = document.getElementById('daftarAnggotaList');
        const icon = btn.querySelector('i.fa');
        const expanded = btn.getAttribute('aria-expanded') === 'true';
        if (expanded) {
            list.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
            if (icon) icon.style.transform = 'rotate(0deg)';
        } else {
            list.classList.remove('hidden');
            btn.setAttribute('aria-expanded', 'true');
            if (icon) icon.style.transform = 'rotate(180deg)';
        }
    }

    let currentImgIndex = 0;
    const imageList = [];

    document.addEventListener('DOMContentLoaded', function() {
        const mainImgElem = document.getElementById('mainImage');
        const thumbNodes = document.querySelectorAll('.detail-thumb-img');
        const thumbItems = document.querySelectorAll('.thumb-item');

        if (!mainImgElem || thumbNodes.length === 0) return;

        thumbNodes.forEach(img => {
            imageList.push(img.src);
        });

        window.changeImage = function(index) {
            if (index < 0 || index >= imageList.length) return;
            currentImgIndex = index;

            mainImgElem.style.opacity = '0';
            setTimeout(() => {
                mainImgElem.src = imageList[currentImgIndex];
                mainImgElem.style.opacity = '1';
            }, 150);

            thumbItems.forEach((item, idx) => {
                if (idx === currentImgIndex) {
                    item.classList.add('border-emerald-600', 'border-2');
                    item.classList.remove('border-slate-200');
                    item.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest',
                        inline: 'center'
                    });
                } else {
                    item.classList.remove('border-emerald-600', 'border-2');
                    item.classList.add('border-slate-200');
                }
            });
        };

        thumbItems.forEach((thumb, idx) => {
            thumb.removeAttribute('onclick');
            thumb.addEventListener('click', function() {
                changeImage(idx);
            });
        });

        window.navSlide = function(direction) {
            let nextIndex = currentImgIndex + direction;
            if (nextIndex >= imageList.length) {
                nextIndex = 0;
            } else if (nextIndex < 0) {
                nextIndex = imageList.length - 1;
            }
            changeImage(nextIndex);
        };
    });
    </script>
</body>

</html>