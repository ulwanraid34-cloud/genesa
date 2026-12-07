<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth.php";
require_once "../includes/helper.php";

$idTujuan = (int) ($_GET['id'] ?? 0);
$loginUrl = "../login.php" . ($idTujuan > 0 ? "?next=" . urlencode("penyewa/pengajuan_tambah.php?id=" . $idTujuan) : "");
wajib_login($loginUrl);

$role = $_SESSION['role'] ?? '';
if ($role !== 'penyewa') {
    if ($role === 'pengurus') {
        header("Location: ../pengurus/dashboard.php");
    } else {
        header("Location: ../login.php");
    }
    exit;
}

$error = "";
$user_id = (int) ($_SESSION['user_id'] ?? 0);

// Ambil ID barang dari URL
$id_barang = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $conn->prepare(
    "SELECT * FROM barang WHERE id = ? AND status_barang = 'aktif' LIMIT 1"
);
$stmt->bind_param("i", $id_barang);
$stmt->execute();
$result = $stmt->get_result();
$barang = $result->fetch_assoc();
$stmt->close();

if (!$barang) {
    die("Barang tidak ditemukan atau sedang tidak aktif.");
}

$jumlahDipilih = $_POST['jumlah'] ?? '1';
$tglMulaiDipilih = $_POST['tanggal_mulai'] ?? '';
$tglKembaliDipilih = $_POST['tanggal_rencana_kembali'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_pengajuan = 'penyewaan';
    $jumlah = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
    $tanggal_mulai = trim($_POST['tanggal_mulai'] ?? '');
    $tanggal_rencana_kembali = trim($_POST['tanggal_rencana_kembali'] ?? '');
    $hariIni = date('Y-m-d');

    $tglValid = static function (string $t): bool {
        $d = DateTime::createFromFormat('Y-m-d', $t);
        return $d && $d->format('Y-m-d') === $t;
    };

    if ($jumlah === false || $jumlah < 1) {
        $error = "Jumlah barang minimal 1.";
    } elseif ($jumlah > (int) $barang['stok_tersedia']) {
        $error = "Jumlah melebihi stok yang tersedia.";
    } elseif (!$tglValid($tanggal_mulai) || !$tglValid($tanggal_rencana_kembali)) {
        $error = "Format tanggal tidak valid.";
    } elseif ($tanggal_mulai < $hariIni) {
        $error = "Tanggal mulai tidak boleh sebelum hari ini.";
    } elseif ($tanggal_rencana_kembali < $tanggal_mulai) {
        $error = "Tanggal kembali tidak boleh sebelum tanggal mulai.";
    } else {
        [$suratNama, $uploadError] = simpan_surat_pengajuan($_FILES['surat_peminjaman'] ?? null);
        if ($uploadError !== null) {
            $error = $uploadError;
        } else {
            $transaksiDimulai = false;
            try {
                $conn->begin_transaction();
                $transaksiDimulai = true;

                $sql = "INSERT INTO pengajuan
                        (user_id, jenis_pengajuan, tanggal_pengajuan,
                         tanggal_mulai, tanggal_rencana_kembali,
                         status, surat_peminjaman)
                        VALUES (?, ?, CURRENT_DATE, ?, ?, 'menunggu', ?)";

                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "issss",
                    $user_id,
                    $jenis_pengajuan,
                    $tanggal_mulai,
                    $tanggal_rencana_kembali,
                    $suratNama
                );
                $stmt->execute();
                $pengajuan_id = (int) $conn->insert_id;
                $stmt->close();

                $sql_detail = "INSERT INTO detail_pengajuan
                               (pengajuan_id, barang_id, jumlah)
                               VALUES (?, ?, ?)";

                $stmt = $conn->prepare($sql_detail);
                $stmt->bind_param("iii", $pengajuan_id, $id_barang, $jumlah);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                header("Location: pengajuan_saya.php?pesan=" . urlencode("Pengajuan berhasil dikirim"));
                exit;
            } catch (Throwable $e) {
                if ($transaksiDimulai) {
                    $conn->rollback();
                }
                hapus_surat_pengajuan($suratNama);
                error_log('Gagal menyimpan pengajuan satu barang: ' . $e->getMessage());
                $error = "Gagal mengirim pengajuan. Silakan coba lagi.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Barang - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccd5e0;
            border-radius: 6px;
            font: inherit;
        }
        .form-submit {
            background: #0e192b;
            color: white;
            border: 0;
            padding: 11px 18px;
            border-radius: 7px;
            cursor: pointer;
        }
        .form-submit:hover {
            background: #b19264;
        }
        .back-link {
            margin-left: 12px;
            text-decoration: none;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/penyewa.css">
    <link rel="stylesheet" href="../assets/css/site-footer.css?v=20261205-footer-layout">
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body class="dashboard-body">

<div class="dashboard-layout">

    <?php $halaman = 'barang'; include '../includes/sidebar_penyewa.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-topbar">
            <h2>Form Pengajuan Barang</h2>
        </header>

        <section class="dashboard-content">
            <div class="content-card">

                <h3><?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></h3>

                <?php if ((int) ($barang['harga_sewa'] ?? 0) > 0): ?>
                    <p>
                        Harga sewa:
                        <strong><?= htmlspecialchars('Rp ' . number_format((int) $barang['harga_sewa'], 0, ',', '.'), ENT_QUOTES, 'UTF-8'); ?></strong>
                        per hari
                    </p>
                <?php endif; ?>

                <p>Stok tersedia: <?= (int) $barang['stok_tersedia']; ?></p>

                <?php if ($error !== ""): ?>
                    <p style="color:#c0392b;font-weight:bold;margin:12px 0;">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">

                    <div class="form-group">
                        <label for="jumlah">Jumlah Barang</label>
                        <input id="jumlah"
                               type="number"
                               name="jumlah"
                               min="1"
                               max="<?= (int) $barang['stok_tersedia']; ?>"
                               value="<?= htmlspecialchars((string) $jumlahDipilih, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_mulai">Tanggal Penggunaan</label>
                        <input id="tanggal_mulai"
                               type="date"
                               name="tanggal_mulai"
                               min="<?= date('Y-m-d'); ?>"
                               value="<?= htmlspecialchars((string) $tglMulaiDipilih, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_rencana_kembali">Tanggal Rencana Kembali</label>
                        <input id="tanggal_rencana_kembali"
                               type="date"
                               name="tanggal_rencana_kembali"
                               min="<?= date('Y-m-d'); ?>"
                               value="<?= htmlspecialchars((string) $tglKembaliDipilih, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="surat_peminjaman">Surat Resmi Penyewaan (PDF)</label>
                        <input id="surat_peminjaman"
                               type="file"
                               name="surat_peminjaman"
                               accept="application/pdf,.pdf"
                               required>
                        <small>Wajib diunggah. Format PDF, ukuran maksimal 5 MB.</small>
                    </div>

                    <button type="submit" class="form-submit">
                        Kirim Pengajuan
                    </button>

                    <a href="barang.php" class="back-link">Kembali</a>

                </form>
            </div>
        </section>

        <?php include '../includes/footer.php'; ?>

    </main>
</div>

</body>
</html>