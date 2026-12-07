<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['penyewa', 'pengurus'], true)) {
    header("Location: ../login.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Surat tidak ditemukan.');
}

$stmt = $conn->prepare(
    "SELECT user_id, surat_peminjaman
     FROM pengajuan
     WHERE id = ?
     LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$pengajuan = $stmt->get_result()->fetch_assoc();
$stmt->close();

$userId = (int) $_SESSION['user_id'];
if (!$pengajuan || ($role === 'penyewa' && (int) $pengajuan['user_id'] !== $userId)) {
    http_response_code(404);
    exit('Surat tidak ditemukan.');
}

$namaFile = basename((string) $pengajuan['surat_peminjaman']);
if (!preg_match('/\A[a-f0-9]{32}\.pdf\z/', $namaFile)) {
    http_response_code(404);
    exit('Surat tidak ditemukan.');
}

$path = dirname(__DIR__) . '/uploads/dokumen/' . $namaFile;
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('File surat tidak tersedia.');
}

session_write_close();
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="surat-pengajuan-' . $id . '.pdf"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($path);
