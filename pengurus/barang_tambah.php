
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

$error = "";
$kategoriList = ['Alat Musik', 'Alat Teater', 'Lighting', 'Sound System'];
$nama = '';
$kategori = '';
$deskripsi = '';
$hargaInput = '';
$stokInput = '';
$kondisi = '';
$status = 'aktif';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_barang'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $stokInput = trim((string) ($_POST['stok_total'] ?? ''));
    $stok_total = filter_var($stokInput, FILTER_VALIDATE_INT);
    $hargaInput = trim((string) ($_POST['harga_sewa'] ?? ''));
    $harga_sewa = preg_match('/^\d+(?:\.\d{3})*$/', $hargaInput)
        ? filter_var(str_replace('.', '', $hargaInput), FILTER_VALIDATE_INT)
        : false;
    $kondisi = trim($_POST['kondisi'] ?? '');
    $status = trim($_POST['status_barang'] ?? '');

    if ($nama === "" || $kategori === "" || $kondisi === "") {
        $error = "Nama, kategori, dan kondisi wajib diisi.";
    } elseif (!in_array($kategori, $kategoriList, true)) {
        $error = "Kategori barang tidak valid.";
    } elseif ($stok_total === false || $stok_total < 0) {
        $error = "Stok harus berupa angka nol atau lebih.";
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
        $foto = $fotoBaru !== null ? 'uploads/barang/' . $fotoBaru : null;
        $sql = "INSERT INTO barang
                (nama_barang, kategori, deskripsi, harga_sewa,
                 stok_total, stok_tersedia, kondisi, status_barang, foto)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            if ($fotoBaru) {
                hapus_foto_barang($fotoBaru);
            }
            error_log('Gagal menyiapkan penambahan barang: ' . $conn->error);
            $error = "Gagal menyiapkan penambahan barang.";
        } else {
            $stmt->bind_param(
                "sssiiisss",
                $nama,
                $kategori,
                $deskripsi,
                $harga_sewa,
                $stok_total,
                $stok_total,
                $kondisi,
                $status,
                $foto
            );

            if ($stmt->execute()) {
                header("Location: barang.php?pesan=Barang berhasil ditambahkan");
                exit;
            } else {
                if ($fotoBaru) {
                    hapus_foto_barang($fotoBaru);
                }
                error_log('Gagal menambahkan barang: ' . $stmt->error);
                $error = "Gagal menambahkan barang.";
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
    <title>Tambah Barang - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-topbar .form-back-link { display:inline-flex; align-items:center; gap:7px; color:#8b6a36; font-size:13px; font-weight:700; text-decoration:none; white-space:nowrap; }
        .form-back-link:hover { color:#6f5227; }
        .form-back-link svg { width:17px; height:17px; }
        .product-form-card { padding:24px; }
        .product-form-title { margin:0 0 18px; color:#17243b; font-size:18px; }
        .form-error { margin:0 0 16px; padding:11px 13px; border-radius:9px; background:#feeeee; color:#a33c3c; font-size:13px; font-weight:600; }
        .product-form-layout { display:grid; grid-template-columns:minmax(0,1.8fr) minmax(270px,1fr); gap:22px; align-items:stretch; }
        .product-fields-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:15px 16px; align-content:start; }
        .product-fields-grid .form-group { min-width:0; margin:0; }
        .product-fields-grid .form-group-full { grid-column:1/-1; }
        .form-group label,.photo-field-label { display:block; margin-bottom:7px; color:#27364e; font-size:13px; font-weight:700; }
        .form-group input,.form-group textarea,.form-group select { width:100%; min-height:42px; padding:10px 12px; border:1px solid #d6dee8; border-radius:9px; background:#fff; color:#17243b; font:inherit; font-size:13px; }
        .form-group textarea { min-height:106px; resize:vertical; }
        .form-group input:focus,.form-group textarea:focus,.form-group select:focus { border-color:#b19264; outline:3px solid rgba(177,146,100,.16); }
        .currency-input { display:flex; min-height:42px; overflow:hidden; border:1px solid #d6dee8; border-radius:9px; background:#fff; }
        .currency-input:focus-within { border-color:#b19264; outline:3px solid rgba(177,146,100,.16); }
        .currency-prefix { display:flex; align-items:center; padding:0 12px; border-right:1px solid #e8e5dd; background:#f8f5ee; color:#8b6a36; font-size:13px; font-weight:700; }
        .currency-input input { min-width:0; flex:1; border:0; border-radius:0; outline:0; box-shadow:none; }
        .currency-input input:focus { border:0; outline:0; box-shadow:none; }
        .photo-panel { display:flex; flex-direction:column; min-width:0; }
        .photo-dropzone { position:relative; display:flex; flex:1; min-height:300px; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding:20px; overflow:hidden; border:2px dashed #c9ae7c; border-radius:14px; background:#fcfaf5; color:#27364e; text-align:center; cursor:pointer; transition:border-color .18s ease,background .18s ease,box-shadow .18s ease; }
        .photo-dropzone:hover,.photo-dropzone.is-dragging,.photo-dropzone:focus-within { border-color:#9c7e52; background:#f8f3e8; box-shadow:0 0 0 3px rgba(177,146,100,.12); }
        .photo-file { position:absolute; width:1px; height:1px; padding:0; overflow:hidden; opacity:0; }
        .photo-upload-prompt { display:flex; flex-direction:column; align-items:center; gap:9px; }
        .photo-upload-icon { display:grid; width:54px; height:54px; place-items:center; border-radius:50%; background:#f2e9d8; color:#8b6a36; }
        .photo-upload-icon svg { width:27px; height:27px; }
        .photo-upload-prompt strong { color:#27364e; font-size:14px; }
        .photo-upload-prompt small,.photo-filename { color:#7b8494; font-size:11px; }
        .photo-preview { width:100%; max-height:250px; border-radius:10px; object-fit:contain; }
        .photo-preview[hidden],.photo-upload-prompt[hidden],.photo-filename[hidden] { display:none; }
        .form-actions { display:flex; justify-content:flex-end; margin-top:20px; }
        .form-submit { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:42px; padding:10px 17px; border:0; border-radius:9px; background:#b19264; color:#fff; font:inherit; font-size:13px; font-weight:700; cursor:pointer; transition:background .18s ease,transform .18s ease; }
        .form-submit:hover { background:#9c7e52; transform:translateY(-1px); }
        .form-submit svg { width:17px; height:17px; }
        @media(max-width:900px) { .product-form-layout { grid-template-columns:minmax(0,1fr); } .photo-dropzone { min-height:230px; } }
        @media(max-width:600px) {
            .product-form-card { padding:18px; }
            .dashboard-topbar .form-back-link { white-space:normal; }
            .product-fields-grid { grid-template-columns:minmax(0,1fr); }
            .product-fields-grid .form-group-full { grid-column:auto; }
            .photo-dropzone { min-height:200px; }
        }
    </style>
<link rel="stylesheet" href="../assets/css/pengurus.css?v=20261205-product-form">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body class="dashboard-body">

<div class="dashboard-layout">
    <?php $halaman = 'barang'; include '../includes/sidebar_pengurus.php'; ?>

    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <h2>Tambah Barang</h2>
            <a href="barang.php" class="form-back-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
                Kembali ke Daftar Barang
            </a>
        </header>

        <section class="dashboard-content">
            <div class="content-card product-form-card">
                <h3 class="product-form-title">Form Barang Baru</h3>

                <?php if ($error !== ""): ?>
                    <p class="form-error">
                        <?= e($error); ?>
                    </p>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="product-form-layout">
                        <div class="product-fields-grid">
                            <div class="form-group">
                                <label for="nama_barang">Nama Barang</label>
                                <input id="nama_barang" type="text" name="nama_barang" value="<?= e($nama); ?>" placeholder="Contoh: Lampu Parled 54x3W" required>
                            </div>

                            <div class="form-group">
                                <label for="kategori">Kategori</label>
                                <select id="kategori" name="kategori" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($kategoriList as $pilihanKategori): ?>
                                        <option value="<?= e($pilihanKategori); ?>" <?= $kategori === $pilihanKategori ? 'selected' : ''; ?>>
                                            <?= e($pilihanKategori); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="deskripsi">Deskripsi</label>
                                <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tuliskan detail atau kondisi khusus barang"><?= e($deskripsi); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="harga_sewa">Tarif Sewa (Rp)</label>
                                <div class="currency-input">
                                    <span class="currency-prefix">Rp</span>
                                    <input id="harga_sewa" type="text" name="harga_sewa" inputmode="numeric" pattern="[0-9.]*" value="<?= e($hargaInput); ?>" placeholder="Contoh: 50.000" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="stok_total">Stok Total</label>
                                <input id="stok_total" type="number" name="stok_total" min="0" value="<?= e($stokInput); ?>" placeholder="Contoh: 10" required>
                            </div>

                            <div class="form-group">
                                <label for="kondisi">Kondisi Barang</label>
                                <select id="kondisi" name="kondisi" required>
                                    <option value="">Pilih Kondisi</option>
                                    <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $pilihanKondisi): ?>
                                        <option value="<?= e($pilihanKondisi); ?>" <?= $kondisi === $pilihanKondisi ? 'selected' : ''; ?>>
                                            <?= e($pilihanKondisi); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="status_barang">Status Barang</label>
                                <select id="status_barang" name="status_barang" required>
                                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="photo-panel">
                            <span class="photo-field-label">Foto Barang</span>
                            <label class="photo-dropzone" id="photo-dropzone" for="photo-input">
                                <input id="photo-input" class="photo-file" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" aria-label="Pilih foto barang">
                                <span class="photo-upload-prompt" id="photo-upload-prompt">
                                    <span class="photo-upload-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h3l2-2h6l2 2h3a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Z"/><circle cx="12" cy="13" r="3.5"/></svg>
                                    </span>
                                    <strong>Klik untuk unggah atau seret foto ke sini</strong>
                                    <small>JPG, PNG, WEBP - Maks. 2 MB</small>
                                </span>
                                <img class="photo-preview" id="photo-preview" alt="Pratinjau foto barang" hidden>
                                <span class="photo-filename" id="photo-filename" hidden></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="form-submit">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                            Simpan Barang
                        </button>
                    </div>
                </form>
            </div>
        </section>
        <?php include '../includes/footer_pengurus.php'; ?>
    </main>
</div>

<script>
(() => {
    const priceInput = document.getElementById('harga_sewa');
    const fileInput = document.getElementById('photo-input');
    const dropzone = document.getElementById('photo-dropzone');
    const preview = document.getElementById('photo-preview');
    const prompt = document.getElementById('photo-upload-prompt');
    const filename = document.getElementById('photo-filename');
    let previewUrl = null;

    function formatThousands(value) {
        const digits = value.replace(/\D/g, '');
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    priceInput.value = formatThousands(priceInput.value);
    priceInput.addEventListener('input', () => {
        priceInput.value = formatThousands(priceInput.value);
    });

    function showPreview(file) {
        if (!file) return;
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        prompt.hidden = true;
        filename.textContent = file.name;
        filename.hidden = false;
    }

    fileInput.addEventListener('change', () => showPreview(fileInput.files[0]));
    dropzone.addEventListener('dragover', (event) => {
        event.preventDefault();
        dropzone.classList.add('is-dragging');
    });
    dropzone.addEventListener('dragleave', (event) => {
        if (!dropzone.contains(event.relatedTarget)) {
            dropzone.classList.remove('is-dragging');
        }
    });
    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        dropzone.classList.remove('is-dragging');
        if (!event.dataTransfer.files.length) return;
        fileInput.files = event.dataTransfer.files;
        showPreview(fileInput.files[0]);
    });
})();
</script>

</body>
</html>
