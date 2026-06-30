<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "pencarian_poktan"; // Sesuai dengan nama database asli proyek Anda

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Fungsi query aman dengan deklarasi global scope $conn
if (!function_exists('query')) {
    function query($query_string) {
        global $conn; // Mengatasi masalah eror $conn terputus / tidak dikenal
        $result = mysqli_query($conn, $query_string);

        // Untuk DELETE / UPDATE / INSERT, mysqli_query mengembalikan true/false,
        // bukan resource, jadi tidak bisa di-loop dengan mysqli_fetch_assoc.
        if ($result === true || $result === false) {
            return $result;
        }

        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
?>