<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencarian Kelompok Tani</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<!-- ini untuk body utama -->

<body class="bg-[#f5f5f5] text-[#222222] antialiased flex flex-col min-h-screen">

    <!-- ini untuk navigasi utama -->
    <nav class="bg-primary text-white shadow-sm sticky top-0 z-50" aria-label="Navigasi Utama">
        <!-- ini untuk pembatas lebar konten -->
        <div class="max-w-7xl mx-auto px-4">

            <!-- ini untuk top info bar -->
            <div class="hide-mobile flex justify-between items-center py-1.5 text-[11px] opacity-90">
                <div class="flex items-center gap-4">
                    <span>Bantuan</span>
                    <span class="text-white/30">|</span>
                    <span>Panduan Kemitraan Lahan</span>
                </div>
                <div class="flex items-center gap-4">
                    <?php if(isset($_SESSION['role'])): ?>
                    <?php 
                        // ini untuk menentukan link tujuan dashboard berdasarkan role
                        $dashboard_url = "index.php";
                        if ($_SESSION['role'] === 'poktan' || $_SESSION['role'] === 'admin') {
                            $dashboard_url = "poktan/dashboard.php";
                        }
                        ?>
                    <a href="<?= $dashboard_url ?>"
                        class="text-white font-semibold hover:text-slate-200 transition-colors">
                        <i class="far fa-user-circle mr-1"></i>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>
                    </a>
                    <span class="text-white/30">|</span>
                    <a href="auth/logout.php"
                        class="text-white font-medium hover:text-gray-200 transition-colors">Keluar</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ini untuk main menu bar -->
            <div class="py-4 flex items-center justify-between gap-4 md:gap-6 relative">

                <!-- ini untuk logo desktop (tersembunyi di mobile) -->
                <div class="logo-container flex-shrink-0 hidden md:block">
                    <a href="index.php">
                        <img src="assets/images/logod.png" alt="Logo" class="h-10 w-auto object-contain">
                    </a>
                </div>

                <!-- ini untuk searchbar utama -->
                <div class="flex-1 max-w-4xl">
                    <form action="index.php" method="GET" id="searchForm"
                        class="flex items-center gap-2 md:gap-3 w-full">

                        <!-- ini untuk dropdown pencarian wilayah (hanya muncul di desktop/md ke atas) -->
                        <div class="dropdown-container flex-shrink-0 hidden md:block">
                            <button type="button" id="dropdownBtn"
                                class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center justify-between shadow-sm hover:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600 transition-all">
                                <span class="flex items-center gap-2">
                                    <i class="fas fa-map-marker-alt text-emerald-600" id="gpsIcon"></i>
                                    <span id="labelText">
                                        <?php 
                                        if ($kecamatan_filter === 'terdekat' || ($lat !== null && $lng !== null)) {
                                            echo 'Lokasi Terdeteksi';
                                        } elseif (!empty($kecamatan_filter)) {
                                            echo 'Kec. ' . htmlspecialchars($kecamatan_filter);
                                        } else {
                                            echo 'Semua Wilayah';
                                        }
                                        ?>
                                    </span>
                                </span>
                                <i class="fas fa-chevron-down text-slate-400 text-[10px] transition-transform duration-[700ms]"
                                    id="arrowIcon"></i>
                            </button>

                            <!-- ini untuk isi konten dropdown -->
                            <div id="dropdownMenu" class="dropdown-menu-custom mt-3">
                                <div class="dropdown-item-custom border-b border-slate-100 text-green-700 hover:bg-blue-50/50"
                                    onclick="triggerGeolocation()">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center shrink0">
                                        <i class="fas fa-crosshairs text-green-700" id="gpsActionIcon"></i>
                                    </div>
                                    <div class="flex flex-col text-left">
                                        <span class="font-bold text-xs">Lokasi saat ini</span>
                                        <span class="text-[10px] text-slate-400">Cari kelompok tani terdekat...</span>
                                    </div>
                                </div>

                                <div class="px-4 py-2 bg-slate-50 text-[12px] font-bold text-black  ">
                                    Pilih Wilayah
                                </div>

                                <div class="max-h-60 overflow-y-auto divide-y divide-slate-50">
                                    <div class="dropdown-item-custom text-slate-700" onclick="selectKecamatan('')">
                                        <i class="fas fa-globe text-slate-400 w-4 text-center"></i>
                                        <span class="text-xs font-medium">Semua Wilayah</span>
                                    </div>
                                    <?php foreach($kecamatan_pandeglang as $kec): ?>
                                    <div class="dropdown-item-custom text-slate-700"
                                        onclick="selectKecamatan('<?= htmlspecialchars($kec) ?>')">
                                        <i class="fas fa-map-marker-alt text-slate-400 w-4 text-center"></i>
                                        <span class="text-xs font-medium">Kec. <?= htmlspecialchars($kec) ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- ini untuk data input payload state -->
                        <input type="hidden" name="kecamatan" id="hiddenKecamatan"
                            value="<?= htmlspecialchars($kecamatan_filter) ?>">
                        <input type="hidden" name="lat" id="hiddenLat" value="<?= $lat !== null ? $lat : '' ?>">
                        <input type="hidden" name="lng" id="hiddenLng" value="<?= $lng !== null ? $lng : '' ?>">

                        <!-- ini untuk input teks pencarian utama (otomatis melebar besar di mobile) -->
                        <div
                            class="bg-white p-1 rounded-xl shadow-sm flex items-center flex-1 relative border border-transparent focus-within:ring-2 focus-within:ring-emerald-600 transition-all">
                            <input type="text" id="searchInput" name="search" value="<?= htmlspecialchars($search) ?>"
                                autocomplete="off" placeholder="Cari kelompok tani atau sektor ..."
                                class="flex-1 px-3 md:px-4 py-1.5 text-xs text-slate-800 bg-transparent focus:outline-none">
                            <button type="submit"
                                class="bg-primary text-white px-3 md:px-4 py-2 rounded-xl text-xs font-medium hover:opacity-90 transition-opacity">
                                <i class="fas fa-search"></i>
                            </button>
                            <div id="suggestionBox"
                                class="absolute top-full left-0 right-0 mt-2 bg-white border border-slate-200 rounded-xl shadow-xl hidden overflow-hidden z-50 text-slate-800">
                                <ul id="suggestionList" class="max-h-64 overflow-y-auto divide-y divide-slate-100"></ul>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ini untuk tombol aksi kanan (hanya muncul di desktop) -->
                <div class="desktop-nav-actions items-center gap-4 text-xs font-semibold text-white hidden md:flex">
                    <?php if(isset($_SESSION['role'])): ?>
                    <a href="chat.php" class="relative text-lg block py-1" aria-label="Buka obrolan">
                        <i class="far fa-comments"></i>
                        <?php if($unread_chats > 0): ?>
                        <span
                            class="absolute -top-1.5 -right-1.5 bg-rose-600 text-white text-[9px] font-bold px-1.5 rounded-full"><?= $unread_chats ?></span>
                        <?php endif; ?>
                    </a>
                    <?php else: ?>
                    <div class="flex items-center gap-3">
                        <a href="auth/login_user_poktan.php" class="hover:text-slate-200">Masuk</a>
                        <a href="auth/register_choose.php"
                            class="bg-white text-emerald-800 px-3 py-1.5 rounded-md shadow-sm">Daftar</a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- ini untuk hamburger mobile (simetris, center rata tengah, & tebal) -->
                <div class="flex items-center flex-shrink-0 md:hidden">
                    <button class="hamburger-btn flex flex-col gap-[5px] justify-center items-center w-9 h-9"
                        onclick="toggleMenu()" aria-label="Toggle Menu">
                        <span class="block w-6 h-[3px] bg-white rounded-full transition-all duration-300"></span>
                        <span class="block w-6 h-[3px] bg-white rounded-full transition-all duration-300"></span>
                        <span class="block w-6 h-[3px] bg-white rounded-full transition-all duration-300"></span>
                    </button>
                </div>

                <!-- ini untuk mobile menu box -->
                <div id="mobileMenu" class="mobile-menu">
                    <a href="auth/login_user_poktan.php">Masuk</a>
                    <a href="auth/register_choose.php">Daftar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ini untuk javascript engine pengendali elemen -->
    <script>
    // ini untuk mengambil elemen dom penting
    const dropdownBtn = document.getElementById('dropdownBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');
    const arrowIcon = document.getElementById('arrowIcon');
    const hiddenKecamatan = document.getElementById('hiddenKecamatan');
    const searchForm = document.getElementById('searchForm');
    const searchInput = document.getElementById('searchInput');

    // ini untuk membuka dan menutup dropdown wilayah
    if (dropdownBtn) {
        dropdownBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = dropdownMenu.classList.contains('show');
            if (!isOpen) {
                dropdownMenu.classList.add('show');
                arrowIcon.style.transform = 'rotate(180deg)';
            } else {
                closeDropdown();
            }
        });
    }

    // ini untuk menutup dropdown ketika klik di luar area
    document.addEventListener('click', closeDropdown);

    // ini untuk mereset tampilan box dropdown
    function closeDropdown() {
        if (dropdownMenu) dropdownMenu.classList.remove('show');
        if (arrowIcon) arrowIcon.style.transform = 'rotate(0deg)';
    }

    // ini untuk memilih kecamatan dan auto-submit form
    function selectKecamatan(value) {
        hiddenKecamatan.value = value;
        if (value === '') {
            document.getElementById('hiddenLat').value = '';
            document.getElementById('hiddenLng').value = '';
            document.getElementById('labelText').innerText = 'Semua Wilayah';
        } else {
            document.getElementById('labelText').innerText = 'Kec. ' + value;
        }
        searchForm.submit();
    }

    // ini untuk melacak gps geolokasi pengguna
    function triggerGeolocation() {
        const gpsActionIcon = document.getElementById('gpsActionIcon');
        const gpsIcon = document.getElementById('gpsIcon');

        if (gpsActionIcon) gpsActionIcon.classList.add('gps-loading-spin');
        if (gpsIcon) gpsIcon.classList.add('gps-loading-spin');

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(p) {
                document.getElementById('hiddenLat').value = p.coords.latitude;
                document.getElementById('hiddenLng').value = p.coords.longitude;
                hiddenKecamatan.value = 'terdekat';
                searchForm.submit();
            }, function() {
                alert("Akses lokasi ditolak.");
                if (gpsActionIcon) gpsActionIcon.classList.remove('gps-loading-spin');
                if (gpsIcon) gpsIcon.classList.remove('gps-loading-spin');
            });
        }
    }

    // ini untuk auto-submit form jika input teks kosong
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            if (this.value.trim() === '') {
                searchForm.submit();
            }
        });
    }

    // ini untuk toggle menu pada tampilan mobile
    function toggleMenu() {
        document.getElementById('mobileMenu').classList.toggle('active');
        document.querySelector('.hamburger-btn').classList.toggle('active');
    }
    </script>