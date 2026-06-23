<?php
session_start();
require_once 'config/database.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kecamatan_filter = isset($_GET['kecamatan']) ? trim($_GET['kecamatan']) : '';
$lat = (isset($_GET['lat']) && $_GET['lat'] !== '') ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && $_GET['lng'] !== '') ? (float)$_GET['lng'] : null;

$kecamatan_pandeglang = ['Angsana','Banjar','Bojong','Cadasari','Carita','Cibaliung','Cibitung','Cigeulis','Cikedal','Cikeusik','Cimanggu','Cimanuk','Cipeucang','Cisata','Jiput','Kaduhejo','Karang Tanjung','Koroncong','Labuan','Majasari','Mandalawangi','Mekarjaya','Menes','Munjul','Pagelaran','Pandeglang','Panimbang','Patia','Picung','Pulosari','Saketi','Sindangresmi','Sobang','Sukaresmi','Sumur'];

// prepared statement controller dengan join tabel bookings untuk sinkronisasi data riil
$params = [];
$types = "";

if ($lat !== null && $lng !== null) {
    $sql = "SELECT kt.*, COUNT(b.id) as total_booking, (6371 * acos(cos(radians(?)) * cos(radians(kt.latitude)) * cos(radians(kt.longitude) - radians(?)) + sin(radians(?)) * sin(radians(kt.latitude)))) AS jarak 
            FROM kelompok_tani kt 
            LEFT JOIN bookings b ON kt.id = b.poktan_id 
            WHERE 1=1";
    array_push($params, $lat, $lng, $lat);
    $types .= "ddd";
} else {
    $sql = "SELECT kt.*, COUNT(b.id) as total_booking 
            FROM kelompok_tani kt 
            LEFT JOIN bookings b ON kt.id = b.poktan_id 
            WHERE 1=1";
}

if ($search !== '') {
    $sql .= " AND (kt.nama_kelompok LIKE ? OR kt.nama_ketua LIKE ?)";
    $search_param = "%" . $search . "%";
    array_push($params, $search_param, $search_param);
    $types .= "ss";
}

if ($kecamatan_filter !== '' && $kecamatan_filter !== 'terdekat') {
    $sql .= " AND kt.kecamatan = ?";
    array_push($params, $kecamatan_filter);
    $types .= "s";
}

$sql .= " GROUP BY kt.id";

if ($lat !== null && $lng !== null) {
    $sql .= " ORDER BY jarak ASC";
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
    $row['total_booking'] = intval($row['total_booking']);
    $poktan_list[] = $row;
}

// Menentukan jumlah item skeleton secara dinamis mengikuti total data asli
$total_items = count($poktan_list);
$skeleton_count = $total_items > 0 ? $total_items : 6;

// data untuk autocomplete pencarian
$api_sql = "SELECT id, nama_kelompok, kecamatan, nama_ketua, harga_sewa FROM kelompok_tani";
$api_res = mysqli_query($conn, $api_sql);
$mapped_poktan = [];
while ($p = mysqli_fetch_assoc($api_res)) {
    $p['harga_sewa'] = !empty($p['harga_sewa']) ? $p['harga_sewa'] : 150000;
    $mapped_poktan[] = $p;
}
$json_poktan_list = json_encode($mapped_poktan);

$unread_chats = 0;
if (isset($_SESSION['id'])) {
    $uid = intval($_SESSION['id']);
    $notif_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM messages WHERE receiver_id = ?");
    mysqli_stmt_bind_param($notif_stmt, "i", $uid);
    mysqli_stmt_execute($notif_stmt);
    $notif_res = mysqli_fetch_assoc(mysqli_stmt_get_result($notif_stmt));
    if ($notif_res) $unread_chats = intval($notif_res['total']);
}

include_once 'components/header.php';
?>

<!-- Banner Header -->
<header class="max-w-7xl mx-auto px-4 w-full mt-4">
    <div class="grid grid-cols-3 gap-1.5 w-full">
        <a href="index.php"
            class="col-span-2 relative h-[140px] sm:h-[200px] md:h-[280px] rounded-sm overflow-hidden shadow-sm group block">
            <img src="assets/images/banner1.png" alt="Banner 1"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
        </a>
        <div class="grid grid-rows-2 gap-1.5 h-[140px] sm:h-[200px] md:h-[280px]">
            <a href="#" class="rounded-sm overflow-hidden shadow-sm h-full group block">
                <img src="assets/images/banner2.png" alt="Banner 2"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
            </a>
            <a href="#" class="rounded-sm overflow-hidden shadow-sm h-full group block">
                <img src="assets/images/banner3.png" alt="Banner 3"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
            </a>
        </div>
    </div>
</header>

<main class="flex-grow max-w-7xl mx-auto px-4 py-5 w-full">

    <!-- Kategori Layanan -->
    <section class="bg-white pt-5 pb-5 px-4 rounded-sm shadow-sm border border-slate-200 mb-5"
        aria-label="Kategori Layanan">
        <div class="grid grid-cols-4 md:grid-cols-8 gap-y-6 gap-x-2 text-center">
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon1.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Sewa Traktor</span>
            </a>
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon2.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Penggilingan</span>
            </a>
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon3.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Bibit Unggul</span>
            </a>
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon4.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Pupuk Organik</span>
            </a>
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon5.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Petani Mandiri</span>
            </a>
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon6.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Sektor Lahan</span>
            </a>
            <a href="#" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon7.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">E-Penyuluhan</span>
            </a>
            <a href="index.php" class="group flex flex-col items-center gap-2 ui-transition">
                <div
                    class="w-14 h-14 md:w-16 md:h-16 bg-white border border-slate-200 rounded-2xl flex items-center justify-center shadow-sm group-hover:border-primary">
                    <img src="assets/images/icons/ikon8.png" alt="" class="w-8 h-8 object-contain">
                </div>
                <span class="text-[10px] md:text-xs font-medium text-slate-700">Tempat Jemur</span>
            </a>
        </div>
    </section>

    <!-- Area Skeleton Loader Dinamis -->
    <section id="skeletonContainer" class="space-y-6">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <?php for($i = 0; $i < $skeleton_count; $i++): ?>
            <div class="bg-white border border-slate-200 rounded-sm overflow-hidden flex flex-col justify-between h-96">
                <div class="w-full aspect-[4/3] bg-slate-100 shimmer-bg"></div>
                <div class="p-3.5 space-y-3 flex-grow bg-white">
                    <div class="h-4 bg-slate-100 rounded w-5/6 shimmer-bg"></div>
                    <div class="h-3 bg-slate-100 rounded w-1/2 shimmer-bg"></div>
                    <div class="h-3 bg-slate-100 rounded w-2/3 shimmer-bg"></div>
                    <div class="h-3 bg-slate-100 rounded w-1/3 pt-2 shimmer-bg"></div>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <?php if($total_items >= 2): ?>
        <div class="hidden lg:grid grid-cols-2 gap-4 bg-emerald-50/60 p-4 rounded-sm border border-emerald-100/70">
            <div class="bg-white p-3.5 rounded flex gap-4 h-44 animate-pulse">
                <div class="w-1/3 bg-slate-100 rounded"></div>
                <div class="flex-1 space-y-3 py-1">
                    <div class="h-4 bg-slate-100 rounded w-3/4"></div>
                    <div class="h-3 bg-slate-100 rounded w-1/2"></div>
                    <div class="h-3 bg-slate-100 rounded w-5/6"></div>
                </div>
            </div>
            <div class="bg-white p-3.5 rounded flex gap-4 h-44 animate-pulse">
                <div class="w-1/3 bg-slate-100 rounded"></div>
                <div class="flex-1 space-y-3 py-1">
                    <div class="h-4 bg-slate-100 rounded w-3/4"></div>
                    <div class="h-3 bg-slate-100 rounded w-1/2"></div>
                    <div class="h-3 bg-slate-100 rounded w-5/6"></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Area Konten Utama -->
    <section id="realCardsContainer" class="space-y-6" style="display: none;">
        <?php if(empty($poktan_list)): ?>
        <div class="col-span-full text-center py-12 text-xs text-slate-400 bg-white border border-slate-200 rounded-sm">
            Tidak ada kelompok tani ditemukan.
        </div>
        <?php else: ?>

        <!-- GRID 1: Baris Pertama (Tinggi h-96) -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <?php 
            $first_chunk = array_slice($poktan_list, 0, 12);
            $remaining_chunk = array_slice($poktan_list, 12);
            
            $sorted_by_booking = $poktan_list;
            usort($sorted_by_booking, function($a, $b) {
                return $b['total_booking'] <=> $a['total_booking'];
            });
            $top_booked = array_slice($sorted_by_booking, 0, 2);
            
            foreach($first_chunk as $poktan): 
                $fotoFile = !empty($poktan['foto_poktan']) ? $poktan['foto_poktan'] : 'default.jpg';
                $imgSrc = file_exists(__DIR__ . '/assets/images/poktan/' . $fotoFile) ? 'assets/images/poktan/' . $fotoFile : 'assets/images/default.jpg';
            ?>
            <article
                class="bg-white border border-slate-200 rounded-sm overflow-hidden flex flex-col justify-between h-96 cursor-pointer relative"
                onclick="window.location.href='detail.php?id=<?= $poktan['id'] ?>'">
                <div class="w-full aspect-[4/3] bg-slate-50 overflow-hidden relative">
                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Foto" class="w-full h-full object-cover">
                    <?php if(isset($poktan['jarak'])): ?>
                    <div
                        class="absolute top-0 right-0 bg-emerald-600 text-white px-2 py-0.5 text-[9px] font-medium rounded-bl shadow-sm">
                        <i class="fas fa-location-arrow mr-1"></i><?= number_format($poktan['jarak'], 1) ?> km
                    </div>
                    <?php endif; ?>
                </div>

                <div class="p-3.5 flex-grow flex flex-col justify-between bg-white">
                    <div class="mb-2">
                        <h3 class="text-[13px] font-semibold text-slate-800 line-clamp-2 leading-snug mb-1">
                            <?= htmlspecialchars($poktan['nama_kelompok']) ?></h3>
                        <p class="text-[10px] text-slate-400 font-medium mb-3">Kec.
                            <?= htmlspecialchars($poktan['kecamatan']) ?></p>

                        <div class="flex flex-col gap-1.5 text-[10px] text-slate-500 border-t border-slate-100 pt-2.5">
                            <span class="flex items-center gap-1.5"><i class="fas fa-users text-slate-400 w-3"></i>
                                <?= $poktan['jumlah_anggota'] ?> Anggota</span>
                            <span class="flex items-center gap-1.5"><i
                                    class="fas fa-calendar-check text-slate-400 w-3"></i>
                                <?= $poktan['total_booking'] ?>x Booking</span>
                        </div>
                    </div>

                    <div class="pt-2 text-[10px] border-t border-slate-100 flex justify-between items-center bg-white">
                        <div>
                            <span class="text-[9px] text-slate-400 block mb-0.5">Tarif Sewa</span>
                            <span class="text-xs font-semibold text-green-700">
                                Rp <?= number_format($poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?> <span
                                    class="text-[9px] text-slate-400 font-normal">/ Hari</span>
                            </span>
                        </div>
                        <div class="flex items-center">
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                            <a href="chat.php?receiver_id=<?= $poktan['id'] ?>" onclick="event.stopPropagation();"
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

        <!-- GRID 2: Rekomendasi Sorotan (Background Hijau Ringan, Tanpa Tombol Detail, Harga Sejajar Sempurna) -->
        <?php if(count($top_booked) >= 2): ?>
        <div class="hidden lg:grid grid-cols-2 gap-4 bg-emerald-50/60 p-4 rounded-sm border border-emerald-100">
            <?php foreach($top_booked as $big_poktan): 
                $big_fotoFile = !empty($big_poktan['foto_poktan']) ? $big_poktan['foto_poktan'] : 'default.jpg';
                $big_imgSrc = file_exists(__DIR__ . '/assets/images/poktan/' . $big_fotoFile) ? 'assets/images/poktan/' . $big_fotoFile : 'assets/images/default.jpg';
            ?>
            <div class="bg-white p-3.5 rounded-sm flex gap-4 h-44 cursor-pointer border border-slate-100"
                onclick="window.location.href='detail.php?id=<?= $big_poktan['id'] ?>'">
                <div class="w-1/3 h-full rounded-sm overflow-hidden flex-shrink-0 relative bg-slate-50">
                    <img src="<?= htmlspecialchars($big_imgSrc) ?>" alt="Foto" class="w-full h-full object-cover">
                    <span
                        class="absolute top-2 left-2 bg-amber-500 text-white text-[9px] font-medium px-2 py-0.5 rounded-sm shadow-sm"><i
                            class="fas fa-fire mr-1"></i>Terlaris</span>
                </div>
                <div class="flex-1 flex flex-col justify-between py-0.5">
                    <div>
                        <div class="flex items-center justify-between">
                            <?php if(isset($big_poktan['jarak'])): ?>
                            <span class="text-[10px] text-slate-400 font-medium"><i
                                    class="fas fa-map-marker-alt text-slate-400 mr-0.5"></i> Lahan Anda •
                                <?= number_format($big_poktan['jarak'], 1) ?> km</span>
                            <?php else: ?>
                            <span class="text-[10px] text-slate-400 font-medium">Rekomendasi Utama</span>
                            <?php endif; ?>
                        </div>

                        <h3 class="text-base font-semibold text-slate-800 line-clamp-1 mt-1">
                            <?= htmlspecialchars($big_poktan['nama_kelompok']) ?></h3>
                        <p class="text-[11px] text-slate-400 font-medium mt-0.5">Kecamatan
                            <?= htmlspecialchars($big_poktan['kecamatan']) ?></p>
                        <p class="text-xs text-slate-500 mt-2">Ketua: <span
                                class="font-medium text-slate-700"><?= htmlspecialchars($big_poktan['nama_ketua']) ?></span>
                        </p>

                        <div
                            class="flex items-center gap-4 mt-3 text-[10px] text-slate-500 bg-slate-50 p-2 rounded-sm w-max">
                            <span class="flex items-center gap-1"><i class="fas fa-users text-slate-400"></i>
                                <?= $big_poktan['jumlah_anggota'] ?> Anggota</span>
                            <span class="flex items-center gap-1"><i class="fas fa-calendar-check text-slate-400"></i>
                                <?= $big_poktan['total_booking'] ?> Total Booking</span>
                        </div>
                    </div>
                    <!-- Footer Card Besar dibuat full-width agar tarif tidak turun ke bawah -->
                    <div class="border-t border-slate-100 pt-2 flex items-center justify-between w-full">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-slate-400">Estimasi Tarif:</span>
                            <span class="text-sm font-semibold text-green-700">
                                Rp <?= number_format($big_poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?>
                                <span class="text-[10px] font-normal text-slate-400"> / Hari</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- GRID 3: Sisa Isi List Kartu Normal -->
        <?php if(!empty($remaining_chunk)): ?>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <?php foreach($remaining_chunk as $poktan): 
                $fotoFile = !empty($poktan['foto_poktan']) ? $poktan['foto_poktan'] : 'default.jpg';
                $imgSrc = file_exists(__DIR__ . '/assets/images/poktan/' . $fotoFile) ? 'assets/images/poktan/' . $fotoFile : 'assets/images/default.jpg';
            ?>
            <article
                class="bg-white border border-slate-200 rounded-sm overflow-hidden flex flex-col justify-between h-96 cursor-pointer relative"
                onclick="window.location.href='detail.php?id=<?= $poktan['id'] ?>'">
                <div class="w-full aspect-[4/3] bg-slate-50 overflow-hidden relative">
                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Foto" class="w-full h-full object-cover">
                    <?php if(isset($poktan['jarak'])): ?>
                    <div
                        class="absolute top-0 right-0 bg-emerald-600 text-white px-2 py-0.5 text-[9px] font-medium rounded-bl shadow-sm">
                        <i class="fas fa-location-arrow mr-1"></i><?= number_format($poktan['jarak'], 1) ?> km
                    </div>
                    <?php endif; ?>
                </div>

                <div class="p-3.5 flex-grow flex flex-col justify-between bg-white">
                    <div class="mb-2">
                        <h3 class="text-[13px] font-semibold text-slate-800 line-clamp-2 leading-snug mb-1">
                            <?= htmlspecialchars($poktan['nama_kelompok']) ?></h3>
                        <p class="text-[10px] text-slate-400 font-medium mb-3">Kec.
                            <?= htmlspecialchars($poktan['kecamatan']) ?></p>

                        <div class="flex flex-col gap-1.5 text-[10px] text-slate-500 border-t border-slate-100 pt-2.5">
                            <span class="flex items-center gap-1.5"><i class="fas fa-users text-slate-400 w-3"></i>
                                <?= $poktan['jumlah_anggota'] ?> Anggota</span>
                            <span class="flex items-center gap-1.5"><i
                                    class="fas fa-calendar-check text-slate-400 w-3"></i>
                                <?= $poktan['total_booking'] ?>x Booking</span>
                        </div>
                    </div>

                    <div class="pt-2 text-[10px] border-t border-slate-100 flex justify-between items-center bg-white">
                        <div>
                            <span class="text-[9px] text-slate-400 block mb-0.5">Tarif Sewa</span>
                            <span class="text-xs font-semibold text-green-700">
                                Rp <?= number_format($poktan['harga_sewa'] ?? 150000, 0, ',', '.') ?> <span
                                    class="text-[9px] text-slate-400 font-normal">/ Hari</span>
                            </span>
                        </div>
                        <div class="flex items-center">
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                            <a href="chat.php?receiver_id=<?= $poktan['id'] ?>" onclick="event.stopPropagation();"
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
        <?php endif; ?>

        <?php endif; ?>
    </section>
</main>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const skel = document.getElementById('skeletonContainer');
    const real = document.getElementById('realCardsContainer');

    setTimeout(function() {
        if (skel) skel.style.display = 'none';
        if (real) real.style.display = 'block';
    }, 350);
});

const poktanData = <?= $json_poktan_list ?>;
const sInput = document.getElementById('searchInput');
const sugBox = document.getElementById('suggestionBox');
const sugList = document.getElementById('suggestionList');

if (sInput) {
    sInput.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        sugList.innerHTML = '';
        if (q.length < 2) {
            sugBox.classList.add('hidden');
            return;
        }

        const res = poktanData.filter(i => i.nama_kelompok.toLowerCase().includes(q)).slice(0, 5);
        if (res.length > 0) {
            res.forEach(i => {
                const li = document.createElement('li');
                li.className =
                    'px-4 py-2 hover:bg-slate-50 cursor-pointer text-xs flex justify-between text-slate-800';
                li.innerHTML =
                    `<span>${i.nama_kelompok}</span><span class="text-green-700 font-semibold">Rp ${parseInt(i.harga_sewa).toLocaleString('id-ID')}</span>`;
                li.addEventListener('click', () => {
                    window.location.href = `detail.php?id=${i.id}`;
                });
                sugList.appendChild(li);
            });
            sugBox.classList.remove('hidden');
        } else {
            sugBox.classList.add('hidden');
        }
    });
}
</script>

