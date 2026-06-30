<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login_user_poktan.php");
    exit;
}
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $success = query("DELETE FROM users WHERE id = $id AND role = 'user'");

    if ($success) {
        $_SESSION['flash_success'] = "User berhasil dihapus.";
    } else {
        $_SESSION['flash_error'] = "Gagal menghapus user. Data mungkin masih terhubung dengan pesanan lain.";
    }
}

header("Location: data_user.php");
exit;