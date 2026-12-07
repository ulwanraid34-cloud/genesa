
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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: barang.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM barang WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$barang = $stmt->get_result()->fetch_assoc();

if (!$barang) {
    header("Location: barang.php");
    exit;
}

$error = "";
$formNama = (string) $barang['nama_barang'];
$formKategori = (string) $barang['kategori'];
$formDeskripsi = (string) ($barang['deskripsi'] ?? '');
$formHargaSewa = (string) (int) ($barang['harga_sewa'] ?? 0);
$formStokTotal = (string) (int) $barang['stok_total'];
$formStokTersedia = (string) (int) $barang['stok_tersedia'];
$formKondisi = (string) $barang['kondisi'];
$formStatus = (string) $barang['status_barang'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formNama = trim($_POST['nama_barang'] ?? '');
    $formKategori = trim($_POST['kategori'] ?? '');
    $formDeskripsi = trim($_POST['deskripsi'] ?? '');
    $formStokTotal = trim((string) ($_POST['stok_total'] ?? ''));
    $formStokTersedia = trim((string) ($_POST['stok_tersedia'] ?? ''));
    $formHargaSewa = trim((string) ($_POST['harga_sewa'] ?? ''));
    $formKondisi = trim($_POST['kondisi'] ?? '');
    $formStatus = trim($_POST['status_barang'] ?? '');

    $nama = $formNama;
    $kategori = $formKategori;
    $deskripsi = $formDeskripsi;
    $stok_total = filter_var($formStokTotal, FILTER_VALIDATE_INT);
    $stok_tersedia = filter_var($formStokTersedia, FILTER_VALIDATE_INT);
    $harga_sewa = filter_var($formHargaSewa, FILTER_VALIDATE_INT);
    $kondisi = $formKondisi;
    $status = $formStatus;

    if ($nama === "" || $kategori === "" || $kondisi === "") {
        $error = "Nama, kategori, dan kondisi wajib diisi.";
    } elseif (
        $stok_total === false || $stok_tersedia === false ||
        $stok_total < 0 || $stok_tersedia < 0 ||
        $stok_tersedia > $stok_total
    ) {
        $error = "Pastikan stok tersedia tidak melebihi stok total.";
    } elseif ($harga_sewa === false || $harga_sewa < 0) {
        $error = "Harga sewa harus berupa angka nol atau lebih.";
    } elseif (!in_array($kondisi, ['Baik', 'Rusak Ringan', 'Rusak Berat'], true)) {
        $error = "Kondisi barang tidak valid.";
    } elseif (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $error = "Status barang tidak valid.";
    } else {
        [$fotoBaru, $errFoto] = simpan_foto_barang($_FILES['gambar'] ?? null);
        if ($errFoto) { $error = $errFoto; }
    }

    if ($error === "") {
        $fotoLama = $barang['foto'] ?? null;
        $foto = $fotoBaru !== null ? 'uploads/barang/' . $fotoBaru : $fotoLama;
        $stmt = $conn->prepare(
            "UPDATE barang SET
             nama_barang = ?, kategori = ?, deskripsi = ?, harga_sewa = ?, foto = ?,
             stok_total = ?, stok_tersedia = ?, kondisi = ?,
             status_barang = ?
             WHERE id = ?"
        );

        if (!$stmt) {
            if ($fotoBaru) {
                hapus_foto_barang($fotoBaru);
            }
            error_log('Gagal menyiapkan pembaruan barang: ' . $conn->error);
            $error = "Gagal menyiapkan pembaruan barang.";
        } else {
            $stmt->bind_param(
                "sssisiissi",
                $nama,
                $kategori,
                $deskripsi,
                $harga_sewa,
                $foto,
                $stok_total,
                $stok_tersedia,
                $kondisi,
                $status,
                $id
            );

            if ($stmt->execute()) {
                if ($fotoBaru) {
                    hapus_foto_barang($fotoLama);
                }
                header("Location: barang.php?pesan=" . urlencode("Barang berhasil diperbarui"));
                exit;
            } else {
                if ($fotoBaru) {
                    hapus_foto_barang($fotoBaru);
                }
                error_log('Gagal memperbarui barang: ' . $stmt->error);
                $error = "Gagal memperbarui barang.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .edit-page-heading { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: 16px; }
        .edit-page-back { color: #80633b; font-size: 13px; font-weight: 700; text-decoration: none; }
        .edit-page-back:hover { color: #5d4728; text-decoration: underline; }
        .edit-item-card { padding: 24px; }
        .edit-item-card > h3 { margin: 0 0 20px; color: #17243b; }
        .edit-error { margin: 0 0 18px; padding: 11px 14px; border: 1px solid #f4caca; border-radius: 9px; background: #fff1f1; color: #a33c3c; font-size: 13px; }
        .edit-item-grid { display: grid; grid-template-columns: minmax(0, 1.85fr) minmax(250px, 1fr); align-items: start; gap: 24px; }
        .edit-item-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .edit-field { min-width: 0; }
        .edit-field-full { grid-column: 1 / -1; }
        .edit-field label { display: block; margin-bottom: 7px; color: #334155; font-size: 12px; font-weight: 700; }
        .edit-field input, .edit-field textarea, .edit-field select {
            display: block; width: 100%; min-width: 0; padding: 10px 11px; border: 1px solid #d6dee8;
            border-radius: 8px; background: #fff; color: #17243b; font: inherit; font-size: 13px;
            transition: border-color .16s ease, box-shadow .16s ease;
        }
        .edit-field textarea { min-height: 92px; resize: vertical; }
        .edit-field input:focus, .edit-field textarea:focus, .edit-field select:focus {
            border-color: #b19264; outline: 0; box-shadow: 0 0 0 3px rgba(177,146,100,.18);
        }
        .edit-stock-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); grid-column: 1 / -1; gap: 12px; }
        .edit-stock-note { display: block; margin-top: 6px; color: #778195; font-size: 10px; line-height: 1.4; }
        .edit-stock-note.is-invalid { color: #a33c3c; }
        .edit-photo-panel { padding: 14px; border: 1px solid #e3e8ef; border-radius: 14px; background: #f8fafc; }
        .edit-photo-panel h4 { margin: 0 0 12px; color: #17243b; font-size: 14px; }
        .edit-photo-frame { display: grid; min-height: 250px; place-items: center; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 11px; background: #fff; }
        .edit-photo-preview { display: block; width: 100%; max-height: 320px; aspect-ratio: 4 / 3; object-fit: contain; }
        .edit-photo-input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; clip-path: inset(50%); }
        .edit-photo-change { display: flex; align-items: center; justify-content: center; width: 100%; margin-top: 12px; padding: 10px 12px; border: 1px solid #c9ae7c; border-radius: 9px; background: #fff; color: #80633b; font-size: 12px; font-weight: 800; cursor: pointer; }
        .edit-photo-change:hover, .edit-photo-change:focus-within { background: #f8f2e8; }
        .edit-photo-input:focus-visible + .edit-photo-change { outline: 3px solid rgba(177,146,100,.22); }
        .edit-photo-note { margin: 8px 0 0; color: #778195; font-size: 11px; line-height: 1.45; text-align: center; }
        .edit-form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 22px; padding-top: 16px; border-top: 1px solid #edf0f4; }
        .edit-cancel, .edit-save { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; padding: 9px 16px; border-radius: 8px; font: inherit; font-size: 12px; font-weight: 800; text-decoration: none; cursor: pointer; }
        .edit-cancel { border: 1px solid #cbd5e1; background: #fff; color: #475569; }
        .edit-cancel:hover { background: #f8fafc; }
        .edit-save { border: 1px solid #a38250; background: #b19264; color: #fff; }
        .edit-save:hover { border-color: #95764a; background: #95764a; }
        @media (max-width: 950px) {
            .edit-item-grid { grid-template-columns: minmax(0, 1.5fr) minmax(220px, 1fr); gap: 18px; }
        }
        @media (max-width: 760px) {
            .edit-item-grid { grid-template-columns: minmax(0, 1fr); }
            .edit-photo-panel { grid-row: 1; }
            .edit-photo-frame { min-height: 190px; }
        }
        @media (max-width: 520px) {
            .edit-page-heading { align-items: flex-start; flex-direction: column; gap: 8px; }
            .edit-item-card { padding: 18px; }
            .edit-item-fields { grid-template-columns: minmax(0, 1fr); }
            .edit-field-full, .edit-stock-grid { grid-column: 1; }
            .edit-stock-grid { grid-template-columns: minmax(0, 1fr); gap: 14px; }
            .edit-form-actions { flex-direction: column-reverse; }
            .edit-cancel, .edit-save { width: 100%; }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/pengurus.css?v=20261205-edit-item">
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body class="dashboard-body">

<div class="dashboard-layout">
    <?php $halaman = 'barang'; include '../includes/sidebar_pengurus.php'; ?>

    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="edit-page-heading">
                <h2>Edit Barang</h2>
                <a class="edit-page-back" href="barang.php">← Kembali ke Daftar Barang</a>
            </div>
        </header>

        <section class="dashboard-content">
            <div class="content-card edit-item-card">
                <h3>Ubah Informasi Barang</h3>

                <?php if ($error !== ""): ?>
                    <p class="edit-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <form id="edit-item-form" method="POST" enctype="multipart/form-data">
                    <div class="edit-item-grid">
                        <div class="edit-item-fields">
                            <div class="edit-field">
                                <label for="nama-barang">Nama Barang</label>
                                <input id="nama-barang" type="text" name="nama_barang"
                                       value="<?= htmlspecialchars($formNama, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="edit-field">
                                <label for="kategori-barang">Kategori</label>
                                <input id="kategori-barang" type="text" name="kategori"
                                       value="<?= htmlspecialchars($formKategori, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="edit-field edit-field-full">
                                <label for="deskripsi-barang">Deskripsi</label>
                                <textarea id="deskripsi-barang" name="deskripsi" rows="3"><?= htmlspecialchars($formDeskripsi, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <div class="edit-field">
                                <label for="harga-sewa">Tarif Sewa (Rp)</label>
                                <input id="harga-sewa" type="number" name="harga_sewa" min="0" step="1000"
                                       value="<?= htmlspecialchars($formHargaSewa, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="edit-field">
                                <label for="status-barang">Status Barang</label>
                                <select id="status-barang" name="status_barang">
                                    <option value="aktif" <?= $formStatus === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="nonaktif" <?= $formStatus === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                                </select>
                            </div>

                            <div class="edit-stock-grid">
                                <div class="edit-field">
                                    <label for="stok-total">Stok Total</label>
                                    <input id="stok-total" type="number" name="stok_total" min="0"
                                           value="<?= htmlspecialchars($formStokTotal, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                                <div class="edit-field">
                                    <label for="stok-tersedia">Stok Tersedia</label>
                                    <input id="stok-tersedia" type="number" name="stok_tersedia" min="0"
                                           max="<?= htmlspecialchars($formStokTotal, ENT_QUOTES, 'UTF-8'); ?>"
                                           value="<?= htmlspecialchars($formStokTersedia, ENT_QUOTES, 'UTF-8'); ?>" required>
                                    <small id="stok-tersedia-note" class="edit-stock-note">Tidak boleh melebihi Stok Total.</small>
                                </div>
                                <div class="edit-field">
                                    <label for="kondisi-barang">Kondisi</label>
                                    <select id="kondisi-barang" name="kondisi" required>
                            <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $k): ?>
                                <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?= $formKondisi === $k ? 'selected' : ''; ?>>
                                    <?= $k; ?>
                                </option>
                            <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <aside class="edit-photo-panel">
                            <h4>Foto Barang</h4>
                            <div class="edit-photo-frame">
                                <img id="edit-photo-preview" class="edit-photo-preview"
                                     src="<?= e(gambar_barang($barang, '../')); ?>"
                                     alt="Foto <?= htmlspecialchars($formNama, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <input id="edit-photo-input" class="edit-photo-input" type="file" name="gambar"
                                   accept="image/jpeg,image/png,image/webp">
                            <label class="edit-photo-change" for="edit-photo-input">📷 Ganti Foto Barang</label>
                            <p class="edit-photo-note">Kosongkan jika tidak ingin mengganti foto.</p>
                        </aside>
                    </div>

                    <div class="edit-form-actions">
                        <a class="edit-cancel" href="barang.php">Batal / Kembali</a>
                        <button type="submit" class="edit-save">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </section>
        <?php include '../includes/footer_pengurus.php'; ?>
    </main>
</div>

<script>
(() => {
    const form = document.getElementById('edit-item-form');
    const total = document.getElementById('stok-total');
    const available = document.getElementById('stok-tersedia');
    const stockNote = document.getElementById('stok-tersedia-note');
    const photoInput = document.getElementById('edit-photo-input');
    const photoPreview = document.getElementById('edit-photo-preview');
    let previewUrl = null;

    function validateAvailableStock() {
        const totalValue = Number(total.value);
        const availableValue = Number(available.value);
        const exceedsTotal = total.value !== '' && available.value !== '' && availableValue > totalValue;

        available.max = total.value;
        available.setCustomValidity(exceedsTotal ? 'Stok tersedia tidak boleh melebihi stok total.' : '');
        stockNote.classList.toggle('is-invalid', exceedsTotal);
        stockNote.textContent = exceedsTotal
            ? 'Stok tersedia tidak boleh melebihi Stok Total.'
            : 'Tidak boleh melebihi Stok Total.';
    }

    total.addEventListener('input', validateAvailableStock);
    available.addEventListener('input', validateAvailableStock);
    form.addEventListener('submit', validateAvailableStock);
    validateAvailableStock();

    photoInput.addEventListener('change', () => {
        const file = photoInput.files && photoInput.files[0];
        if (!file) {
            return;
        }
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
        previewUrl = URL.createObjectURL(file);
        photoPreview.src = previewUrl;
    });
})();
</script>
</body>
</html>
