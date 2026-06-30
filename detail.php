<?php
// ini logika inisialisasi session dan koneksi database
session_start();
require_once 'config/database.php';

if (!function_exists('query')) {
    // ini logika helper query agar tidak perlu mysqli_fetch_assoc berulang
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

// ini logika ambil data poktan berdasarkan id dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data = query("SELECT * FROM kelompok_tani WHERE id = $id");

if (empty($data)) {
    header("Location: index.php");
    exit;
}
$poktan = $data[0];

// ini logika ambil rekomendasi poktan lain dari kecamatan yang sama
$kecamatan = isset($poktan['kecamatan']) ? $poktan['kecamatan'] : '';
$recommendations = [];
if (!empty($kecamatan)) {
    $recommendations = query("SELECT kt.*, COALESCE(b.total_booking, 0) AS total_booking 
                              FROM kelompok_tani kt 
                              LEFT JOIN (SELECT poktan_id, COUNT(*) as total_booking FROM bookings GROUP BY poktan_id) b 
                              ON kt.id = b.poktan_id 
                              WHERE kt.kecamatan = '" . addslashes($kecamatan) . "' AND kt.id != $id LIMIT 6");
}

// ini logika hitung total riwayat booking poktan ini
$count_booking = query("SELECT COUNT(*) as total FROM bookings WHERE poktan_id = $id");
$total_booking = !empty($count_booking) ? $count_booking[0]['total'] : 0;

// ini logika fallback koordinat peta jika data lokasi kosong
$lat = !empty($poktan['latitude']) ? $poktan['latitude'] : '-6.3111';
$lng = !empty($poktan['longitude']) ? $poktan['longitude'] : '106.1051';

// ini logika hitung jumlah pesan belum dibaca untuk badge chat
$unread_chats = 0;
if (isset($_SESSION['id'])) {
    $uid = intval($_SESSION['id']);
    $notif_res = query("SELECT COUNT(*) as total FROM messages WHERE receiver_id = $uid");
    if (!empty($notif_res)) {
        $unread_chats = intval($notif_res[0]['total']);
    }
}

// ini logika daftar kecamatan untuk dropdown wilayah pada searchbar (disamakan dengan index.php)
$kecamatan_pandeglang = [
    'Pandeglang','Cadasari','Karangtanjung','Majasari','Cimanuk',
    'Cipeucang','Banjar','Mandalawangi','Cikedal','Menes',
    'Pulosari','Saketi','Picung','Bojong','Cisata',
    'Pagelaran','Patia','Sukaresmi','Labuan','Carita',
    'Jiput','Cibaliung','Cimanggu','Cibitung','Sumur',
    'Panimbang','Sindangresmi','Munjul','Angsana','Sobang','Cigeulis'
];

// ini logika state pencarian header (di halaman detail tidak ada filter aktif)
$kecamatan_filter = '';
$lat_search = null;
$lng_search = null;
$search = '';

// ini logika tentukan link dashboard berdasarkan role (disamakan dengan header.php)
$dashboard_url = "index.php";
if (isset($_SESSION['role']) && ($_SESSION['role'] === 'poktan' || $_SESSION['role'] === 'admin')) {
    $dashboard_url = "poktan/dashboard.php";
}

// ini logika siapkan daftar gambar (utama + galeri) sebagai satu array slide yang konsisten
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

// ini logika gabungkan gambar utama + galeri jadi satu array slide tunggal
$allSlides = array_merge([$mainImg], $galleryThumbs);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kelompok - <?= htmlspecialchars($poktan['nama_kelompok']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap');" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/detail.css">
</head>

<body>

    <!-- ini logika navigasi utama -->
    <header class="header" aria-label="Navigasi Utama">
        <div class="header__container">
            <!-- ini logika top info bar -->
            <div class="header__topbar">
                <div class="header__topbar-left">
                    <span>Bantuan</span>
                    <span class="header__divider" aria-hidden="true">|</span>
                    <span>Panduan Kemitraan Lahan</span>
                </div>
                <div class="header__topbar-right">
                    <?php if (isset($_SESSION['role'])): ?>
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
                                    <span id="labelText">Semua Wilayah</span>
                                </span>
                                <i class="fas fa-chevron-down header__dropdown-arrow" id="arrowIcon"
                                    aria-hidden="true"></i>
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
                        <input type="hidden" name="kecamatan" id="hiddenKecamatan" value="">
                        <input type="hidden" name="lat" id="hiddenLat" value="">
                        <input type="hidden" name="lng" id="hiddenLng" value="">

                        <!-- ini logika input teks pencarian utama -->
                        <div class="header__search-box">
                            <label for="searchInput" class="sr-only">Cari kelompok tani atau sektor</label>
                            <input type="text" id="searchInput" name="search" autocomplete="off"
                                placeholder="Cari kelompok tani atau sektor ..." class="header__search-input">
                            <button type="submit" class="header__search-btn" aria-label="Cari">
                                <i class="fas fa-search" aria-hidden="true"></i>
                            </button>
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
                    <button class="header__hamburger" onclick="toggleMenu()" aria-label="Buka Menu"
                        aria-expanded="false" aria-controls="mobileMenu">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>

                <!-- ini logika isi menu mobile, otomatis ubah isi sesuai status login & role -->
                <nav id="mobileMenu" class="header__mobile-menu" aria-label="Menu Mobile">
                    <ul class="header__mobile-list">
                        <?php if (isset($_SESSION['role'])): ?>
                        <li>
                            <a href="<?= $dashboard_url ?>">
                                <i class="far fa-user-circle" aria-hidden="true"></i>
                                <?= htmlspecialchars($_SESSION['nama']) ?>
                            </a>
                        </li>
                        <?php if ($_SESSION['role'] === 'poktan' || $_SESSION['role'] === 'admin'): ?>
                        <li>
                            <a href="poktan/dashboard.php">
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

    <!-- ini logika breadcrumb navigasi -->
    <nav class="detail-breadcrumb-wrap" aria-label="Breadcrumb">
        <div class="site-container detail-breadcrumb">
            <a href="index.php">Beranda</a>
            <span class="detail-breadcrumb-sep" aria-hidden="true">/</span>
            <span class="detail-breadcrumb-current-light">Kec. <?= htmlspecialchars($poktan['kecamatan']) ?></span>
            <span class="detail-breadcrumb-sep" aria-hidden="true">/</span>
            <span class="detail-breadcrumb-current"
                aria-current="page"><?= htmlspecialchars($poktan['nama_kelompok']) ?></span>
        </div>
    </nav>

    <!-- ini logika konten utama halaman detail -->
    <main class="site-container detail-main">
        <div class="detail-grid">

            <!-- ini logika kolom kiri -->
            <div class="detail-col-left">
                <!-- ini logika kartu galeri foto dengan animasi slide -->
                <figure class="detail-card detail-photo-box">
                    <div class="detail-image-wrap" id="imageWrap">
                        <button onclick="navSlide(-1)" class="detail-image-nav detail-image-nav--prev"
                            aria-label="Foto sebelumnya">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>

                        <div class="detail-image-track" id="imageTrack">
                            <?php foreach ($allSlides as $i => $slide): ?>
                            <div class="detail-image-slide">
                                <img src="<?= htmlspecialchars($slide) ?>"
                                    alt="Foto <?= $i === 0 ? 'utama' : 'galeri' ?> <?= htmlspecialchars($poktan['nama_kelompok']) ?>"
                                    loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <button onclick="navSlide(1)" class="detail-image-nav detail-image-nav--next"
                            aria-label="Foto berikutnya">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>

                    <figcaption class="detail-thumb-wrapper" id="thumbWrapper">
                        <?php foreach ($allSlides as $i => $slide): ?>
                        <button type="button" class="thumb-item<?= $i === 0 ? ' is-active' : '' ?>"
                            data-index="<?= $i ?>" aria-label="Pilih foto <?= $i + 1 ?>">
                            <img class="detail-thumb-img" src="<?= htmlspecialchars($slide) ?>" alt="">
                        </button>
                        <?php endforeach; ?>
                    </figcaption>
                </figure>

                <!-- ini logika kartu deskripsi detail informasi -->
                <section class="detail-card" aria-labelledby="infoTitle">
                    <h2 class="detail-section-title" id="infoTitle">Detail Informasi</h2>
                    <dl class="detail-info-grid">
                        <div>
                            <dt class="detail-info-label">Nama Kelompok</dt>
                            <dd class="detail-info-value"><?= htmlspecialchars($poktan['nama_kelompok']) ?></dd>
                        </div>
                        <div>
                            <dt class="detail-info-label">Nama Ketua</dt>
                            <dd class="detail-info-value"><?= htmlspecialchars($poktan['nama_ketua']) ?></dd>
                        </div>
                        <div>
                            <dt class="detail-info-label">Wilayah Kecamatan</dt>
                            <dd class="detail-info-value">Kec. <?= htmlspecialchars($poktan['kecamatan']) ?></dd>
                        </div>
                        <div>
                            <dt class="detail-info-label">Kapasitas Anggota</dt>
                            <dd class="detail-info-value detail-info-value--accent">
                                <?= intval($poktan['jumlah_anggota'] ?? 0) ?> Anggota
                            </dd>
                        </div>
                        <div>
                            <dt class="detail-info-label">Total Riwayat Sewa Jasa</dt>
                            <dd class="detail-info-value--accent-bold"><?= $total_booking ?> Kali</dd>
                        </div>
                    </dl>
                </section>

                <!-- ini logika kartu lipat daftar anggota -->
                <section class="detail-card">
                    <h2 class="sr-only">Daftar Anggota</h2>
                    <button id="daftarAnggotaBtn" aria-expanded="false" aria-controls="daftarAnggotaList"
                        onclick="toggleAnggota()" class="detail-anggota-btn">
                        <span class="detail-anggota-title">Daftar Anggota</span>
                        <i class="fa fa-chevron-down ui-transition detail-anggota-arrow" aria-hidden="true"
                            style="transform:rotate(0deg);"></i>
                    </button>
                    <div id="daftarAnggotaList" class="detail-anggota-list is-hidden">
                        <?php
                        if (!empty($poktan['daftar_nama_petani'])) {
                            // ini logika pecah string nama petani jadi list per anggota
                            $list_nama = explode(',', $poktan['daftar_nama_petani']);
                            echo '<ol class="detail-anggota-grid">';
                            foreach ($list_nama as $idx => $nama_petani) {
                                echo '<li class="detail-anggota-item">';
                                echo '<span class="detail-anggota-no">' . ($idx + 1) . '.</span>';
                                echo '<span class="detail-anggota-name">' . htmlspecialchars(trim($nama_petani)) . '</span>';
                                echo '</li>';
                            }
                            echo '</ol>';
                        } else {
                            echo '<p class="detail-anggota-empty">Belum ada daftar nama petani terintegrasi.</p>';
                        }
                        ?>
                    </div>
                </section>

                <!-- ini logika kartu lokasi peta -->
                <section class="detail-card" aria-labelledby="mapTitle">
                    <h2 class="detail-anggota-title" id="mapTitle" style="margin-bottom:0.75rem;">Lokasi</h2>
                    <div id="map" class="detail-map" role="img"
                        aria-label="Peta lokasi <?= htmlspecialchars($poktan['nama_kelompok']) ?>"></div>
                </section>
            </div>

            <!-- ini logika kolom kanan / sidebar aksi -->
            <aside class="detail-sidebar">
                <section class="detail-card">
                    <?php if (!empty($poktan['harga_sewa'])): ?>
                    <p class="detail-price-row">
                        <span class="detail-price-amount">Rp
                            <?= number_format(intval($poktan['harga_sewa']), 0, ',', '.') ?></span>
                        <span class="detail-price-suffix">/ hari</span>
                    </p>
                    <?php endif; ?>

                    <h1 class="detail-title"><?= htmlspecialchars($poktan['nama_kelompok']) ?></h1>

                    <p class="detail-location-row">
                        <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i>Kec.
                            <?= htmlspecialchars($poktan['kecamatan']) ?>, Pandeglang</span>
                    </p>

                    <?php
                        // ini logika tentukan kepemilikan poktan untuk batasi aksi order & chat
                        $owner_id = intval($poktan['user_id'] ?? 0);
                        $current_user_id = isset($_SESSION['id']) ? intval($_SESSION['id']) : 0;
                        $current_role = $_SESSION['role'] ?? null;
                        $is_owner = ($current_user_id > 0 && $owner_id > 0 && $current_user_id === $owner_id);
                        $chat_target = $owner_id > 0 ? $owner_id : $poktan['id'];
                    ?>

                    <?php if ($current_role === 'user'): ?>
                    <a href="booking.php?poktan_id=<?= $poktan['id'] ?>" class="btn-order">
                        <i class="far fa-calendar-check" aria-hidden="true"></i> Order Sekarang
                    </a>
                    <?php elseif ($current_role === 'poktan' && $is_owner): ?>
                    <div class="self-disabled">
                        <button type="button" class="btn-order btn-order--disabled" disabled>
                            <i class="far fa-calendar-check" aria-hidden="true"></i> Order Sekarang
                        </button>
                        <div class="forbidden-overlay" title="Tidak bisa menyewa diri sendiri">
                            <i class="fas fa-ban mr-1" aria-hidden="true"></i>
                        </div>
                        <?php else: ?>
                        <a href="auth/login_user_poktan.php" class="btn-order btn-order--primary">
                            <i class="far fa-calendar-check" aria-hidden="true"></i> Order Sekarang
                        </a>
                        <?php endif; ?>
                </section>

                <section class="detail-card">
                    <div class="detail-chat-header">
                        <div>
                            <span class="detail-chat-role">Ketua</span>
                            <h2 class="detail-chat-name"><?= htmlspecialchars($poktan['nama_ketua']) ?></h2>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['id'])): ?>
                    <?php if ($is_owner): ?>
                    <div class="self-disabled">
                        <button type="button" class="btn-chat btn-chat--disabled" disabled>
                            <i class="far fa-comments" aria-hidden="true"></i> Chat
                        </button>
                        <div class="forbidden-overlay"><i class="fas fa-ban mr-1" aria-hidden="true"></i>
                        </div>
                    </div>
                    <?php else: ?>
                    <a href="chat.php?receiver_id=<?= $chat_target ?>" class="btn-chat">
                        <i class="far fa-comments" aria-hidden="true"></i> Chat
                    </a>
                    <?php endif; ?>
                    <?php else: ?>
                    <a href="auth/login_user_poktan.php" class="btn-chat btn-chat--accent">
                        <i class="far fa-comments" aria-hidden="true"></i> Chat
                    </a>
                    <?php endif; ?>
                </section>
            </aside>
        </div>

        <!-- ini logika section rekomendasi poktan sekecamatan -->
        <?php if (!empty($recommendations)): ?>
        <section class="detail-reco-section" aria-labelledby="recoTitle">
            <h2 class="detail-reco-title" id="recoTitle">Rekomendasi dari wilayah yang sama (Kecamatan
                <?= htmlspecialchars($kecamatan) ?>)</h2>

            <div class="detail-reco-grid">
                <?php
                foreach ($recommendations as $rec_item):
                    $rFoto = !empty($rec_item['foto_poktan']) ? $rec_item['foto_poktan'] : 'default.jpg';
                    $imgSrc = file_exists(__DIR__ . '/assets/images/poktan/' . $rFoto) ? 'assets/images/poktan/' . $rFoto : 'assets/images/default.jpg';
                ?>
                <article class="reco-card" onclick="window.location.href='detail.php?id=<?= $rec_item['id'] ?>'">

                    <div class="reco-card-img-wrap">
                        <img src="<?= htmlspecialchars($imgSrc) ?>"
                            alt="Foto <?= htmlspecialchars($rec_item['nama_kelompok']) ?>" loading="lazy">
                        <?php if (isset($rec_item['jarak'])): ?>
                        <span class="reco-card-distance">
                            <i class="fas fa-location-arrow mr-1"
                                aria-hidden="true"></i><?= number_format($rec_item['jarak'], 1) ?> km
                        </span>
                        <?php endif; ?>
                    </div>

                    <div class="reco-card-body">
                        <div>
                            <h3 class="reco-card-name"><?= htmlspecialchars($rec_item['nama_kelompok']) ?></h3>
                            <p class="reco-card-kec">Kec. <?= htmlspecialchars($rec_item['kecamatan']) ?></p>

                            <div class="reco-card-stats">
                                <span>
                                    <i class="fas fa-users" aria-hidden="true"></i>
                                    <?= intval($rec_item['jumlah_anggota'] ?? 0) ?> Anggota
                                </span>
                                <span>
                                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                    <?= intval($rec_item['total_booking']) ?>x Booking
                                </span>
                            </div>
                        </div>

                        <div class="reco-card-footer">
                            <div>
                                <span class="reco-card-price-label">Tarif Sewa</span>
                                <span class="reco-card-price">
                                    Rp <?= number_format($rec_item['harga_sewa'] ?? 150000, 0, ',', '.') ?>
                                    <span class="reco-card-price-suffix">/ Hari</span>
                                </span>
                            </div>
                            <div>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                                <a href="chat.php?receiver_id=<?= $rec_item['id'] ?>" onclick="event.stopPropagation();"
                                    class="reco-card-chat-btn" aria-label="Chat">
                                    <i class="far fa-comments" aria-hidden="true"></i>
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
    // ini logika inisialisasi peta leaflet dengan marker lokasi poktan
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

    // ini logika toggle menu hamburger mobile
    function toggleMenu() {
        const menu = document.getElementById('mobileMenu');
        const btn = document.querySelector('.header__hamburger');
        const isActive = menu.classList.toggle('active');
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-expanded', isActive ? 'true' : 'false');
    }

    // ini logika toggle buka/tutup daftar anggota
    function toggleAnggota() {
        const btn = document.getElementById('daftarAnggotaBtn');
        const list = document.getElementById('daftarAnggotaList');
        const icon = btn.querySelector('i.fa');
        const expanded = btn.getAttribute('aria-expanded') === 'true';
        if (expanded) {
            list.classList.add('is-hidden');
            btn.setAttribute('aria-expanded', 'false');
            if (icon) icon.style.transform = 'rotate(0deg)';
        } else {
            list.classList.remove('is-hidden');
            btn.setAttribute('aria-expanded', 'true');
            if (icon) icon.style.transform = 'rotate(180deg)';
        }
    }

    // ini logika slider galeri foto dengan animasi geser (slide), bukan fade
    let currentImgIndex = 0;
    const imageTrack = document.getElementById('imageTrack');
    const thumbButtons = document.querySelectorAll('.thumb-item');
    const totalSlides = thumbButtons.length;

    function goToSlide(index) {
        if (index < 0 || index >= totalSlides) return;
        currentImgIndex = index;
        imageTrack.style.transform = 'translateX(-' + (index * 100) + '%)';

        thumbButtons.forEach((item, idx) => {
            item.classList.toggle('is-active', idx === currentImgIndex);
            if (idx === currentImgIndex) {
                item.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest',
                    inline: 'center'
                });
            }
        });
    }

    thumbButtons.forEach((thumb, idx) => {
        thumb.addEventListener('click', () => goToSlide(idx));
    });

    window.navSlide = function(direction) {
        let nextIndex = currentImgIndex + direction;
        if (nextIndex >= totalSlides) nextIndex = 0;
        else if (nextIndex < 0) nextIndex = totalSlides - 1;
        goToSlide(nextIndex);
    };

    // ini logika dropdown wilayah pada searchbar header
    document.getElementById('dropdownBtn')?.addEventListener('click', function(e) {
        e.stopPropagation();
        const menu = document.getElementById('dropdownMenu');
        const arrow = document.getElementById('arrowIcon');
        const showing = menu.classList.toggle('show');
        arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
        this.setAttribute('aria-expanded', showing ? 'true' : 'false');
    });

    document.addEventListener('click', function(e) {
        const dropdown = document.querySelector('.header__dropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            const menu = document.getElementById('dropdownMenu');
            const arrow = document.getElementById('arrowIcon');
            menu?.classList.remove('show');
            if (arrow) arrow.style.transform = 'rotate(0deg)';
        }
    });

    // ini logika set pilihan kecamatan lalu submit form pencarian
    function selectKecamatan(kec) {
        document.getElementById('hiddenKecamatan').value = kec;
        document.getElementById('labelText').textContent = kec ? 'Kec. ' + kec : 'Semua Wilayah';
        document.getElementById('searchForm').submit();
    }

    // ini logika ambil lokasi GPS user lalu submit form pencarian
    function triggerGeolocation() {
        if (!navigator.geolocation) return;
        const gpsIcon = document.getElementById('gpsActionIcon');
        if (gpsIcon) gpsIcon.classList.add('gps-loading-spin');
        navigator.geolocation.getCurrentPosition(function(pos) {
            document.getElementById('hiddenLat').value = pos.coords.latitude;
            document.getElementById('hiddenLng').value = pos.coords.longitude;
            document.getElementById('searchForm').submit();
        }, function() {
            if (gpsIcon) gpsIcon.classList.remove('gps-loading-spin');
        });
    }
    </script>
</body>

</html>