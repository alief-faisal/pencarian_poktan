<!-- ini logika navigasi utama -->
<header class="header" aria-label="Navigasi Utama">
    <div class="header__container">

        <!-- ini logika top info bar -->
        <div class="header__topbar">
            <div class="header__topbar-left">
                <span>Bantuan</span>
                <span class="header__divider" aria-hidden="true">|</span>
                <span>Panduan Kemitraan</span>
            </div>
            <div class="header__topbar-right">
                <?php if (isset($_SESSION['role'])): ?>
                <?php
                    // ini logika tentukan link dashboard berdasarkan role
                    $dashboard_url = "index.php";
                    if ($_SESSION['role'] === 'poktan') {
                        $dashboard_url = "poktan/dashboard.php";
                    } elseif ($_SESSION['role'] === 'admin') {
                        $dashboard_url = "admin/dashboard.php";
                    }
                ?>
                <a href="<?= $dashboard_url ?>" class="header__user-link">
                    <i class="far fa-user-circle" aria-hidden="true"></i> <?= htmlspecialchars($_SESSION['nama']) ?>
                </a>
                <span class="header__divider" aria-hidden="true">|</span>
                <a href="auth/logout.php" class="header__logout-link">Keluar</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ini logika main menu bar -->
        <div class="header__main">

            <!-- ini logika logo desktop -->
            <div class="header__logo">
                <a href="index.php">
                    <img src="assets/images/logo.png" alt="Logo Poktan Pandeglang">
                </a>
            </div>

            <!-- ini logika searchbar utama -->
            <div class="header__search-wrapper">
                <form action="index.php" method="GET" id="searchForm" class="header__form" role="search">

                    <!-- ini logika dropdown pencarian wilayah (hanya muncul di desktop) -->
                    <div class="header__dropdown">
                        <button type="button" id="dropdownBtn" class="header__dropdown-btn" aria-haspopup="listbox"
                            aria-expanded="false">
                            <span class="header__dropdown-btn-label">
                                <i class="fas fa-map-marker-alt" id="gpsIcon" aria-hidden="true"></i>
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
                            <i class="fas fa-chevron-down header__dropdown-arrow" id="arrowIcon" aria-hidden="true"></i>
                        </button>

                        <!-- ini logika isi konten dropdown -->
                        <div id="dropdownMenu" class="header__dropdown-menu" role="listbox">
                            <div class="header__dropdown-item header__dropdown-item--gps"
                                onclick="triggerGeolocation()">
                                <div class="header__dropdown-item-icon">
                                    <i class="fas fa-crosshairs" id="gpsActionIcon" aria-hidden="true"></i>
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
                                    <i class="fas fa-globe" aria-hidden="true"></i>
                                    <span>Semua Wilayah</span>
                                </div>
                                <?php foreach ($kecamatan_pandeglang as $kec): ?>
                                <div class="header__dropdown-item"
                                    onclick="selectKecamatan('<?= htmlspecialchars($kec) ?>')">
                                    <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                    <span>Kec. <?= htmlspecialchars($kec) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- ini logika input payload state pencarian -->
                    <input type="hidden" name="kecamatan" id="hiddenKecamatan"
                        value="<?= htmlspecialchars($kecamatan_filter) ?>">
                    <input type="hidden" name="lat" id="hiddenLat" value="<?= $lat !== null ? $lat : '' ?>">
                    <input type="hidden" name="lng" id="hiddenLng" value="<?= $lng !== null ? $lng : '' ?>">

                    <!-- ini logika input teks pencarian utama -->
                    <div class="header__search-box">
                        <label for="searchInput" class="sr-only">Cari kelompok tani atau sektor</label>
                        <input type="text" id="searchInput" name="search" value="<?= htmlspecialchars($search) ?>"
                            autocomplete="off" placeholder="Cari kelompok tani atau sektor ..."
                            class="header__search-input">
                        <button type="submit" class="header__search-btn" aria-label="Cari">
                            <i class="fas fa-search" aria-hidden="true"></i>
                        </button>
                        <div id="suggestionBox" class="header__suggestion-box">
                            <ul id="suggestionList" class="header__suggestion-list"></ul>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ini logika tombol aksi kanan (hanya muncul di desktop) -->
            <div class="header__actions">
                <?php if (isset($_SESSION['role'])): ?>
                <a href="chat.php" class="header__chat-link" aria-label="Buka obrolan">
                    <i class="far fa-comments" aria-hidden="true"></i>
                    <?php if ($unread_chats > 0): ?>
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

            <!-- ini logika tombol hamburger mobile -->
            <div class="header__hamburger-wrapper">
                <button class="header__hamburger" onclick="toggleMenu()" aria-label="Buka Menu" aria-expanded="false"
                    aria-controls="mobileMenu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>

            <!-- ini logika isi menu mobile, otomatis ubah isi sesuai status login & role -->
            <nav id="mobileMenu" class="header__mobile-menu" aria-label="Menu Mobile">
                <ul class="header__mobile-list">
                    <?php if (isset($_SESSION['role'])): ?>
                    <?php
                        // ini logika tentukan link dashboard mobile berdasarkan role
                        $dashboard_url_mobile = "index.php";
                        if ($_SESSION['role'] === 'poktan') {
                            $dashboard_url_mobile = "poktan/dashboard.php";
                        } elseif ($_SESSION['role'] === 'admin') {
                            $dashboard_url_mobile = "admin/dashboard.php";
                        }
                    ?>
                    <li>
                        <a href="<?= $dashboard_url_mobile ?>">
                            <i class="far fa-user-circle" aria-hidden="true"></i>
                            <?= htmlspecialchars($_SESSION['nama']) ?>
                        </a>
                    </li>
                    <?php if ($_SESSION['role'] === 'poktan' || $_SESSION['role'] === 'admin'): ?>
                    <li>
                        <a href="<?= $dashboard_url_mobile ?>">
                            <i class="fas fa-table-columns" aria-hidden="true"></i> Panel
                            <?= $_SESSION['role'] === 'admin' ? 'Admin' : 'Poktan' ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li>
                        <a href="chat.php">
                            <i class="far fa-comments" aria-hidden="true"></i> Chat
                            <?php if ($unread_chats > 0): ?>
                            <span class="header__chat-badge header__chat-badge--inline"><?= $unread_chats ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="auth/logout.php" class="header__mobile-logout">
                            <i class="fas fa-right-from-bracket" aria-hidden="true"></i> Keluar
                        </a>
                    </li>
                    <?php else: ?>
                    <li><a href="auth/login_user_poktan.php">Masuk</a></li>
                    <li><a href="auth/register_choose.php">Daftar</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</header>