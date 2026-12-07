
<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/helper.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] !== 'pengurus') {
    header("Location: ../penyewa/dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: barang.php");
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: barang.php?pesan=ID barang tidak valid");
    exit;
}

$cari = $conn->prepare("SELECT foto FROM barang WHERE id = ?");
$cari->bind_param("i", $id);
$cari->execute();
$fotoLama = $cari->get_result()->fetch_assoc()['foto'] ?? null;
$cari->close();

$stmt = $conn->prepare("DELETE FROM barang WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        hapus_foto_barang($fotoLama);
        header("Location: barang.php?pesan=Barang berhasil dihapus");
    } else {
        header("Location: barang.php?pesan=Barang tidak ditemukan");
    }
    exit;
} else {
    header("Location: barang.php?pesan=Barang tidak dapat dihapus karena memiliki riwayat pengajuan");
    exit;
}
