<?php
session_start();
require_once 'config/database.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data = query("SELECT * FROM kelompok_tani WHERE id = $id");

if (empty($data)) {
    header("Location: index.php");
    exit;
}
$poktan = $data[0];

// rekomendasi: poktan lain dari kecamatan yang sama
$kecamatan = isset($poktan['kecamatan']) ? $poktan['kecamatan'] : '';
$recommendations = [];
if (!empty($kecamatan)) {
    $recommendations = query("SELECT * FROM kelompok_tani WHERE kecamatan = '" . addslashes($kecamatan) . "' AND id != $id LIMIT 4");
}

// Menghitung jumlah riwayat penanganan lahan dari database
$count_booking = query("SELECT COUNT(*) as total FROM bookings WHERE poktan_id = $id");
$total_booking = !empty($count_booking) ? $count_booking[0]['total'] : 0;

// Set default koordinat Pandeglang jika data kosong
$lat = !empty($poktan['latitude']) ? $poktan['latitude'] : '-6.3111';
$lng = !empty($poktan['longitude']) ? $poktan['longitude'] : '106.1051';

// Get unread chats count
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- LEAFLET MAPS API (Industry Clean Standard) -->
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

    .mobile-menu a:last-child {
        border-bottom: none;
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

    /* Mobile specific styles */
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

        .desktop-search {
            display: none !important;
        }

        .detail-title {
            font-size: 12px !important;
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

        .desktop-search {
            display: block !important;
        }
    }

    /* When the logged-in poktan views their own page, show normal buttons but
       display a forbidden overlay on hover and prevent clicks. */
    .self-disabled {
        position: relative;
        cursor: not-allowed;
        text-decoration: none;
        color: inherit;
    }

    .self-disabled .forbidden-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0);
        opacity: 0;
        transition: opacity .12s ease, background .12s ease;
        pointer-events: none;
        border-radius: inherit;
    }

    .self-disabled:hover .forbidden-overlay {
        background: rgba(255, 255, 255, 0.86);
        opacity: 1;
    }

    .self-disabled .forbidden-overlay i {
        color: #9ca3af;
        font-size: 1rem;
    }
    </style>
</head>

<body class="bg-[#fcfcfd] text-[#374151] font-normal antialiased flex flex-col min-h-screen">

    <!-- NAVBAR PREMIUM - SAME AS INDEX.PHP -->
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
                    <span><i class="far fa-user-circle mr-1"></i>Halo, <span
                            class="font-semibold text-emerald-200"><?= htmlspecialchars($_SESSION['nama']) ?></span></span>
                    <span class="text-white/30">|</span>
                    <a href="auth/logout.php" class="text-rose-300 font-medium">Keluar</a>
                    <?php else: ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- MAIN BAR -->
            <div class="py-4 flex items-center justify-between gap-6 relative">
                <!-- Logo - Hidden on mobile -->
                <div class="logo-container flex-shrink-0">
                    <a href="index.php" class="block">
                        <img src="assets/images/logo.png" alt="Logo" class="h-9 w-auto object-contain">
                    </a>
                </div>

                <!-- SEARCHBAR - Desktop -->
                <div class="desktop-search flex-1 max-w-3xl relative">
                    <form action="index.php" method="GET" id="searchForm">
                        <div class="bg-white p-1 rounded-xl shadow-sm flex items-center">
                            <input type="text" id="searchInput" name="search" autocomplete="off"
                                placeholder="Cari kelompok tani ..."
                                class="w-full px-3 py-1.5 text-xs md:text-sm text-slate-800 placeholder-slate-400 bg-transparent focus:outline-none">
                            <button type="submit"
                                class="bg-search-green text-white px-6 py-2 rounded-xl text-xs md:text-sm font-medium hover:opacity-90 ui-transition">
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
                            class="bg-white text-emerald-800 px-3 py-1.5 rounded-full shadow-sm">Daftar</a>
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

    <!-- BREADCRUMB -->
    <div class="w-full bg-slate-100 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 py-3 text-[11px] text-slate-500 flex items-center gap-1.5">
            <a href="index.php" class="hover:text-emerald-700 transition-colors">Beranda</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-400">Kecamatan <?= htmlspecialchars($poktan['kecamatan']) ?></span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-800 font-medium"><?= htmlspecialchars($poktan['nama_kelompok']) ?></span>
        </div>
    </div>

    <!-- MAIN BODY CONTENT -->
    <main class="flex-grow max-w-7xl mx-auto px-4 py-6 w-full">
        <div class="bg-white shadow overflow-hidden">
            <div class="p-4 md:p-6">
                <div class="flex flex-col md:flex-row md:gap-8">
                    <!-- Left: Image (450x450 on desktop) -->
                    <div class="w-full overflow-hidden flex-shrink-0" style="max-width:450px;">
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
                        <div style="width:100%; height:450px;">
                            <img id="mainImage" src="<?= htmlspecialchars($mainImg) ?>" alt="Foto Kelompok"
                                style="width:450px; height:450px; max-width:100%; object-fit:cover; object-position:center; display:block;">
                        </div>
                        <?php if(!empty($galleryThumbs)): ?>
                        <?php $thumbs = array_slice($galleryThumbs, 0, 3); ?>
                        <div class="mt-3 grid grid-cols-3 gap-2">
                            <?php foreach($thumbs as $g): ?>
                            <div style="width:100%; padding-top:100%; position:relative; overflow:hidden; ">
                                <img class="detail-thumb-img" src="<?= htmlspecialchars($g) ?>" alt="thumb"
                                    style="position:absolute; inset:0; width:100%; height:100%; object-fit:cover; cursor:pointer;">
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Right: Details -->
                    <div class="md:flex-1 w-full">
                        <div class="mb-4">
                            <h1 class="text-lg md:text-3xl font-semibold text-slate-900">
                                <?= htmlspecialchars($poktan['nama_kelompok']) ?></h1>
                            <p class="text-sm text-slate-500 mt-1">Kecamatan
                                <?= htmlspecialchars($poktan['kecamatan']) ?></p>
                            <?php if (!empty($poktan['harga_sewa'])): ?>
                            <div class="mt-2">
                                <span class="text-green-700  text-xl md:text-3xl font-extrabold">Rp
                                    <?= number_format(intval($poktan['harga_sewa']), 0, ',', '.') ?></span>
                                <span class="text-sm text-black ">/ hari</span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="grid grid-cols-1 gap-2 text-sm">
                            <div class="py-2 px-3">
                                <div>
                                    <div class="text-slate-700 text-xs md:text-sm">Nama Ketua Kelompok</div>
                                    <div class="font-medium text-slate-900 md:text-base">
                                        <?= htmlspecialchars($poktan['nama_ketua']) ?></div>

                                    <div class="text-slate-700 text-xs md:text-sm py-2">Jumlah Anggota</div>
                                    <div class="font-medium text-slate-900 md:text-base">
                                        <?= intval($poktan['jumlah_anggota'] ?? 0) ?> Petani</div>
                                </div>
                            </div>

                            <div class=" px-3">
                                <div>
                                    <div class="text-slate-700 text-xs md:text-sm">Pernah dibooking</div>
                                    <div class="font-medium text-emerald-800 inline-block md:text-base">
                                        <?= $total_booking ?> Kali</div>
                                </div>
                            </div>

                            <!-- Full width: Daftar Anggota (collapsible) -->
                            <div class="border border-slate-200 bg-green-50 py-2 px-3 ">
                                <button id="daftarAnggotaBtn" aria-expanded="false" onclick="toggleAnggota()"
                                    class="w-full flex items-center justify-between gap-3 focus:outline-none">
                                    <div class="text-slate-700 text-xs md:text-sm mb-0 font-bold text-left">
                                        Daftar Anggota Petani
                                    </div>
                                    <div class="text-slate-700 text-xs md:text-sm">
                                        <i class="fa fa-chevron-down ui-transition" aria-hidden="true"
                                            style="transform:rotate(0deg);"></i>
                                    </div>
                                </button>

                                <div id="daftarAnggotaList"
                                    class="text-slate-700 leading-relaxed text-sm md:text-base mt-3 hidden"
                                    aria-hidden="true">
                                    <?php
        if(!empty($poktan['daftar_nama_petani'])) {
            $list_nama = explode(',', $poktan['daftar_nama_petani']);
            
            // Grid container: 1 kolom di HP, otomatis max 3 kolom di layar sedang/besar
            echo '<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">';
            
            $no = 1;
            foreach($list_nama as $nama_petani) {
                echo '<div class="flex items-center gap-2 border border-slate-300 bg-white p-2  shadow-sm text-xs md:text-sm">';
                // Penomoran manual karena tidak pakai <ol> lagi
                echo '<span class="text-slate-400 font-medium text-xs">' . $no++ . '.</span>';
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

                            <div class="border border-slate-200  p-3">
                                <div class="text-slate-400 text-xs mb-2">Lokasi</div>
                                <div id="map" class="w-full h-40  border border-slate-200 z-10"></div>
                            </div>

                            <?php
                                $owner_id = intval($poktan['user_id'] ?? 0);
                                $current_user_id = isset($_SESSION['id']) ? intval($_SESSION['id']) : 0;
                                $current_role = $_SESSION['role'] ?? null;
                                $is_owner = ($current_user_id > 0 && $owner_id > 0 && $current_user_id === $owner_id);
                                $chat_target = $owner_id > 0 ? $owner_id : $poktan['id'];
                            ?>
                            <div class="flex gap-2">
                                <?php if ($current_role === 'user'): ?>
                                <a href="booking.php?poktan_id=<?= $poktan['id'] ?>"
                                    class="bg-[#1a7431] hover:bg-[#1a7431]/90 text-white text-xs px-4 py-2 rounded transition-colors"><i
                                        class="far fa-calendar-check mr-1.5"></i>Sewa Jasa</a>
                                <?php elseif ($current_role === 'poktan' && $is_owner): ?>
                                <!-- Poktan melihat halaman sendiri: tombol tetap terlihat, hover tampilkan overlay larangan -->
                                <div class="self-disabled">
                                    <button type="button"
                                        class="bg-[#1a7431] text-white text-xs px-8 py-4 rounded transition-colors opacity-80"
                                        aria-disabled="true">
                                        <i class="far fa-calendar-check mr-1.5"></i>Sewa Jasa
                                    </button>
                                    <div class="forbidden-overlay" title="Tidak bisa menyewa diri sendiri"><i
                                            class="fas fa-ban"></i></div>
                                </div>
                                <?php else: ?>
                                <a href="auth/login_user_poktan.php"
                                    class="bg-[#1a7431] hover:bg-[#1a7431]/90 text-white text-xs px-8 py-4 rounded transition-colors"><i
                                        class="far fa-calendar-check mr-1.5"></i>Sewa Jasa</a>
                                <?php endif; ?>

                                <?php if (isset($_SESSION['id'])): ?>
                                <?php if ($is_owner): ?>
                                <!-- Poktan tidak bisa chat ke diri sendiri: tombol tetap terlihat, hover tampilkan overlay larangan -->
                                <div class="self-disabled">
                                    <button type="button"
                                        class="border border-[#1a7431] bg-[#1a7431]/5 text-[#1a7431] text-xs px-8 py-4 rounded transition-colors opacity-80"
                                        aria-disabled="true">
                                        <i class="far fa-comments mr-1.5"></i>Chat
                                    </button>
                                    <div class="forbidden-overlay" title="Tidak bisa mengirim pesan ke diri sendiri"><i
                                            class="fas fa-ban"></i></div>
                                </div>
                                <?php else: ?>
                                <a href="chat.php?receiver_id=<?= $chat_target ?>"
                                    class="border border-[#1a7431] bg-[#1a7431]/5 hover:bg-[#1a7431]/10 text-[#1a7431] text-xs px-8 py-4 rounded transition-colors"><i
                                        class="far fa-comments mr-1.5"></i>Chat</a>
                                <?php endif; ?>
                                <?php else: ?>
                                <a href="auth/login_user_poktan.php"
                                    class="border border-[#1a7431] bg-[#1a7431]/5 hover:bg-[#1a7431]/10 text-[#1a7431] text-xs px-8 py-4 rounded transition-colors"><i
                                        class="far fa-comments mr-1.5"></i>Chat</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <?php if(!empty($recommendations)): ?>
        <section class="mt-6">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">Rekomendasi dari wilayah yang sama (Kecamatan
                <?= htmlspecialchars($kecamatan) ?>)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <?php foreach($recommendations as $rec): ?>
                <?php
                    $rFoto = isset($rec['foto_poktan']) ? $rec['foto_poktan'] : 'default.jpg';
                    $rPath1 = __DIR__ . '/assets/images/poktan/' . $rFoto;
                    $rPath2 = __DIR__ . '/assets/images/' . $rFoto;
                    if (file_exists($rPath1)) {
                        $rImg = 'assets/images/poktan/' . $rFoto;
                    } elseif (file_exists($rPath2)) {
                        $rImg = 'assets/images/' . $rFoto;
                    } else {
                        $rImg = 'assets/images/default.jpg';
                    }
                ?>
                <a href="detail.php?id=<?= $rec['id'] ?>"
                    class="block bg-white border border-slate-200 rounded overflow-hidden hover:shadow-md transition-shadow">
                    <div class="h-36 bg-slate-100 overflow-hidden">
                        <img src="<?= htmlspecialchars($rImg) ?>" alt="<?= htmlspecialchars($rec['nama_kelompok']) ?>"
                            class="w-full h-full object-cover">
                    </div>
                    <div class="p-3 text-xs">
                        <div class="font-medium text-slate-900 truncate"><?= htmlspecialchars($rec['nama_kelompok']) ?>
                        </div>
                        <div class="text-slate-400 text-[11px]">Kecamatan <?= htmlspecialchars($rec['kecamatan']) ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <?php include_once 'footer.php'; ?>

    <!-- LEAFLET MAPS ACTION DISPATCHER -->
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

    // Close menu when clicking a link
    document.querySelectorAll('.mobile-menu a').forEach(link => {
        link.addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            const btn = document.querySelector('.hamburger-btn');
            menu.classList.remove('active');
            btn.classList.remove('active');
        });
    });
    </script>
    <script>
    // Swap main image with clicked thumbnail
    document.addEventListener('DOMContentLoaded', function() {
        const main = document.getElementById('mainImage');
        if (!main) return;
        document.querySelectorAll('.detail-thumb-img').forEach(thumb => {
            thumb.addEventListener('click', function() {
                const tmp = main.src;
                main.src = this.src;
                this.src = tmp;
            });
        });
    });
    </script>
    <script>
    // Toggle Daftar Anggota visibility
    function toggleAnggota() {
        const btn = document.getElementById('daftarAnggotaBtn');
        const list = document.getElementById('daftarAnggotaList');
        const icon = btn.querySelector('i.fa');
        const expanded = btn.getAttribute('aria-expanded') === 'true';
        if (expanded) {
            list.classList.add('hidden');
            list.setAttribute('aria-hidden', 'true');
            btn.setAttribute('aria-expanded', 'false');
            if (icon) icon.style.transform = 'rotate(0deg)';
        } else {
            list.classList.remove('hidden');
            list.setAttribute('aria-hidden', 'false');
            btn.setAttribute('aria-expanded', 'true');
            if (icon) icon.style.transform = 'rotate(180deg)';
        }
    }
    </script>
</body>

</html>