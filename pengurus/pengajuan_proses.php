
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] !== 'pengurus') {
    header("Location: ../penyewa/dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pengajuan.php");
    exit;
}

$pengajuan_id = (int)($_POST['pengajuan_id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$catatan = isset($_POST['catatan']) && is_string($_POST['catatan'])
    ? trim($_POST['catatan'])
    : '';
$pengurus_id = (int)$_SESSION['user_id'];

if ($pengajuan_id <= 0 ||
    !in_array($aksi, ['disetujui', 'ditolak'], true)) {
    header("Location: pengajuan.php?pesan=Data tidak valid");
    exit;
}

if ($aksi === 'ditolak' && $catatan === '') {
    header("Location: pengajuan.php?pesan=" . urlencode("Alasan penolakan wajib diisi."));
    exit;
}

try {
    $conn->begin_transaction();

    // Kunci data pengajuan agar tidak diproses dua kali
    $stmt = $conn->prepare(
        "SELECT status, tanggal_rencana_kembali
         FROM pengajuan
         WHERE id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $pengajuan_id);
    $stmt->execute();

    $pengajuan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pengajuan || $pengajuan['status'] !== 'menunggu') {
        throw new Exception("Pengajuan tidak ditemukan atau sudah diproses.");
    }

    if ($aksi === 'disetujui') {

        // Ambil barang dan kunci stoknya
        $stmt = $conn->prepare(
            "SELECT dp.barang_id, dp.jumlah, b.stok_tersedia
             FROM detail_pengajuan dp
             JOIN barang b ON dp.barang_id = b.id
             WHERE dp.pengajuan_id = ?
             FOR UPDATE"
        );

        $stmt->bind_param("i", $pengajuan_id);
        $stmt->execute();

        $detail = $stmt->get_result();

        if ($detail->num_rows === 0) {
            throw new Exception("Detail pengajuan tidak ditemukan.");
        }

        $daftar_barang = [];

        while ($row = $detail->fetch_assoc()) {
            $daftar_barang[] = $row;
        }

        $stmt->close();

        // Periksa stok semua barang
        foreach ($daftar_barang as $barang) {
            if ((int)$barang['stok_tersedia'] < (int)$barang['jumlah']) {
                throw new Exception("Stok barang tidak mencukupi.");
            }
        }

        // Kurangi stok
        $stmt = $conn->prepare(
            "UPDATE barang
             SET stok_tersedia = stok_tersedia - ?
             WHERE id = ?"
        );

        foreach ($daftar_barang as $barang) {
            $jumlah = (int)$barang['jumlah'];
            $barang_id = (int)$barang['barang_id'];

            $stmt->bind_param("ii", $jumlah, $barang_id);
            $stmt->execute();
        }

        $stmt->close();

        // Simpan keputusan
        $stmt = $conn->prepare(
            "INSERT INTO keputusan
             (pengajuan_id, pengurus_id, status_keputusan, catatan)
             VALUES (?, ?, 'disetujui', NULL)"
        );

        $stmt->bind_param("ii", $pengajuan_id, $pengurus_id);
        $stmt->execute();
        $stmt->close();

        // Buat transaksi
        $stmt = $conn->prepare(
            "INSERT INTO transaksi
             (pengajuan_id, tanggal_disetujui,
              tanggal_rencana_kembali, status_transaksi)
             VALUES (?, CURRENT_DATE, ?, 'berlangsung')"
        );

        $stmt->bind_param(
            "is",
            $pengajuan_id,
            $pengajuan['tanggal_rencana_kembali']
        );

        $stmt->execute();
        $stmt->close();

    } else {

        // Simpan keputusan penolakan
        $stmt = $conn->prepare(
            "INSERT INTO keputusan
             (pengajuan_id, pengurus_id, status_keputusan, catatan)
             VALUES (?, ?, 'ditolak', ?)"
        );

        $stmt->bind_param("iis", $pengajuan_id, $pengurus_id, $catatan);
        $stmt->execute();
        $stmt->close();
    }

    // Ubah status pengajuan
    $stmt = $conn->prepare(
        "UPDATE pengajuan SET status = ? WHERE id = ?"
    );

    $stmt->bind_param("si", $aksi, $pengajuan_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    header("Location: pengajuan.php?pesan=" .
        urlencode("Pengajuan berhasil " . $aksi));
    exit;

} catch (Throwable $e) {
    $conn->rollback();

    header("Location: pengajuan.php?pesan=" .
        urlencode("Gagal memproses: " . $e->getMessage()));
    exit;
}
