<!-- ini untuk navigasi utama -->
<nav class="header" aria-label="Navigasi Utama">
    <div class="header__container">

        <!-- ini untuk top info bar -->
        <div class="header__topbar">
            <div class="header__topbar-left">
                <span>Bantuan</span>
                <span class="header__divider">|</span>
                <span>Panduan Kemitraan Lahan</span>
            </div>
            <div class="header__topbar-right">
                <?php if(isset($_SESSION['role'])): ?>
                <?php 
                    // ini untuk menentukan link tujuan dashboard berdasarkan role
                    $dashboard_url = "index.php";
                    if ($_SESSION['role'] === 'poktan' || $_SESSION['role'] === 'admin') {
                        $dashboard_url = "poktan/dashboard.php";
                    }
                    ?>
                <a href="<?= $dashboard_url ?>" class="header__user-link">
                    <i class="far fa-user-circle"></i> <?= htmlspecialchars($_SESSION['nama']) ?>
                </a>
                <span class="header__divider">|</span>
                <a href="auth/logout.php" class="header__logout-link">Keluar</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ini untuk main menu bar -->
        <div class="header__main">

            <!-- ini untuk logo desktop -->
            <div class="header__logo">
                <a href="index.php">
                    <img src="assets/images/logo.png" alt="Logo">
                </a>
            </div>

            <!-- ini untuk searchbar utama -->
            <div class="header__search-wrapper">
                <form action="index.php" method="GET" id="searchForm" class="header__form">

                    <!-- ini untuk dropdown pencarian wilayah (hanya muncul di desktop) -->
                    <div class="header__dropdown">
                        <button type="button" id="dropdownBtn" class="header__dropdown-btn">
                            <span class="header__dropdown-btn-label">
                                <i class="fas fa-map-marker-alt" id="gpsIcon"></i>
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
                            <i class="fas fa-chevron-down header__dropdown-arrow" id="arrowIcon"></i>
                        </button>

                        <!-- ini untuk isi konten dropdown -->
                        <div id="dropdownMenu" class="header__dropdown-menu">
                            <div class="header__dropdown-item header__dropdown-item--gps"
                                onclick="triggerGeolocation()">
                                <div class="header__dropdown-item-icon">
                                    <i class="fas fa-crosshairs" id="gpsActionIcon"></i>
                                </div>
                                <div class="header__dropdown-item-text">
                                    <span class="header__dropdown-item-title">Lokasi saat ini</span>
                                    <span class="header__dropdown-item-sub">Cari kelompok tani terdekat...</span>
                                </div>
                            </div>

                            <div class="header__dropdown-section-title">
                                Pilih Wilayah
                            </div>

                            <div class="header__dropdown-list">
                                <div class="header__dropdown-item" onclick="selectKecamatan('')">
                                    <i class="fas fa-globe"></i>
                                    <span>Semua Wilayah</span>
                                </div>
                                <?php foreach($kecamatan_pandeglang as $kec): ?>
                                <div class="header__dropdown-item"
                                    onclick="selectKecamatan('<?= htmlspecialchars($kec) ?>')">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>Kec. <?= htmlspecialchars($kec) ?></span>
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

                    <!-- ini untuk input teks pencarian utama -->
                    <div class="header__search-box">
                        <input type="text" id="searchInput" name="search" value="<?= htmlspecialchars($search) ?>"
                            autocomplete="off" placeholder="Cari kelompok tani atau sektor ..."
                            class="header__search-input">
                        <button type="submit" class="header__search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <div id="suggestionBox" class="header__suggestion-box">
                            <ul id="suggestionList" class="header__suggestion-list"></ul>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ini untuk tombol aksi kanan (hanya muncul di desktop) -->
            <div class="header__actions">
                <?php if(isset($_SESSION['role'])): ?>
                <a href="chat.php" class="header__chat-link" aria-label="Buka obrolan">
                    <i class="far fa-comments"></i>
                    <?php if($unread_chats > 0): ?>
                    <span class="header__chat-badge"><?= $unread_chats ?></span>
                    <?php endif; ?>
                </a>
                <?php else: ?>
                <div class="header__auth-links">
                    <a href="auth/login_user_poktan.php" class="header__login">Masuk</a>
                    <a href="auth/register_choose.php" class="header__register">Daftar</a>
                </div>
                <?php endif; ?>
            </div>

            <!-- ini untuk hamburger mobile -->
            <div class="header__hamburger-wrapper">
                <button class="header__hamburger" onclick="toggleMenu()" aria-label="Toggle Menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>

            <!-- ini untuk mobile menu box -->
            <div id="mobileMenu" class="header__mobile-menu">
                <a href="auth/login_user_poktan.php">Masuk</a>
                <a href="auth/register_choose.php">Daftar</a>
            </div>
        </div>
    </div>
</nav>