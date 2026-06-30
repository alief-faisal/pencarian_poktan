<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $success = query("DELETE FROM kelompok_tani WHERE id = $id");

    if ($success) {
        $_SESSION['flash_success'] = "Kelompok tani berhasil dihapus.";
    } else {
        $_SESSION['flash_error'] = "Gagal menghapus kelompok tani. Data mungkin masih terhubung dengan pesanan lain.";
    }
}

header("Location: data_poktan.php");
exit;