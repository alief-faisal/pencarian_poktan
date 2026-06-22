<?php
// Script migrasi: hapus kolom kontak (no_telp) dari tabel users dan kelompok_tani jika ada
// Cara pakai: buka di browser http://localhost/pencarian_poktan/scripts/remove_contact_columns.php

require_once __DIR__ . '/../config/database.php';

function columnExists($conn, $db, $table, $column) {
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $db = mysqli_real_escape_string($conn, $db);
    $sql = "SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '$db' AND TABLE_NAME = '$table' AND COLUMN_NAME = '$column'";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        return intval($row['cnt']) > 0;
    }
    return false;
}

$messages = [];
$dbName = isset($db) ? $db : '';
if (empty($dbName)) {
    $messages[] = 'ERROR: nama database tidak terdeteksi di config/database.php';
} else {
    // hapus kolom no_telp dari tabel kelompok_tani jika ada
    if (columnExists($conn, $dbName, 'kelompok_tani', 'no_telp')) {
        $sql = "ALTER TABLE kelompok_tani DROP COLUMN no_telp";
        if (mysqli_query($conn, $sql)) {
            $messages[] = "Kolom 'no_telp' berhasil dihapus dari tabel kelompok_tani.";
        } else {
            $messages[] = "Gagal menghapus kolom 'no_telp' dari kelompok_tani: " . mysqli_error($conn);
        }
    } else {
        $messages[] = "Kolom 'no_telp' tidak ditemukan di tabel kelompok_tani.";
    }

    // jika ada kolom kontak di tabel users (misal 'no_telp' atau 'kontak'), hapus juga
    if (columnExists($conn, $dbName, 'users', 'no_telp')) {
        $sql = "ALTER TABLE users DROP COLUMN no_telp";
        if (mysqli_query($conn, $sql)) {
            $messages[] = "Kolom 'no_telp' berhasil dihapus dari tabel users.";
        } else {
            $messages[] = "Gagal menghapus kolom 'no_telp' dari users: " . mysqli_error($conn);
        }
    } else {
        $messages[] = "Kolom 'no_telp' tidak ditemukan di tabel users.";
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Migrasi: hapus kolom kontak</title>
<style>body{font-family:Inter,system-ui,Arial;max-width:800px;margin:24px;}pre{background:#f8f8f8;padding:12px;border-radius:8px}</style>
</head>
<body>
<h2>Migrasi: Hapus kolom kontak (no_telp)</h2>
<p>Hasil eksekusi:</p>
<pre><?php foreach($messages as $m) { echo htmlspecialchars($m) . "\n"; } ?></pre>
<p>Catatan: jalankan melalui browser atau CLI PHP. Pastikan backup DB sebelum menghapus kolom.</p>
</body>
</html>
