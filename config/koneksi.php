
<?php

// ===================================
// KONFIGURASI DATABASE UKM GENESA
// ===================================

// Informasi database
$host = "localhost";
$username = "root";
$password = "";
$database = "ukm_genesha";
$port = 3307;

// ===================================
// MEMBUAT KONEKSI MYSQL
// ===================================

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database,
    $port
);

// ===================================
// MEMERIKSA KONEKSI
// ===================================

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Mengatur karakter UTF-8
$conn->set_charset("utf8mb4");

?>
