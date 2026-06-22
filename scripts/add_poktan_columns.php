<?php
// Script migrasi ringan: tambahkan kolom latitude dan longitude ke tabel kelompok_tani jika belum ada
// Cara pakai: buka di browser http://localhost/pencarian_poktan/scripts/add_poktan_columns.php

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
$table = 'kelompok_tani';
$dbName = isset($db) ? $db : '';
if (empty($dbName)) {
    $messages[] = 'ERROR: nama database tidak terdeteksi di config/database.php';
} else {
    // latitude
    if (!columnExists($conn, $dbName, $table, 'latitude')) {
        $sql = "ALTER TABLE $table ADD COLUMN latitude VARCHAR(32) NULL AFTER daftar_nama_petani";
        if (mysqli_query($conn, $sql)) {
            $messages[] = "Kolom 'latitude' berhasil ditambahkan ke tabel $table.";
        } else {
            $messages[] = "Gagal menambahkan kolom 'latitude': " . mysqli_error($conn);
        }
    } else {
        $messages[] = "Kolom 'latitude' sudah ada di tabel $table.";
    }

    // longitude
    if (!columnExists($conn, $dbName, $table, 'longitude')) {
        $sql = "ALTER TABLE $table ADD COLUMN longitude VARCHAR(32) NULL AFTER latitude";
        if (mysqli_query($conn, $sql)) {
            $messages[] = "Kolom 'longitude' berhasil ditambahkan ke tabel $table.";
        } else {
            $messages[] = "Gagal menambahkan kolom 'longitude': " . mysqli_error($conn);
        }
    } else {
        $messages[] = "Kolom 'longitude' sudah ada di tabel $table.";
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Migrasi: tambah kolom latitude/longitude</title>
    <style>
    body {
        font-family: Inter, system-ui, Arial;
        max-width: 800px;
        margin: 24px;
    }

    pre {
        background: #f8f8f8;
        padding: 12px;
        border-radius: 8px
    }
    </style>
</head>

<body>
    <h2>Migrasi: Tambah kolom latitude & longitude</h2>
    <p>Hasil eksekusi:</p>
    <pre><?php foreach($messages as $m) { echo htmlspecialchars($m) . "\n"; } ?></pre>
    <p>Jika masih ada error duplicate email saat mendaftar, jalankan skrip pembersihan email atau hubungi saya untuk
        menambahkan fitur pembersihan otomatis.</p>
</body>

</html>