<?php
session_start();
require_once 'config/database.php';

// Pastikan untuk mendefinisikan array_map di PHP untuk menambahkan harga sewa default
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$kecamatan_filter = isset($_GET['kecamatan']) ? mysqli_real_escape_string($conn, $_GET['kecamatan']) : '';

// Parameter untuk fitur deteksi jarak
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;

$kecamatan_pandeglang = ['Angsana','Banjar','Bojong','Cadasari','Carita','Cibaliung','Cibitung','Cigeulis','Cikedal','Cikeusik','Cimanggu','Cimanuk','Cipeucang','Cisata','Jiput','Kaduhejo','Karang Tanjung','Koroncong','Labuan','Majasari','Mandalawangi','Mekarjaya','Menes','Munjul','Pagelaran','Pandeglang','Panimbang','Patia','Picung','Pulosari','Saketi','Sindangresmi','Sobang','Sukaresmi','Sumur'];

// Hitung top kecamatan berdasarkan jumlah booking untuk badge di landing page
$top_kecamatan = query("SELECT kt.kecamatan, COUNT(b.id) as total FROM bookings b JOIN kelompok_tani kt ON b.poktan_id = kt.id GROUP BY kt.kecamatan ORDER BY total DESC LIMIT 5");

// Ambil data untuk JSON (Autocomplete Search). Ditambahkan column harga_sewa
$all_poktan_query = query("SELECT id, nama_kelompok, kecamatan, nama_ketua, harga_sewa FROM kelompok_tani");
$mapped_poktan = array_map(function($p) {
    // Berikan harga default jika null untuk tampilan suggestion
    $p['harga_sewa'] = !empty($p['harga_sewa']) ? $p['harga_sewa'] : 150000;
    return $p;
}, $all_poktan_query);
$json_poktan_list = json_encode($mapped_poktan);

$unread_chats = 0;
if (isset($_SESSION['id'])) {
    $uid = intval($_SESSION['id']);
    $notif_res = query("SELECT COUNT(*) as total FROM messages WHERE receiver_id = $uid");
    if (!empty($notif_res)) {
        $unread_chats = intval($notif_res[0]['total']);
    }
}

$rekomendasi_tags = [];
if (!empty($kecamatan_filter) && $kecamatan_filter != 'terdekat') {
    $tag_query = query("SELECT id, nama_kelompok FROM kelompok_tani WHERE kecamatan = '$kecamatan_filter' LIMIT 3");
    foreach ($tag_query as $t) {
        $rekomendasi_tags[] = ['label' => $t['nama_kelompok'], 'url' => "index.php?search=" . urlencode($t['nama_kelompok']) . "&kecamatan=" . urlencode($kecamatan_filter)];
    }
}
if (count($rekomendasi_tags) < 3) {
    $tag_query_default = query("SELECT id, nama_kelompok, kecamatan FROM kelompok_tani ORDER BY id DESC LIMIT 4");
    foreach ($tag_query_default as $t) {
        $rekomendasi_tags[] = ['label' => $t['nama_kelompok'] . " (" . $t['kecamatan'] . ")", 'url' => "index.php?search=" . urlencode($t['nama_kelompok'])];
    }
}

// Modifikasi Query untuk mendeteksi Jarak Terdekat jika lat & lng tersedia
if ($lat !== null && $lng !== null) {
    // Haversine formula
    $query_sql = "SELECT *, (6371 * acos(cos(radians($lat)) * cos(radians(latitude)) * cos(radians(longitude) - radians($lng)) + sin(radians($lat)) * sin(radians(latitude)))) AS jarak FROM kelompok_tani WHERE 1=1";
} else {
    $query_sql = "SELECT * FROM kelompok_tani WHERE 1=1";
}

if ($search != '') {
    $query_sql .= " AND (nama_kelompok LIKE '%$search%' OR nama_ketua LIKE '%$search%')";
}
if ($kecamatan_filter != '' && $kecamatan_filter != 'terdekat') {
    $query_sql .= " AND kecamatan = '$kecamatan_filter'";
}

if ($lat !== null && $lng !== null) {
    $query_sql .= " ORDER BY jarak ASC";
}

$poktan_list = query($query_sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sipoktan Pandeglang</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

    /* Green opacity rendah untuk menu-menu */
    .menu-green-bg {
        background-color: rgba(26, 116, 49, 0.12);
    }

    .menu-green-bg:hover {
        background-color: rgba(26, 116, 49, 0.20);
    }

    @keyframes shimmer {
        0% {
            background-position: -200% 0;
        }

        100% {
            background-position: 200% 0;
        }
    }

    .shimmer-bg {
        background: linear-gradient(90deg, #f3f4f6 25%, #e5e7eb 50%, #f3f4f6 75%);
        background-size: 200% 100%;
        animation: shimmer 1.5s infinite linear;
    }

    /* Custom Dropdown Style seperti contoh gambar */
    .custom-dropdown {
        position: relative;
        min-width: 200px;
    }

    .custom-dropdown-select {
        appearance: none;
        -webkit-appearance: none;
        background-color: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 10px 16px;
        padding-right: 40px;
        font-size: 13px;
        font-weight: 500;
        color: #1f2937;
        cursor: pointer;
        width: 100%;
        transition: all 0.2s ease;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236b7280' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 12px;
    }

    .custom-dropdown-select:hover {
        border-color: #1a7431;
        box-shadow: 0 0 0 3px rgba(26, 116, 49, 0.1);
    }

    .custom-dropdown-select:focus {
        outline: none;
        border-color: #1a7431;
        box-shadow: 0 0 0 3px rgba(26, 116, 49, 0.15);
    }

    /* Custom Dropdown Options Styling */
    .custom-dropdown-select option {
        padding: 8px 12px;
        font-size: 13px;
    }

    .custom-dropdown-select optgroup {
        font-weight: 600;
        color: #1f2937;
        background-color: #f9fafb;
        padding: 8px 12px;
    }

    /* Mobile Hamburger Menu Styles */
    .mobile-menu {
        display: none;
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        min-width: 200px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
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
        transition: background-color 0.2s;
        text-decoration: none;
        border-bottom: 1px solid #f3f4f6;
    }

    .mobile-menu a:hover {
        background-color: #f3f4f6;
    }

    .hamburger-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 4px;
        width: 30px;
        height: 30px;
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

    .hamburger-btn.active span:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }

    .hamburger-btn.active span:nth-child(2) {
        opacity: 0;
    }

    .hamburger-btn.active span:nth-child(3) {
        transform: rotate(-45deg) translate(5px, -5px);
    }

    @media (max-width: 768px) {
        .hide-mobile {
            display: none !important;
        }

        .show-mobile {
            display: block !important;
        }

        .mobile-nav-actions {
            display: flex !important;
            align-items: center;
            gap: 0.75rem;
        }

        .desktop-nav-actions {
            display: none !important;
        }

        .logo-container {
            display: none !important;
        }

        .mobile-only-search {
            display: block !important;
        }

        .desktop-search {
            display: none !important;
        }
    }

    @media (min-width: 769px) {
        .show-mobile {
            display: none !important;
        }

        .mobile-nav-actions {
            display: none !important;
        }

        .desktop-nav-actions {
            display: flex !important;
        }

        .logo-container {
            display: block !important;
        }

        .mobile-only-search {
            display: none !important;
        }

        .desktop-search {
            display: block !important;
        }
    }
    </style>
</head>

<body class="bg-[#f5f5f5] text-[#222222] font-normal antialiased flex flex-col min-h-screen">

    <!-- NAVBAR PREMIUM -->
    <nav class="bg-primary text-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">

            <!-- TOP BAR - Hidden on mobile -->
            <div
                class="hide-mobile flex justify-between items-center py-1.5 text-[11px] border-b border-white/10 opacity-90">
                <div class="flex items-center gap-4">
                    <span>Bantuan</span>
                    <span class="text-white/30">|</span>
                    <span>Panduan Kemitraan Lahan</span>
                </div>
                <div class="flex items-center gap-4">
                    <?php if(isset($_SESSION['role'])): ?>
                    <?php if($_SESSION['role'] === 'poktan'): ?>
                    <a href="poktan/dahboard.php" class="text-white font-semibold"><i
                            class="far fa-user-circle mr-1"></i>Halo, <?= htmlspecialchars($_SESSION['nama']) ?></a>
                    <span class="text-white/30">|</span>
                    <a href="auth/logout.php" class="text-rose-300 font-medium">Keluar</a>
                    <?php else: ?>
                    <span><i class="far fa-user-circle mr-1"></i>Halo, <span
                            class="font-semibold text-emerald-200"><?= htmlspecialchars($_SESSION['nama']) ?></span></span>
                    <span class="text-white/30">|</span>
                    <a href="auth/logout.php" class="text-rose-300 font-medium">Keluar</a>
                    <?php endif; ?>
                    <?php else: ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- MAIN BAR -->
            <div class="py-4 flex items-center justify-between gap-6 relative">
                <!-- Logo - Hidden on mobile -->
                <div class="logo-container flex-shrink-0">
                    <a href="index.php" class="block">
                        <img src="assets/images/logo.png" alt="Logo" class="h-10 w-auto object-contain">
                    </a>
                </div>

                <!-- SEARCHBAR - Desktop -->
                <div class="desktop-search flex-1 max-w-4xl relative">
                    <!-- Form Flex untuk mensejajarkan elemen -->
                    <form action="index.php" method="GET" id="searchForm" class="flex items-center gap-3 w-full">

                        <!-- 1. Kecamatan Dropdown Custom Style seperti contoh gambar -->
                        <div class="custom-dropdown">
                            <select name="kecamatan" id="kecamatanSelect" class="custom-dropdown-select">
                                <!-- Group: Lokasi saat ini -->
                                <optgroup label="Lokasi saat ini">
                                    <option value="" <?= $kecamatan_filter == '' && $lat === null ? 'selected' : '' ?>>
                                        Semua Wilayah
                                    </option>
                                    <?php if($lat !== null): ?>
                                    <option value="terdekat" selected class="text-emerald-600 font-semibold">
                                        Lokasi Terdeteksi
                                    </option>
                                    <?php else: ?>
                                    <option value="terdekat" class="text-emerald-600">
                                        Gunakan Lokasi Saya
                                    </option>
                                    <?php endif; ?>
                                </optgroup>

                                <!-- Group: LOKASI TERKINI (3 kecamatan populer) -->
                                <optgroup label="LOKASI TERKINI">
                                    <?php 
                                    $top_kecamatan_names = [];
                                    foreach($top_kecamatan as $tk) {
                                        $top_kecamatan_names[] = $tk['kecamatan'];
                                    }
                                    // Tambahkan beberapa kecamatan populer jika kurang dari 3
                                    $popular_kecamatan = ['Pagelaran', 'Pandeglang', 'Labuan'];
                                    $display_kecamatan = array_unique(array_merge($top_kecamatan_names, $popular_kecamatan));
                                    $display_kecamatan = array_slice($display_kecamatan, 0, 3);
                                    
                                    foreach($display_kecamatan as $kec_populer):
                                    ?>
                                    <option value="<?= htmlspecialchars($kec_populer) ?>"
                                        <?= $kecamatan_filter == $kec_populer ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($kec_populer) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>

                                <!-- Group: Semua Kecamatan -->
                                <optgroup label="Semua Kecamatan">
                                    <?php foreach($kecamatan_pandeglang as $kec): ?>
                                    <option value="<?= htmlspecialchars($kec) ?>"
                                        <?= $kecamatan_filter == $kec ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($kec) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>

                        <!-- 2. Input Search -->
                        <div class="bg-white p-1 rounded-xl shadow-sm flex items-center flex-1 relative">
                            <input type="text" id="searchInput" name="search" value="<?= htmlspecialchars($search) ?>"
                                autocomplete="off" placeholder="Cari kelompok tani atau nama ketua..."
                                class="flex-1 px-4 py-1.5 text-xs md:text-sm text-slate-800 placeholder-slate-400 bg-transparent focus:outline-none">
                            <button type="submit"
                                class="bg-search-green text-white px-6 py-2 rounded-xl text-xs md:text-sm font-medium hover:opacity-90 ui-transition flex items-center justify-center shrink-0">
                                <i class="fas fa-search mr-2"></i>Cari
                            </button>

                            <!-- Suggestion Box dipindah ke dalam Wrapper Search agar presisi lebarnya -->
                            <div id="suggestionBox"
                                class="absolute top-full left-0 right-0 mt-2 bg-white border border-slate-200 rounded-xl shadow-xl hidden overflow-hidden z-50 text-slate-800">
                                <ul id="suggestionList" class="max-h-64 overflow-y-auto divide-y divide-slate-100"></ul>
                            </div>
                        </div>
                    </form>

                    <div class="hidden md:flex items-center gap-3 text-[11px] text-white/90 mt-2 px-1 truncate">
                        <?php foreach($rekomendasi_tags as $tag): ?>
                        <a href="<?= $tag['url'] ?>"
                            class="hover:text-amber-200 underline decoration-white/20"><?= htmlspecialchars($tag['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SEARCHBAR - Mobile (Tetap Sesuai Permintaan) -->
                <div class="mobile-only-search flex-1 max-w-3xl relative">
                    <form action="index.php" method="GET" id="mobileSearchForm">
                        <div class="bg-white p-1 rounded-full shadow-sm flex items-center">
                            <input type="text" id="mobileSearchInput" name="search"
                                value="<?= htmlspecialchars($search) ?>" autocomplete="off"
                                placeholder="Cari kelompok tani..."
                                class="w-full px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 bg-transparent focus:outline-none">
                            <button type="submit"
                                class="bg-search-green text-white px-4 py-1.5 rounded-full text-xs font-medium hover:opacity-90 ui-transition">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- NAVIGATION ACTIONS - Desktop -->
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

                <!-- MOBILE NAVIGATION ACTIONS -->
                <div class="mobile-nav-actions flex items-center gap-3">
                    <?php if(isset($_SESSION['role'])): ?>
                    <a href="chat.php" class="hover:scale-105 transition-transform relative text-lg block py-1">
                        <i class="far fa-comments"></i>
                        <?php if($unread_chats > 0): ?><span
                            class="absolute -top-1.5 -right-1.5 bg-rose-600 text-white text-[9px] font-bold px-1.5 rounded-full"><?= $unread_chats ?></span><?php endif; ?>
                    </a>
                    <?php endif; ?>

                    <!-- Hamburger Button -->
                    <button class="hamburger-btn" onclick="toggleMenu()" aria-label="Toggle menu">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>

                <!-- Mobile Dropdown Menu -->
                <div id="mobileMenu" class="mobile-menu">
                    <?php if(isset($_SESSION['role'])): ?>
                    <a href="auth/logout.php" class="text-rose-600 font-medium">
                        <i class="fas fa-sign-out-alt mr-2"></i>Keluar
                    </a>
                    <?php else: ?>
                    <a href="auth/login_user_poktan.php">
                        <i class="fas fa-sign-in-alt mr-2"></i>Masuk
                    </a>
                    <a href="auth/register_choose.php" class="font-medium text-emerald-600">
                        <i class="fas fa-user-plus mr-2"></i>Daftar
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO BANNER -->
    <header class="max-w-7xl mx-auto px-4 w-full mt-4">
        <div class="relative w-full h-[150px] md:h-[280px] rounded-sm overflow-hidden shadow-sm">
            <img src="assets/images/banner.jpg" alt="Banner" class="w-full h-full object-cover">
            <div
                class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent flex flex-col justify-end p-4 text-white">
                <h1 class="text-sm md:text-lg font-bold mb-0.5">Kemitraan Penanganan Lahan Profesional Pandeglang</h1>
                <p class="text-[10px] md:text-xs text-slate-200 opacity-90 max-w-lg">Cari kelompok tani terpercaya untuk
                    manajemen pembajakan tanah dan irigasi.</p>
            </div>
        </div>
    </header>

    <!-- CONTENT BODY -->
    <main class="flex-grow max-w-7xl mx-auto px-4 py-5 w-full">

        <!-- MENU GRID DENGAN GREEN OPACITY RENDAH -->
        <div class="bg-white pt-5 pb-5 px-4 rounded-sm shadow-sm border border-slate-200 mb-5">
            <div class="grid grid-cols-4 md:grid-cols-8 gap-y-6 gap-x-2 text-center">
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-tractor text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Sewa Traktor</span>
                </a>
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-industry text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Penggilingan
                        Gabah</span>
                </a>
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-seedling text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Bibit Padi</span>
                </a>
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-flask text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Obat & Pupuk</span>
                </a>
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-water text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Irigasi Air</span>
                </a>
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-sickle text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Jasa Panen</span>
                </a>
                <a href="#" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-users text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Penyuluhan</span>
                </a>
                <a href="index.php" class="group flex flex-col items-center gap-2 hover:-translate-y-1 ui-transition">
                    <div
                        class="w-12 h-12 md:w-14 md:h-14 menu-green-bg text-emerald-700 rounded-2xl flex items-center justify-center transition-colors border border-emerald-200/50 shadow-sm">
                        <i class="fas fa-bars text-xl md:text-2xl"></i>
                    </div>
                    <span class="text-[10px] md:text-xs font-medium text-slate-700 leading-tight">Semua Menu</span>
                </a>
            </div>
        </div>

        <!-- Shimmer Skeleton -->
        <div id="skeletonContainer" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <?php for($i = 0; $i < 4; $i++): ?>
            <div
                class="bg-white border border-slate-200 rounded-sm overflow-hidden p-0 flex flex-col justify-between h-72">
                <div class="w-full aspect-[4/3] shimmer-bg"></div>
                <div class="p-3 space-y-2 flex-grow">
                    <div class="h-4 shimmer-bg rounded w-3/4"></div>
                    <div class="h-3 shimmer-bg rounded w-1/2"></div>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <!-- SIMETRIS PRODUCT CONTAINER -->
        <div id="realCardsContainer" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 hidden">
            <?php if(empty($poktan_list)): ?>
            <div
                class="col-span-full text-center py-12 text-xs text-slate-400 bg-white border border-slate-200 rounded-sm">
                Tidak ada kelompok tani ditemukan.
            </div>
            <?php else: ?>
            <?php foreach($poktan_list as $poktan): ?>
            <div class="bg-white border border-slate-200 rounded-sm overflow-hidden flex flex-col justify-between shadow-sm group cursor-pointer relative"
                onclick="goToDetail(event, 'detail.php?id=<?= $poktan['id'] ?>')"
                onkeydown="if(event.key==='Enter' || event.key===' '){ goToDetail(event, 'detail.php?id=<?= $poktan['id'] ?>') }"
                role="button" tabindex="0" aria-label="Lihat detail <?= htmlspecialchars($poktan['nama_kelompok']) ?>">

                <div class="w-full aspect-[4/3] bg-slate-50 overflow-hidden relative">
                    <?php
                    $fotoFile = isset($poktan['foto_poktan']) ? $poktan['foto_poktan'] : 'default.jpg';
                    $p1 = __DIR__ . '/assets/images/poktan/' . $fotoFile;
                    $p2 = __DIR__ . '/assets/images/' . $fotoFile;
                    if (file_exists($p1)) {
                        $imgSrc = 'assets/images/poktan/' . $fotoFile;
                    } elseif (file_exists($p2)) {
                        $imgSrc = 'assets/images/' . $fotoFile;
                    } else {
                        $imgSrc = 'assets/images/default.jpg';
                    }
                    ?>
                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Img" class="w-full h-full object-cover">

                    <!-- Badge Lokasi Jarak (Pojok Kanan Atas, Menempel, Rounded Bawah Kiri) -->
                    <?php if(isset($poktan['jarak'])): ?>
                    <div
                        class="absolute top-0 right-0 bg-emerald-600 text-white px-2 py-1 text-[10px] font-bold rounded-bl-xl shadow-sm flex items-center z-10">
                        <i class="fas fa-location-arrow mr-1"></i><?= number_format($poktan['jarak'], 1) ?> km
                    </div>
                    <?php endif; ?>
                </div>

                <div class="p-3 flex-grow flex flex-col justify-between">
                    <div class="mb-2">
                        <h3 class="text-[18px] font-semibold text-slate-800 line-clamp-2 min-h-[32px]">
                            <?= htmlspecialchars($poktan['nama_kelompok']) ?></h3>
                        <div class="mt-0.5">
                            <p class="text-[11px] text-slate-700">Kec. <?= htmlspecialchars($poktan['kecamatan']) ?></p>
                            <p class="text-[10px] text-slate-700">Jumlah Anggota:
                                <?= intval($poktan['jumlah_anggota'] ?? 0) ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 pt-2 text-[10px] items-center">
                        <div class="flex items-center">
                            <div>
                                <span class="text-[10px] text-slate-700 block">Tarif Sewa</span>
                                <span class="inline-flex items-baseline gap-1 text-xl font-bold text-green-700">Rp
                                    <span><?= number_format($poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?></span>
                                    <span class="text-[9px] text-slate-500">/hari</span>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-end justify-end gap-3">
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                            <a href="chat.php?receiver_id=<?= $poktan['id'] ?>"
                                class="no-card-link text-center bg-primary text-white py-1.5 px-3 rounded-sm font-medium"><i
                                    class="far fa-comments"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php include_once 'footer.php'; ?>

    <script>
    // FUNGSI DETEKSI JARAK TERDEKAT (GEOLOCATION API)
    function getLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                // Ambil filter teks yang sedang aktif
                const searchVal = document.getElementById('searchInput').value;

                let redirectUrl = `index.php?lat=${lat}&lng=${lng}`;
                if (searchVal) redirectUrl += `&search=${encodeURIComponent(searchVal)}`;
                // Set parameter kecamatan ke 'terdekat' di URL agar sistem tahu ini mode GPS
                redirectUrl += `&kecamatan=terdekat`;

                window.location.href = redirectUrl;

            }, function(error) {
                alert("Gagal mendapatkan lokasi. Pastikan GPS/Location Anda aktif dan diizinkan oleh browser.");
                // Reset dropdown ke Semua Wilayah jika gagal
                document.getElementById('kecamatanSelect').value = "";
            });
        } else {
            alert("Maaf, browser Anda tidak mendukung fitur deteksi lokasi.");
            document.getElementById('kecamatanSelect').value = "";
        }
    }

    // Intersep perubahan dropdown Kecamatan
    document.getElementById('kecamatanSelect').addEventListener('change', function(e) {
        if (this.value === 'terdekat') {
            e.preventDefault();
            // Ubah teks sementara untuk indikator loading
            this.options[this.selectedIndex].text = '⏳ Mencari...';
            getLocation();
        } else {
            // Submit form biasa jika pilih kecamatan normal
            this.form.submit();
        }
    });

    // Toggle mobile menu
    function toggleMenu() {
        const menu = document.getElementById('mobileMenu');
        const btn = document.querySelector('.hamburger-btn');
        menu.classList.toggle('active');
        btn.classList.toggle('active');
    }

    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        const menu = document.getElementById('mobileMenu');
        const btn = document.querySelector('.hamburger-btn');
        const isClickInsideMenu = menu.contains(event.target);
        const isClickInsideBtn = btn.contains(event.target);

        if (!isClickInsideMenu && !isClickInsideBtn && menu.classList.contains('active')) {
            menu.classList.remove('active');
            btn.classList.remove('active');
        }
    });

    window.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => {
            document.getElementById('skeletonContainer').classList.add('hidden');
            document.getElementById('realCardsContainer').classList.remove('hidden');
        }, 400);
    });

    // Desktop search suggestions & Auto Reset
    const dataPoktan = <?= $json_poktan_list ?>;
    const searchInput = document.getElementById('searchInput');
    const suggestionBox = document.getElementById('suggestionBox');
    const suggestionList = document.getElementById('suggestionList');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const val = this.value.trim().toLowerCase();
            suggestionList.innerHTML = '';

            // Auto-Reset jika search dihapus sampai kosong
            if (val.length === 0) {
                suggestionBox.classList.add('hidden');
                // Hapus filter search dengan men-submit form yang kosong
                document.getElementById('searchForm').submit();
                return;
            }

            const filtered = dataPoktan.filter(item => item.nama_kelompok.toLowerCase().includes(val));
            if (filtered.length > 0) {
                suggestionBox.classList.remove('hidden');
                filtered.forEach(item => {
                    const li = document.createElement('li');
                    li.className =
                        'px-4 py-3 hover:bg-slate-50 cursor-pointer text-xs transition-colors border-b border-slate-50 last:border-0';

                    // Format Angka Rupiah
                    const harga = Number(item.harga_sewa).toLocaleString('id-ID');

                    li.innerHTML = `
                        <div class="flex justify-between items-center w-full">
                            <div>
                                <span class="font-medium text-slate-800 block text-[13px]">${item.nama_kelompok}</span>
                                <span class="text-[10px] text-slate-500 mt-0.5 inline-block"><i class="fas fa-map-marker-alt mr-1"></i>Kec. ${item.kecamatan}</span>
                            </div>
                            <div class="text-right whitespace-nowrap pl-3">
                                <span class="text-xs font-bold text-emerald-600 block">Rp ${harga}</span>
                            </div>
                        </div>
                    `;

                    li.addEventListener('click', () => {
                        searchInput.value = item.nama_kelompok;
                        suggestionBox.classList.add('hidden');
                        document.getElementById('searchForm').submit();
                    });
                    suggestionList.appendChild(li);
                });
            } else {
                suggestionBox.classList.add('hidden');
            }
        });
    }

    // Klik di luar suggestion list untuk menutupnya
    document.addEventListener('click', function(e) {
        if (suggestionBox && !searchInput.contains(e.target) && !suggestionBox.contains(e.target)) {
            suggestionBox.classList.add('hidden');
        }
    });

    // Mobile specific navigate function
    function goToDetail(e, url) {
        let el = e.target;
        while (el && el !== e.currentTarget) {
            if (el.tagName === 'A' || el.classList.contains('no-card-link')) {
                return;
            }
            el = el.parentElement;
        }
        window.location.href = url;
    }
    </script>
</body>

</html>