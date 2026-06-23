<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kecamatan_filter = isset($_GET['kecamatan']) ? trim($_GET['kecamatan']) : '';
$lat = isset($_GET['lat']) && is_numeric($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) && is_numeric($_GET['lng']) ? (float)$_GET['lng'] : null;

$params = [];
$types = "";

if ($lat !== null && $lng !== null) {
    $query_sql = "SELECT *, (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS jarak FROM kelompok_tani WHERE 1=1";
    array_push($params, $lat, $lng, $lat);
    $types .= "ddd";
} else {
    $query_sql = "SELECT * FROM kelompok_tani WHERE 1=1";
}

if ($search != '') {
    $query_sql .= " AND (nama_kelompok LIKE ? OR nama_ketua LIKE ?)";
    $search_param = "%" . $search . "%";
    array_push($params, $search_param, $search_param);
    $types .= "ss";
}

if ($kecamatan_filter != '' && $kecamatan_filter != 'terdekat') {
    $query_sql .= " AND kecamatan = ?";
    array_push($params, $kecamatan_filter);
    $types .= "s";
}

if ($lat !== null && $lng !== null) {
    $query_sql .= " ORDER BY jarak ASC";
}

$stmt = mysqli_prepare($conn, $query_sql);
$poktan_list = [];

if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        // Cek file foto eksis atau tidak untuk generate path yang valid
        $fotoFile = isset($row['foto_poktan']) ? $row['foto_poktan'] : 'default.jpg';
        if (file_exists(__DIR__ . '/../assets/images/poktan/' . $fotoFile)) {
            $row['img_src'] = 'assets/images/poktan/' . $fotoFile;
        } elseif (file_exists(__DIR__ . '/../assets/images/' . $fotoFile)) {
            $row['img_src'] = 'assets/images/' . $fotoFile;
        } else {
            $row['img_src'] = 'assets/images/default.jpg';
        }
        $poktan_list[] = $row;
    }
    mysqli_stmt_close($stmt);
}

echo json_encode($poktan_list);