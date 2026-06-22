<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'user') {
    echo json_encode(['status' => 'error', 'message' => 'Silakan masuk sebagai user terlebih dahulu.']);
    exit;
}

$user_id = $_SESSION['id'];
$poktan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($poktan_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID Kelompok Tani tidak valid.']);
    exit;
}

// Cek apakah sudah pernah difavoritkan
$cek = query("SELECT id FROM favorit WHERE user_id = $user_id AND poktan_id = $poktan_id");

if (!empty($cek)) {
    // Jika sudah ada, hapus dari favorit (unfavorite)
    $fav_id = $cek[0]['id'];
    mysqli_query($conn, "DELETE FROM favorit WHERE id = $fav_id");
    echo json_encode(['status' => 'success', 'message' => 'Dihapus dari daftar favorit.']);
} else {
    // Jika belum ada, tambahkan ke favorit
    mysqli_query($conn, "INSERT INTO favorit (user_id, poktan_id) VALUES ($user_id, $poktan_id)");
    echo json_encode(['status' => 'success', 'message' => 'Berhasil ditambahkan ke favorit!']);
}
exit;