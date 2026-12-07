<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth.php";
require_once "../includes/helper.php";

wajib_login("../login.php");

if (($_SESSION['role'] ?? '') !== 'penyewa') {
    header("Location: " . (($_SESSION['role'] ?? '') === 'pengurus' ? "../pengurus/dashboard.php" : "../login.php"));
    exit;
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$pilihan = [];
$barangDipilih = [];

function parsePilihanBarang($data): array
{
    if (!is_array($data)) {
        throw new DomainException("Pilih minimal satu barang.");
    }

    $pilihan = [];
    foreach ($data as $idMentah => $jumlahMentah) {
        $id = filter_var((string) $idMentah, FILTER_VALIDATE_INT);
        $jumlah = is_string($jumlahMentah)
            ? filter_var($jumlahMentah, FILTER_VALIDATE_INT)
            : false;

        if ($id === false || $id < 1 || $jumlah === false || $jumlah < 0) {
            throw new DomainException("Pilihan barang atau jumlah tidak valid.");
        }

        if ($jumlah > 0) {
            $pilihan[$id] = $jumlah;
        }
    }

    if (!$pilihan) {
        throw new DomainException("Pilih minimal satu barang dengan jumlah lebih dari 0.");
    }

    ksort($pilihan, SORT_NUMERIC);
    return $pilihan;
}

function ambilBarangTerpilih(mysqli $conn, array $pilihan, bool $kunciStok = false): array
{
    $sql = "SELECT id, nama_barang, stok_tersedia, harga_sewa
            FROM barang
            WHERE id = ? AND status_barang = 'aktif'
            LIMIT 1";
    if ($kunciStok) {
        $sql .= " FOR UPDATE";
    }

    $stmt = $conn->prepare($sql);
    $daftar = [];
    foreach ($pilihan as $id => $jumlah) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $barang = $stmt->get_result()->fetch_assoc();

        if (!$barang) {
            throw new DomainException("Salah satu barang sudah tidak aktif. Silakan pilih ulang dari katalog.");
        }
        if ($jumlah > (int) $barang['stok_tersedia']) {
            throw new DomainException("Jumlah {$barang['nama_barang']} melebihi stok tersedia.");
        }

        $barang['jumlah_dipilih'] = $jumlah;
        $daftar[] = $barang;
    }
    $stmt->close();

    return $daftar;
}

$tahap = isset($_POST['tahap']) && is_string($_POST['tahap']) ? $_POST['tahap'] : 'form';
$jenisPengajuan = 'penyewaan';
$tanggalMulai = isset($_POST['tanggal_mulai']) && is_string($_POST['tanggal_mulai'])
    ? $_POST['tanggal_mulai']
    : '';
$tanggalKembali = isset($_POST['tanggal_rencana_kembali']) && is_string($_POST['tanggal_rencana_kembali'])
    ? $_POST['tanggal_rencana_kembali']
    : '';
try {
    $pilihan = parsePilihanBarang($_POST['barang'] ?? null);
    $barangDipilih = ambilBarangTerpilih($conn, $pilihan);
} catch (DomainException $e) {
    $error = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tahap === 'kirim' && $error === '') {
    $tglValid = static function (string $tanggal): bool {
        $date = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $date && $date->format('Y-m-d') === $tanggal;
    };
    $hariIni = date('Y-m-d');

    if (!$tglValid($tanggalMulai) || !$tglValid($tanggalKembali)) {
        $error = "Format tanggal tidak valid.";
    } elseif ($tanggalMulai < $hariIni) {
        $error = "Tanggal mulai tidak boleh sebelum hari ini.";
    } elseif ($tanggalKembali < $tanggalMulai) {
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
                $barangDipilih = ambilBarangTerpilih($conn, $pilihan, true);

                $stmt = $conn->prepare(
                    "INSERT INTO pengajuan
                     (user_id, jenis_pengajuan, tanggal_pengajuan, tanggal_mulai,
                      tanggal_rencana_kembali, status, surat_peminjaman)
                     VALUES (?, ?, CURRENT_DATE, ?, ?, 'menunggu', ?)"
                );
                $stmt->bind_param(
                    "issss",
                    $userId,
                    $jenisPengajuan,
                    $tanggalMulai,
                    $tanggalKembali,
                    $suratNama
                );
                $stmt->execute();
                $pengajuanId = (int) $conn->insert_id;
                $stmt->close();

                $stmt = $conn->prepare(
                    "INSERT INTO detail_pengajuan (pengajuan_id, barang_id, jumlah)
                     VALUES (?, ?, ?)"
                );
                foreach ($barangDipilih as $barang) {
                    $barangId = (int) $barang['id'];
                    $jumlah = (int) $barang['jumlah_dipilih'];
                    $stmt->bind_param("iii", $pengajuanId, $barangId, $jumlah);
                    $stmt->execute();
                }
                $stmt->close();

                $conn->commit();
                header("Location: pengajuan_saya.php?pesan=" . urlencode("Pengajuan berhasil dikirim"));
                exit;
            } catch (DomainException $e) {
                if ($transaksiDimulai) {
                    $conn->rollback();
                }
                hapus_surat_pengajuan($suratNama);
                $error = $e->getMessage();
            } catch (Throwable $e) {
                if ($transaksiDimulai) {
                    $conn->rollback();
                }
                hapus_surat_pengajuan($suratNama);
                error_log('Gagal menyimpan pengajuan beberapa barang: ' . $e->getMessage());
                $error = "Gagal mengirim pengajuan. Silakan coba lagi.";
            }
        }
    }
}

$nama = $_SESSION['nama'] ?? 'Penyewa';
$totalTarif = 0;
$tarifBelumDiisi = false;
foreach ($barangDipilih as $barang) {
    $tarif = (int) $barang['harga_sewa'];
    if ($tarif <= 0) {
        $tarifBelumDiisi = true;
        continue;
    }
    $totalTarif += $tarif * (int) $barang['jumlah_dipilih'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Beberapa Barang - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/penyewa.css">
    <link rel="stylesheet" href="../assets/css/site-footer.css?v=20261205-footer-layout">
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <style>
        .pengajuan-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; align-items: start; }
        .pengajuan-layout.has-tarif { grid-template-columns: minmax(0, 1.5fr) minmax(280px, .8fr); }
        .pengajuan-form { max-width: none; }
        .tarif-panel { position: sticky; top: 24px; align-self: start; background: #fff; }
        .tarif-panel h3 { margin-bottom: 8px; color: #0e192b; }
        .warning-panel { display: flex; align-items: flex-start; gap: 10px; margin: 16px 0; padding: 14px 16px; border-left: 4px solid #ef4444; border-radius: 8px; background: #fef2f2; color: #991b1b; }
        .warning-panel-icon { flex: 0 0 auto; font-size: 18px; line-height: 1.4; }
        .warning-panel p { margin: 0; font-weight: 600; line-height: 1.55; }
        .pengajuan-intro, .tarif-panel-intro { font-size: 18px; line-height: 1.65; }
        .pengajuan-intro { margin: 8px 0 16px; color: #6b7385; }
        .tarif-panel-intro { margin-bottom: 18px; color: #6b7385; }
        .tarif-line { display: flex; justify-content: space-between; gap: 14px; padding: 14px 0; border-bottom: 1px solid #e6e3dc; }
        .tarif-line-info { display: flex; flex-direction: column; gap: 5px; }
        .tarif-line-info span { color: #6b7385; font-size: 16px; }
        .tarif-line-total { flex: 0 0 auto; color: #0e192b; text-align: right; }
        .tarif-total { display: flex; justify-content: space-between; gap: 12px; margin-top: 20px; padding-top: 16px; border-top: 2px solid #b19264; color: #0e192b; font-size: 17px; }
        .date-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .table-wrapper { overflow-x: auto; }
        .pilihan-table { width: 100%; min-width: 420px; border-collapse: collapse; margin: 18px 0 26px; }
        .pilihan-table th, .pilihan-table td { padding: 11px; border-bottom: 1px solid #e6e3dc; text-align: left; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 7px; font-weight: 600; }
        .form-group input:not([type="file"]), .form-group select, .form-group textarea {
            width: 100%; padding: 11px; border: 1px solid #ccd5e0; border-radius: 8px; font: inherit;
        }
        .form-submit { width: 100%; margin-top: 16px; padding: 14px 18px; border: 0; border-radius: 9px; background: #b19264; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .form-submit:hover { background: #95764a; }
        .error-message { margin: 12px 0; color: #c0392b; font-weight: 600; }
        .topbar-heading { display: flex; align-items: center; flex-wrap: wrap; gap: 16px; }
        .back-link { color: #8a6c3e; font-size: 14px; font-weight: 700; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .upload-dropzone { position: relative; display: flex; flex-direction: column; align-items: center; gap: 7px; padding: 22px 16px; border: 2px dashed #c9ae7c; border-radius: 12px; background: #fffcf6; color: #27364e; text-align: center; cursor: pointer; transition: background .2s, border-color .2s; }
        .upload-dropzone:hover, .upload-dropzone.is-dragging { border-color: #95764a; background: #f9f2e7; }
        .upload-dropzone:focus-within { outline: 3px solid rgba(177,146,100,.2); outline-offset: 2px; }
        .upload-icon { font-size: 27px; line-height: 1; }
        .upload-title { font-weight: 700; }
        .upload-help, .upload-filename { color: #6b7385; font-size: 13px; }
        .upload-filename { overflow-wrap: anywhere; }
        .upload-dropzone input[type="file"] { position: absolute; width: 1px; height: 1px; overflow: hidden; opacity: 0; }
        .tarif-empty { color: #6b7385; }
        @media (max-width: 1100px) {
            .pengajuan-layout.has-tarif { grid-template-columns: minmax(0, 1fr); }
            .tarif-panel { position: static; }
        }
        @media (max-width: 560px) {
            .date-fields { grid-template-columns: minmax(0, 1fr); gap: 0; }
            .topbar-heading { align-items: flex-start; flex-direction: column; gap: 6px; }
        }
    </style>
</head>
<body class="dashboard-body">
<div class="dashboard-layout">
    <?php $halaman = 'barang'; include '../includes/sidebar_penyewa.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="topbar-heading">
                <h2>Pengajuan Beberapa Barang</h2>
                <a href="barang.php" class="back-link">← Kembali ke katalog</a>
            </div>
            <div class="user-info">Penyewa: <strong><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></strong></div>
        </header>

        <section class="dashboard-content">
            <div class="pengajuan-layout <?= $barangDipilih ? 'has-tarif' : ''; ?>">
                <div class="content-card pengajuan-form">
                    <h3>Rincian Pengajuan</h3>
                    <p class="pengajuan-intro">Barang yang dipilih akan dikirim dalam satu pengajuan.</p>
                    <aside class="warning-panel" aria-label="Peringatan penggantian barang rusak">
                        <span class="warning-panel-icon" aria-hidden="true">⚠️</span>
                        <p>Barang yang kembali dalam keadaan rusak wajib diganti rugi sesuai harga asli barang tersebut (harga barang asli berbeda dengan harga sewa di web ini).</p>
                    </aside>

                    <?php if ($error !== ''): ?>
                        <p class="error-message"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>

                    <?php if ($barangDipilih): ?>
                        <div class="table-wrapper">
                            <table class="pilihan-table">
                                <thead>
                                    <tr>
                                        <th>Nama Barang</th>
                                        <th>Jumlah</th>
                                        <th>Stok saat ini</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($barangDipilih as $barang): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= (int) $barang['jumlah_dipilih']; ?></td>
                                            <td><?= (int) $barang['stok_tersedia']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <form id="pengajuan-form" method="post" action="" enctype="multipart/form-data">
                            <input type="hidden" name="tahap" value="kirim">
                            <?php foreach ($pilihan as $id => $jumlah): ?>
                                <input type="hidden" name="barang[<?= (int) $id; ?>]" value="<?= (int) $jumlah; ?>">
                            <?php endforeach; ?>

                            <div class="date-fields">
                                <div class="form-group">
                                    <label for="tanggal_mulai">Tanggal Penggunaan</label>
                                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" min="<?= date('Y-m-d'); ?>" value="<?= htmlspecialchars($tanggalMulai, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="tanggal_rencana_kembali">Tanggal Rencana Kembali</label>
                                    <input id="tanggal_rencana_kembali" type="date" name="tanggal_rencana_kembali" min="<?= date('Y-m-d'); ?>" value="<?= htmlspecialchars($tanggalKembali, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="surat_peminjaman">Surat Resmi Penyewaan (PDF)</label>
                                <label class="upload-dropzone" for="surat_peminjaman">
                                    <span class="upload-icon" aria-hidden="true">📄</span>
                                    <span class="upload-title">Klik untuk mengunggah Surat Resmi Penyewaan (PDF)</span>
                                    <span class="upload-help">Maksimal ukuran file 5 MB</span>
                                    <span class="upload-filename" id="surat-nama-file">Belum ada file dipilih</span>
                                    <input id="surat_peminjaman" type="file" name="surat_peminjaman" accept="application/pdf,.pdf" aria-describedby="surat-pdf-info" required>
                                </label>
                                <small id="surat-pdf-info">Wajib diunggah dalam format PDF.</small>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="tarif-empty">Belum ada barang dipilih untuk pengajuan.</p>
                    <?php endif; ?>
                </div>

                <?php if ($barangDipilih): ?>
                    <aside class="content-card tarif-panel" aria-labelledby="tarif-heading">
                        <h3 id="tarif-heading">Rincian Tarif</h3>
                        <p class="tarif-panel-intro">Subtotal dihitung berdasarkan jumlah barang yang dipilih.</p>
                        <?php foreach ($barangDipilih as $barang): ?>
                            <?php $tarifBarang = (int) $barang['harga_sewa']; ?>
                            <div class="tarif-line">
                                <div class="tarif-line-info">
                                    <strong><?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span data-tarif-detail
                                          data-jumlah="<?= (int) $barang['jumlah_dipilih']; ?>"
                                          data-harga="<?= $tarifBarang; ?>">
                                        <?php if ($tarifBarang <= 0): ?>
                                            Hubungi pengurus
                                        <?php else: ?>
                                            <?= (int) $barang['jumlah_dipilih']; ?> unit × <?= e(rupiah($tarifBarang)); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <strong class="tarif-line-total" data-subtotal>
                                    <?= $tarifBarang <= 0
                                        ? 'Hubungi pengurus'
                                        : e(rupiah($tarifBarang * (int) $barang['jumlah_dipilih'])); ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>
                        <p class="tarif-total">
                            <span>Total Tarif</span>
                            <strong id="total-tarif">
                                <?= $tarifBelumDiisi ? 'Hubungi pengurus' : e(rupiah($totalTarif)); ?>
                            </strong>
                        </p>
                        <button type="submit" form="pengajuan-form" class="form-submit">Kirim Pengajuan →</button>
                    </aside>
                <?php endif; ?>
            </div>
        </section>
        <?php include '../includes/footer.php'; ?>
    </main>
</div>
<script>
(() => {
    const tanggalMulai = document.getElementById('tanggal_mulai');
    const tanggalKembali = document.getElementById('tanggal_rencana_kembali');
    const totalTarif = document.getElementById('total-tarif');
    const barisTarif = document.querySelectorAll('[data-tarif-detail]');
    const fileInput = document.getElementById('surat_peminjaman');
    const namaFile = document.getElementById('surat-nama-file');
    const dropzone = fileInput ? fileInput.closest('.upload-dropzone') : null;

    function formatRupiah(angka) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
    }

    function perbaruiTarif() {
        if (!totalTarif) {
            return;
        }

        let total = 0;
        let tarifBelumTersedia = false;

        barisTarif.forEach((detail) => {
            const jumlah = Number(detail.dataset.jumlah);
            const harga = Number(detail.dataset.harga);
            const subtotal = detail.parentElement.nextElementSibling;

            if (harga <= 0) {
                detail.textContent = 'Tarif belum tersedia';
                subtotal.textContent = 'Hubungi pengurus';
                tarifBelumTersedia = true;
                return;
            }

            detail.textContent = jumlah + ' unit × ' + formatRupiah(harga);
            subtotal.textContent = formatRupiah(jumlah * harga);
            total += jumlah * harga;
        });

        totalTarif.textContent = tarifBelumTersedia ? 'Hubungi pengurus' : formatRupiah(total);
    }

    if (tanggalMulai && tanggalKembali) {
        const perbaruiBatasTanggalKembali = () => {
            tanggalKembali.min = tanggalMulai.value || tanggalMulai.min;
        };
        tanggalMulai.addEventListener('change', perbaruiBatasTanggalKembali);
        perbaruiBatasTanggalKembali();
    }
    perbaruiTarif();

    if (fileInput && namaFile) {
        fileInput.addEventListener('change', () => {
            namaFile.textContent = fileInput.files.length ? fileInput.files[0].name : 'Belum ada file dipilih';
        });
    }

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer.files.length) {
                fileInput.files = event.dataTransfer.files;
                fileInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }
})();
</script>
</body>
</html>
