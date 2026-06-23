<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Ambil semua data poktan untuk autocomplete search
$all_poktan = query("SELECT id, nama_kelompok, kecamatan, nama_ketua, harga_sewa FROM kelompok_tani");
$mapped_poktan = array_map(function($p) {
    $p['harga_sewa'] = !empty($p['harga_sewa']) ? $p['harga_sewa'] : 150000;
    $p['nama_kelompok'] = htmlspecialchars($p['nama_kelompok'], ENT_QUOTES, 'UTF-8');
    $p['nama_ketua'] = htmlspecialchars($p['nama_ketua'], ENT_QUOTES, 'UTF-8');
    $p['kecamatan'] = htmlspecialchars($p['kecamatan'], ENT_QUOTES, 'UTF-8');
    return $p;
}, $all_poktan);

echo json_encode($mapped_poktan);