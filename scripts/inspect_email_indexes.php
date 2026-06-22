<?php
// Diagnostic script: inspect users and kelompok_tani for email columns, indexes, and empty email rows
// Usage: open http://localhost/pencarian_poktan/scripts/inspect_email_indexes.php in browser
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/plain; charset=utf-8');
echo "Database diagnostics for 'email' related issues\n";
echo str_repeat('=', 60) . "\n\n";

// Show CREATE TABLE for users
echo "SHOW CREATE TABLE users:\n";
$res = mysqli_query($conn, "SHOW CREATE TABLE users");
if ($res && $row = mysqli_fetch_assoc($res)) {
    echo ($row['Create Table'] ?? $row['Create View']) . "\n\n";
} else {
    echo "Cannot SHOW CREATE TABLE users: " . mysqli_error($conn) . "\n\n";
}

// Show CREATE TABLE for kelompok_tani
echo "SHOW CREATE TABLE kelompok_tani:\n";
$res = mysqli_query($conn, "SHOW CREATE TABLE kelompok_tani");
if ($res && $row = mysqli_fetch_assoc($res)) {
    echo ($row['Create Table'] ?? $row['Create View']) . "\n\n";
} else {
    echo "Cannot SHOW CREATE TABLE kelompok_tani: " . mysqli_error($conn) . "\n\n";
}

// Show indexes referencing column 'email' in this DB
echo "Indexes (INFORMATION_SCHEMA.STATISTICS) where column_name='email' or index_name LIKE '%email%':\n";
$sql = "SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME, NON_UNIQUE FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND (COLUMN_NAME = 'email' OR INDEX_NAME LIKE '%email%')";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        echo json_encode($r) . "\n";
    }
} else {
    echo "Error querying INFORMATION_SCHEMA.STATISTICS: " . mysqli_error($conn) . "\n";
}

echo "\nTriggers that mention 'email' or target these tables:\n";
$sql = "SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_STATEMENT FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND (EVENT_OBJECT_TABLE IN ('users','kelompok_tani') OR ACTION_STATEMENT LIKE '%email%')";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        echo "TRIGGER: " . $r['TRIGGER_NAME'] . " on " . $r['EVENT_OBJECT_TABLE'] . " (" . $r['EVENT_MANIPULATION'] . ")\n";
        echo $r['ACTION_STATEMENT'] . "\n---\n";
    }
} else {
    echo "Error querying INFORMATION_SCHEMA.TRIGGERS: " . mysqli_error($conn) . "\n";
}

echo "\nRows with empty or NULL email in users (up to 50):\n";
$res = mysqli_query($conn, "SELECT id, nama, email FROM users WHERE email IS NULL OR email = '' LIMIT 50");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        echo json_encode($r) . "\n";
    }
} else {
    echo "Error selecting from users: " . mysqli_error($conn) . "\n";
}

echo "\nRows with empty or NULL email in kelompok_tani (up to 50):\n";
$res = mysqli_query($conn, "SELECT * FROM kelompok_tani WHERE 1=1 LIMIT 1");
if ($res && mysqli_num_rows($res) > 0) {
    // Check if kelompok_tani has an email column
    $cols = [];
    $finfo = mysqli_fetch_fields($res);
    foreach ($finfo as $f) $cols[] = $f->name;
    if (in_array('email', $cols)) {
        $res2 = mysqli_query($conn, "SELECT id, email FROM kelompok_tani WHERE email IS NULL OR email = '' LIMIT 50");
        if ($res2) {
            while ($r = mysqli_fetch_assoc($res2)) echo json_encode($r) . "\n";
        } else {
            echo "Error selecting email rows from kelompok_tani: " . mysqli_error($conn) . "\n";
        }
    } else {
        echo "No 'email' column detected in kelompok_tani (columns: " . implode(', ', $cols) . ")\n";
    }
} else {
    echo "Could not read kelompok_tani table or it's empty. Error: " . mysqli_error($conn) . "\n";
}

echo "\nDone.\n";
