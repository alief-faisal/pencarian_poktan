<?php
session_start();
require_once 'config/database.php';

$search            = isset($_GET['search'])    ? trim($_GET['search'])    : '';
$kecamatan_filter  = isset($_GET['kecamatan']) ? trim($_GET['kecamatan']) : '';
$lat = (isset($_GET['lat']) && $_GET['lat'] !== '') ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && $_GET['lng'] !== '') ? (float)$_GET['lng'] : null;

$kecamatan_pandeglang = [
    'Angsana','Banjar','Bojong','Cadasari','Carita','Cibaliung','Cibitung','Cigeulis',
    'Cikedal','Cikeusik','Cimanggu','Cimanuk','Cipeucang','Cisata','Jiput','Kaduhejo',
    'Karang Tanjung','Koroncong','Labuan','Majasari','Mandalawangi','Mekarjaya','Menes',
    'Munjul','Pagelaran','Pandeglang','Panimbang','Patia','Picung','Pulosari','Saketi',
    'Sindangresmi','Sobang','Sukaresmi','Sumur'
];

/* ── Query ── */
$params = [];
$types  = '';

if ($lat !== null && $lng !== null) {
    $sql = "SELECT kt.*, COUNT(b.id) AS total_booking,
                (6371 * acos(
                    cos(radians(?)) * cos(radians(kt.latitude)) *
                    cos(radians(kt.longitude) - radians(?)) +
                    sin(radians(?)) * sin(radians(kt.latitude))
                )) AS jarak
            FROM kelompok_tani kt
            LEFT JOIN bookings b ON kt.id = b.poktan_id
            WHERE 1=1";
    array_push($params, $lat, $lng, $lat);
    $types .= 'ddd';
} else {
    $sql = "SELECT kt.*, COUNT(b.id) AS total_booking
            FROM kelompok_tani kt
            LEFT JOIN bookings b ON kt.id = b.poktan_id
            WHERE 1=1";
}

if ($search !== '') {
    $sql .= " AND (kt.nama_kelompok LIKE ? OR kt.nama_ketua LIKE ?)";
    $sp = '%' . $search . '%';
    array_push($params, $sp, $sp);
    $types .= 'ss';
}

if ($kecamatan_filter !== '' && $kecamatan_filter !== 'terdekat') {
    $sql .= ' AND kt.kecamatan = ?';
    array_push($params, $kecamatan_filter);
    $types .= 's';
}

$sql .= ' GROUP BY kt.id';
if ($lat !== null && $lng !== null) {
    $sql .= ' ORDER BY jarak ASC';
}

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$poktan_list = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['jumlah_anggota'] = isset($row['jumlah_anggota']) ? intval($row['jumlah_anggota']) : 25;
    $row['total_booking']  = intval($row['total_booking']);
    $poktan_list[] = $row;
}

$total_items    = count($poktan_list);
$skeleton_count = $total_items > 0 ? $total_items : 6;

/* ── Autocomplete data ── */
$api_res = mysqli_query($conn, "SELECT id, nama_kelompok, kecamatan, nama_ketua, harga_sewa FROM kelompok_tani");
$mapped_poktan = [];
while ($p = mysqli_fetch_assoc($api_res)) {
    $p['harga_sewa'] = !empty($p['harga_sewa']) ? $p['harga_sewa'] : 150000;
    $mapped_poktan[] = $p;
}
$json_poktan_list = json_encode($mapped_poktan);

/* ── Notif chat ── */
$unread_chats = 0;
if (isset($_SESSION['id'])) {
    $uid = intval($_SESSION['id']);
    $notif_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM messages WHERE receiver_id = ?");
    mysqli_stmt_bind_param($notif_stmt, 'i', $uid);
    mysqli_stmt_execute($notif_stmt);
    $notif_res = mysqli_fetch_assoc(mysqli_stmt_get_result($notif_stmt));
    if ($notif_res) $unread_chats = intval($notif_res['total']);
}

/* ── Top booked ── */
$sorted_by_booking = $poktan_list;
usort($sorted_by_booking, fn($a, $b) => $b['total_booking'] <=> $a['total_booking']);
$top_booked     = array_slice($sorted_by_booking, 0, 2);
$first_chunk    = array_slice($poktan_list, 0, 12);
$remaining_chunk = array_slice($poktan_list, 12);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poktan – Kelompok Tani Pandeglang</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- CSS umum halaman -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- CSS khusus header (dipisah) -->
    <link rel="stylesheet" href="assets/css/header.css">
</head>

<body>

    <?php include_once 'components/header.php'; ?>

    <!-- ════════════════════════════════════════════
     HEADER BANNER
════════════════════════════════════════════ -->
    <header class="site-banner" role="banner" aria-label="Banner Utama">
        <div class="container">
            <div class="banner-grid">
                <a href="index.php" class="banner-primary" aria-label="Banner utama – beranda">
                    <img src="assets/images/banner1.png" alt="Layanan sewa alat tani Pandeglang">
                </a>
                <div class="banner-secondary" role="complementary" aria-label="Banner tambahan">
                    <a href="#" class="banner-secondary-item">
                        <img src="assets/images/banner2.png" alt="Promo layanan kelompok tani">
                    </a>
                    <a href="#" class="banner-secondary-item">
                        <img src="assets/images/banner3.png" alt="Informasi pertanian terkini">
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- ════════════════════════════════════════════
     KONTEN UTAMA
════════════════════════════════════════════ -->
    <main id="main-content" class="site-main">
        <div class="container">

            <!-- Kategori Layanan -->
            <section class="category-section" aria-labelledby="kategori-heading">
                <h2 id="kategori-heading" class="visually-hidden">Kategori Layanan</h2>
                <nav aria-label="Kategori layanan tani">
                    <ul class="category-list" role="list">
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon1.png" alt="">
                                </span>
                                <span class="category-label">Sewa Traktor</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon2.png" alt="">
                                </span>
                                <span class="category-label">Penggilingan</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon3.png" alt="">
                                </span>
                                <span class="category-label">Bibit Unggul</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon4.png" alt="">
                                </span>
                                <span class="category-label">Pupuk &amp; Obat</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon5.png" alt="">
                                </span>
                                <span class="category-label">Petani Mandiri</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon6.png" alt="">
                                </span>
                                <span class="category-label">Poktan Sekitar</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon7.png" alt="">
                                </span>
                                <span class="category-label">Penyuluhan</span>
                            </a>
                        </li>
                        <li>
                            <a href="index.php" class="category-item">
                                <span class="category-icon" aria-hidden="true">
                                    <img src="assets/images/icons/ikon8.png" alt="">
                                </span>
                                <span class="category-label">Lahan Jemur</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </section>

            <!-- ── Skeleton Loader ── -->
            <section id="skeletonContainer" class="poktan-section" aria-label="Memuat data kelompok tani"
                aria-busy="true">
                <div class="card-grid">
                    <?php for ($i = 0; $i < $skeleton_count; $i++): ?>
                    <div class="card card--skeleton" aria-hidden="true">
                        <div class="card__thumb skeleton-block"></div>
                        <div class="card__body">
                            <div class="skeleton-line skeleton-line--title"></div>
                            <div class="skeleton-line skeleton-line--sub"></div>
                            <div class="skeleton-line skeleton-line--sub skeleton-line--short"></div>
                            <div class="skeleton-line skeleton-line--xs"></div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>

                <?php if ($total_items >= 2): ?>
                <div class="featured-grid featured-grid--skeleton" aria-hidden="true">
                    <div class="featured-card featured-card--skeleton">
                        <div class="skeleton-block featured-card__thumb"></div>
                        <div class="featured-card__body">
                            <div class="skeleton-line skeleton-line--title"></div>
                            <div class="skeleton-line skeleton-line--sub"></div>
                            <div class="skeleton-line skeleton-line--sub"></div>
                        </div>
                    </div>
                    <div class="featured-card featured-card--skeleton">
                        <div class="skeleton-block featured-card__thumb"></div>
                        <div class="featured-card__body">
                            <div class="skeleton-line skeleton-line--title"></div>
                            <div class="skeleton-line skeleton-line--sub"></div>
                            <div class="skeleton-line skeleton-line--sub"></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </section>

            <!-- ── Konten Asli ── -->
            <section id="realCardsContainer" class="poktan-section" aria-labelledby="poktan-heading" hidden>
                <h2 id="poktan-heading" class="visually-hidden">Daftar Kelompok Tani</h2>

                <?php if (empty($poktan_list)): ?>
                <p class="empty-state" role="status">
                    <i class="fas fa-seedling" aria-hidden="true"></i>
                    Tidak ada kelompok tani ditemukan.
                </p>

                <?php else: ?>

                <!-- Grid Kartu – Baris Pertama -->
                <?php if (!empty($first_chunk)): ?>
                <div class="card-grid" role="list" aria-label="Daftar kelompok tani">
                    <?php foreach ($first_chunk as $poktan):
                    $fotoFile = !empty($poktan['foto_poktan']) ? $poktan['foto_poktan'] : 'default.jpg';
                    $imgSrc   = file_exists(__DIR__ . '/assets/images/poktan/' . $fotoFile)
                                ? 'assets/images/poktan/' . $fotoFile
                                : 'assets/images/default.jpg';
                ?>
                    <article class="card" role="listitem">
                        <a href="detail.php?id=<?= $poktan['id'] ?>" class="card__link"
                            aria-label="Lihat detail <?= htmlspecialchars($poktan['nama_kelompok']) ?>">
                            <div class="card__thumb">
                                <img src="<?= htmlspecialchars($imgSrc) ?>"
                                    alt="Foto kelompok tani <?= htmlspecialchars($poktan['nama_kelompok']) ?>"
                                    loading="lazy" width="320" height="240">
                                <?php if (isset($poktan['jarak'])): ?>
                                <span class="card__distance-badge"
                                    aria-label="Jarak <?= number_format($poktan['jarak'], 1) ?> km">
                                    <i class="fas fa-location-arrow" aria-hidden="true"></i>
                                    <?= number_format($poktan['jarak'], 1) ?> km
                                </span>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="card__body">
                            <h3 class="card__name">
                                <a href="detail.php?id=<?= $poktan['id'] ?>" class="card__stretched-link">
                                    <?= htmlspecialchars($poktan['nama_kelompok']) ?>
                                </a>
                            </h3>
                            <p class="card__kecamatan">Kec. <?= htmlspecialchars($poktan['kecamatan']) ?></p>

                            <dl class="card__stats">
                                <div class="card__stat">
                                    <dt class="visually-hidden">Jumlah anggota</dt>
                                    <dd>
                                        <i class="fas fa-users" aria-hidden="true"></i>
                                        <?= $poktan['jumlah_anggota'] ?> Anggota
                                    </dd>
                                </div>
                                <div class="card__stat">
                                    <dt class="visually-hidden">Jumlah order</dt>
                                    <dd>
                                        <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                        <?= $poktan['total_booking'] ?>x Order
                                    </dd>
                                </div>
                            </dl>

                            <footer class="card__footer">
                                <div class="card__price">
                                    <span class="card__price-label">Tarif Sewa</span>
                                    <strong class="card__price-value">
                                        Rp <?= number_format($poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?>
                                        <span class="card__price-unit">/ Hari</span>
                                    </strong>
                                </div>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                                <a href="chat.php?receiver_id=<?= $poktan['id'] ?>" class="card__chat-btn"
                                    aria-label="Chat dengan <?= htmlspecialchars($poktan['nama_kelompok']) ?>">
                                    <i class="far fa-comments" aria-hidden="true"></i>
                                </a>
                                <?php endif; ?>
                            </footer>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Featured – Terlaris -->
                <?php if (count($top_booked) >= 2): ?>
                <section class="featured-section" aria-labelledby="featured-heading">
                    <h3 id="featured-heading" class="visually-hidden">Rekomendasi Utama – Terlaris</h3>
                    <div class="featured-grid">
                        <?php foreach ($top_booked as $big_poktan):
                        $big_fotoFile = !empty($big_poktan['foto_poktan']) ? $big_poktan['foto_poktan'] : 'default.jpg';
                        $big_imgSrc   = file_exists(__DIR__ . '/assets/images/poktan/' . $big_fotoFile)
                                        ? 'assets/images/poktan/' . $big_fotoFile
                                        : 'assets/images/default.jpg';
                    ?>
                        <article class="featured-card">
                            <a href="detail.php?id=<?= $big_poktan['id'] ?>" class="featured-card__thumb-link"
                                aria-label="Lihat detail <?= htmlspecialchars($big_poktan['nama_kelompok']) ?>">
                                <div class="featured-card__thumb">
                                    <img src="<?= htmlspecialchars($big_imgSrc) ?>"
                                        alt="Foto kelompok tani <?= htmlspecialchars($big_poktan['nama_kelompok']) ?>"
                                        loading="lazy" width="180" height="176">
                                    <span class="featured-card__badge" aria-label="Terlaris">
                                        <i class="fas fa-fire" aria-hidden="true"></i> Terlaris
                                    </span>
                                </div>
                            </a>

                            <div class="featured-card__body">
                                <p class="featured-card__meta">
                                    <?php if (isset($big_poktan['jarak'])): ?>
                                    <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                    Dari lahan Anda &bull;
                                    <strong><?= number_format($big_poktan['jarak'], 1) ?> km</strong>
                                    <?php else: ?>
                                    Rekomendasi Utama
                                    <?php endif; ?>
                                </p>

                                <h3 class="featured-card__name">
                                    <a href="detail.php?id=<?= $big_poktan['id'] ?>" class="card__stretched-link">
                                        <?= htmlspecialchars($big_poktan['nama_kelompok']) ?>
                                    </a>
                                </h3>
                                <p class="featured-card__kecamatan">
                                    Kecamatan <?= htmlspecialchars($big_poktan['kecamatan']) ?>
                                </p>
                                <p class="featured-card__ketua">
                                    Ketua: <strong><?= htmlspecialchars($big_poktan['nama_ketua']) ?></strong>
                                </p>

                                <dl class="featured-card__stats">
                                    <div class="featured-card__stat">
                                        <dt class="visually-hidden">Jumlah anggota</dt>
                                        <dd>
                                            <i class="fas fa-users" aria-hidden="true"></i>
                                            <?= $big_poktan['jumlah_anggota'] ?> Anggota
                                        </dd>
                                    </div>
                                    <div class="featured-card__stat">
                                        <dt class="visually-hidden">Jumlah order</dt>
                                        <dd>
                                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                            <?= $big_poktan['total_booking'] ?>x Order
                                        </dd>
                                    </div>
                                </dl>

                                <footer class="featured-card__footer">
                                    <span class="featured-card__price-label">Estimasi Tarif:</span>
                                    <strong class="featured-card__price">
                                        Rp <?= number_format($big_poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?>
                                        <span class="featured-card__price-unit">/ Hari</span>
                                    </strong>
                                </footer>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- Grid Kartu – Sisa -->
                <?php if (!empty($remaining_chunk)): ?>
                <div class="card-grid" role="list" aria-label="Daftar kelompok tani lainnya">
                    <?php foreach ($remaining_chunk as $poktan):
                    $fotoFile = !empty($poktan['foto_poktan']) ? $poktan['foto_poktan'] : 'default.jpg';
                    $imgSrc   = file_exists(__DIR__ . '/assets/images/poktan/' . $fotoFile)
                                ? 'assets/images/poktan/' . $fotoFile
                                : 'assets/images/default.jpg';
                ?>
                    <article class="card" role="listitem">
                        <a href="detail.php?id=<?= $poktan['id'] ?>" class="card__link"
                            aria-label="Lihat detail <?= htmlspecialchars($poktan['nama_kelompok']) ?>">
                            <div class="card__thumb">
                                <img src="<?= htmlspecialchars($imgSrc) ?>"
                                    alt="Foto kelompok tani <?= htmlspecialchars($poktan['nama_kelompok']) ?>"
                                    loading="lazy" width="320" height="240">
                                <?php if (isset($poktan['jarak'])): ?>
                                <span class="card__distance-badge">
                                    <i class="fas fa-location-arrow" aria-hidden="true"></i>
                                    <?= number_format($poktan['jarak'], 1) ?> km
                                </span>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="card__body">
                            <h3 class="card__name">
                                <a href="detail.php?id=<?= $poktan['id'] ?>" class="card__stretched-link">
                                    <?= htmlspecialchars($poktan['nama_kelompok']) ?>
                                </a>
                            </h3>
                            <p class="card__kecamatan">Kec. <?= htmlspecialchars($poktan['kecamatan']) ?></p>

                            <dl class="card__stats">
                                <div class="card__stat">
                                    <dt class="visually-hidden">Jumlah anggota</dt>
                                    <dd>
                                        <i class="fas fa-users" aria-hidden="true"></i>
                                        <?= $poktan['jumlah_anggota'] ?> Anggota
                                    </dd>
                                </div>
                                <div class="card__stat">
                                    <dt class="visually-hidden">Jumlah order</dt>
                                    <dd>
                                        <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                        <?= $poktan['total_booking'] ?>x Order
                                    </dd>
                                </div>
                            </dl>

                            <footer class="card__footer">
                                <div class="card__price">
                                    <span class="card__price-label">Tarif Sewa</span>
                                    <strong class="card__price-value">
                                        Rp <?= number_format($poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?>
                                        <span class="card__price-unit">/ Hari</span>
                                    </strong>
                                </div>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                                <a href="chat.php?receiver_id=<?= $poktan['id'] ?>" class="card__chat-btn"
                                    aria-label="Chat dengan <?= htmlspecialchars($poktan['nama_kelompok']) ?>">
                                    <i class="far fa-comments" aria-hidden="true"></i>
                                </a>
                                <?php endif; ?>
                            </footer>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php endif; /* end empty check */ ?>
            </section>

        </div><!-- /.container -->
    </main>

    <!-- Data JSON untuk autocomplete -->
    <script>
    const POKTAN_DATA = <?= $json_poktan_list ?>;
    </script>

    <!-- JS khusus header (dropdown wilayah, geolokasi, hamburger menu) -->
    <script src="scripts/header.js"></script>

    <!-- JS khusus konten halaman index (autocomplete, skeleton, dsb) -->
    <script src="scripts/script_index.js" defer></script>

</body>

</html>