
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

$query = mysqli_query($conn, "SELECT * FROM barang ORDER BY id DESC");
if ($query === false) {
    error_log('Gagal memuat daftar barang: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Daftar barang gagal dimuat. Silakan coba kembali nanti.');
}

$barangList = [];
$kategoriList = [];
while ($barang = mysqli_fetch_assoc($query)) {
    $barangList[] = $barang;
    $kategoriList[(string) $barang['kategori']] = true;
}
$kategoriList = array_keys($kategoriList);
sort($kategoriList, SORT_NATURAL | SORT_FLAG_CASE);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Barang - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .inventory-header { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; margin-bottom:22px; }
        .inventory-header h3 { margin:0 0 6px; color:#0e192b; font-size:19px; }
        .inventory-header p { color:#6b7385; font-size:13px; }
        .inventory-message { margin:0 0 14px; padding:10px 12px; border-radius:9px; background:#e5f8ed; color:#198754; font-size:13px; }
        .inventory-add-button { display:inline-flex; align-items:center; gap:8px; flex:0 0 auto; padding:10px 15px; border-radius:10px; background:#b19264; color:#fff; font-size:13px; font-weight:700; text-decoration:none; transition:background .18s ease,transform .18s ease; }
        .inventory-add-button:hover { background:#9c7e52; transform:translateY(-1px); }
        .inventory-add-button svg { width:17px; height:17px; }
        .inventory-toolbar { display:flex; align-items:center; flex-wrap:wrap; gap:12px; margin:0 0 24px; }
        .inventory-category-pill { min-height:38px; padding:8px 15px; border:1px solid #e3ded4; border-radius:999px; background:#fff; color:#596276; font:inherit; font-size:13px; font-weight:700; cursor:pointer; transition:color .18s ease,background .18s ease,border-color .18s ease; }
        .inventory-category-pill:hover,.inventory-category-pill.is-active { border-color:#b19264; background:#b19264; color:#fff; }
        .inventory-category-pill:focus-visible { outline:3px solid rgba(177,146,100,.25); outline-offset:2px; }
        .inventory-table-wrap { overflow-x:auto; border:1px solid #ece8dc; border-radius:12px; }
        .inventory-table { width:100%; min-width:920px; border-collapse:collapse; font-size:13px; }
        .inventory-table th,.inventory-table td { padding:12px 11px; border-bottom:1px solid #ece8dc; text-align:left; vertical-align:middle; }
        .inventory-table th { background:#f4eddc; color:#0e192b; font-size:12px; font-weight:700; white-space:nowrap; }
        .inventory-table td { color:#4b5365; }
        .inventory-table tbody tr { transition:background-color .15s ease; }
        .inventory-table tbody tr:hover { background:#f8fafc; }
        .inventory-table tbody tr:last-child td { border-bottom:0; }
        .product-cell { display:flex; align-items:center; gap:10px; min-width:180px; color:#17243b; font-weight:700; }
        .product-thumb { width:40px; height:40px; flex:0 0 40px; border:1px solid #ece8dc; border-radius:8px; background:#f8fafc; object-fit:cover; }
        .category-badge,.condition-badge,.item-status-badge { display:inline-flex; align-items:center; gap:6px; padding:5px 9px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .category-lighting { background:#f3e8ff; color:#7e22ce; }
        .category-music { background:#e8f0fc; color:#315b91; }
        .category-theater { background:#e9f2ff; color:#285c91; }
        .category-sound { background:#e5f6f5; color:#16746e; }
        .category-default { background:#f1f5f9; color:#475569; }
        .condition-badge::before,.item-status-badge::before { width:6px; height:6px; border-radius:50%; background:currentColor; content:""; }
        .condition-good,.item-active { background:#e0f7e9; color:#198754; }
        .condition-light-damage { background:#fff2d6; color:#a36b00; }
        .condition-heavy-damage,.item-inactive { background:#fee5e5; color:#c0392b; }
        .condition-neutral { background:#f1f5f9; color:#475569; }
        .stock-value { color:#17243b; font-weight:800; }
        .stock-empty { color:#c0392b; }
        .inventory-actions { display:flex; align-items:center; gap:6px; }
        .inventory-actions form { margin:0; }
        .icon-action { display:inline-grid; width:32px; height:32px; padding:0; place-items:center; border:1px solid transparent; border-radius:9px; font:inherit; text-decoration:none; cursor:pointer; transition:background .15s ease,transform .15s ease; }
        .icon-action:hover { transform:translateY(-1px); }
        .icon-action svg { width:16px; height:16px; }
        .edit-action { background:#edf3ff; color:#315b91; }
        .edit-action:hover { background:#dce8ff; }
        .delete-action { background:#fff0ef; color:#b8403b; }
        .delete-action:hover { background:#fee0de; }
        .icon-action.delete-action { appearance:none; }
        .screen-reader-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .inventory-empty { padding:24px!important; color:#64748b!important; text-align:center!important; }
        @media(max-width:600px) {
            .inventory-header { flex-direction:column; }
            .inventory-add-button { align-self:flex-start; }
            .inventory-category-pill { min-height:36px; padding:7px 12px; }
        }
    </style>
<link rel="stylesheet" href="../assets/css/pengurus.css?v=20261204-admin-footer">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body class="dashboard-body">

<div class="dashboard-layout">
    <?php $halaman = 'barang'; include '../includes/sidebar_pengurus.php'; ?>

    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <h2>Kelola Barang</h2>
            <div class="user-info">
                Pengurus: <strong><?= htmlspecialchars($_SESSION['nama']); ?></strong>
            </div>
        </header>

        <section class="dashboard-content">
            <div class="content-card">
                <div class="inventory-header">
                    <div>
                        <h3>Daftar Barang UKM GENESA</h3>
                        <p>Kelola informasi dan stok barang yang tersedia.</p>
                    </div>
                    <a href="barang_tambah.php" class="inventory-add-button">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Barang
                    </a>
                </div>

                <?php if (isset($_GET['pesan'])): ?>
                    <p class="inventory-message">
                        <?= e($_GET['pesan']); ?>
                    </p>
                <?php endif; ?>

                <nav class="inventory-toolbar" aria-label="Filter kategori barang">
                    <button class="inventory-category-pill is-active" type="button" data-category-filter="" aria-pressed="true">Semua</button>
                        <?php foreach ($kategoriList as $kategori): ?>
                            <button class="inventory-category-pill" type="button"
                                    data-category-filter="<?= e($kategori); ?>" aria-pressed="false">
                                <?= e($kategori); ?>
                            </button>
                        <?php endforeach; ?>
                </nav>

                <div class="inventory-table-wrap">
                    <table class="inventory-table" id="inventory-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok Total</th>
                                <th>Stok Tersedia</th>
                                <th>Kondisi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($barangList as $index => $barang): ?>
                            <?php
                            $namaKategori = strtolower((string) $barang['kategori']);
                            if (strpos($namaKategori, 'lighting') !== false) {
                                $kelasKategori = 'category-lighting';
                            } elseif (strpos($namaKategori, 'musik') !== false) {
                                $kelasKategori = 'category-music';
                            } elseif (strpos($namaKategori, 'teater') !== false) {
                                $kelasKategori = 'category-theater';
                            } elseif (strpos($namaKategori, 'sound') !== false) {
                                $kelasKategori = 'category-sound';
                            } else {
                                $kelasKategori = 'category-default';
                            }
                            $kelasKondisi = [
                                'Baik' => 'condition-good',
                                'Rusak Ringan' => 'condition-light-damage',
                                'Rusak Berat' => 'condition-heavy-damage',
                            ][$barang['kondisi']] ?? 'condition-neutral';
                            $kelasStatus = $barang['status_barang'] === 'aktif' ? 'item-active' : 'item-inactive';
                            $jumlahStok = (int) $barang['stok_tersedia'];
                            ?>
                                <tr data-category="<?= e($barang['kategori']); ?>">
                                    <td class="inventory-row-number"><?= $index + 1; ?></td>
                                    <td>
                                        <div class="product-cell">
                                            <img class="product-thumb" src="<?= e(gambar_barang($barang, '../')); ?>" alt="" loading="lazy">
                                            <span><?= e($barang['nama_barang']); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="category-badge <?= $kelasKategori; ?>"><?= e($barang['kategori']); ?></span></td>
                                    <td><?= (int) $barang['stok_total']; ?></td>
                                    <td><strong class="stock-value <?= $jumlahStok === 0 ? 'stock-empty' : ''; ?>"><?= $jumlahStok; ?></strong></td>
                                    <td><span class="condition-badge <?= $kelasKondisi; ?>"><?= e($barang['kondisi']); ?></span></td>
                                    <td><span class="item-status-badge <?= $kelasStatus; ?>"><?= e(ucfirst($barang['status_barang'])); ?></span></td>
                                    <td>
                                        <div class="inventory-actions">
                                            <a class="icon-action edit-action"
                                               href="barang_edit.php?id=<?= (int) $barang['id']; ?>"
                                               title="Edit <?= e($barang['nama_barang']); ?>"
                                               aria-label="Edit <?= e($barang['nama_barang']); ?>">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"/></svg>
                                                <span class="screen-reader-only">Edit</span>
                                            </a>
                                            <form action="barang_hapus.php" method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus barang ini?');">
                                                <input type="hidden" name="id" value="<?= (int) $barang['id']; ?>">
                                                <button type="submit" class="icon-action delete-action"
                                                        title="Hapus <?= e($barang['nama_barang']); ?>"
                                                        aria-label="Hapus <?= e($barang['nama_barang']); ?>">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                                    <span class="screen-reader-only">Hapus</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                        <?php endforeach; ?>
                            <tr class="inventory-no-results" <?= $barangList ? 'hidden' : ''; ?>>
                                <td colspan="8" class="inventory-empty">
                                    <?= $barangList ? 'Tidak ada barang yang sesuai dengan filter.' : 'Belum ada data barang.'; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <?php include '../includes/footer_pengurus.php'; ?>
    </main>
</div>

<script>
(() => {
    const table = document.getElementById('inventory-table');
    const rows = Array.from(table.querySelectorAll('tbody tr[data-category]'));
    const noResults = table.querySelector('.inventory-no-results');
    const categoryButtons = Array.from(document.querySelectorAll('[data-category-filter]'));
    let activeCategory = '';

    function renderRows() {
        const filteredRows = rows.filter((row) =>
            !activeCategory || row.dataset.category === activeCategory
        );

        rows.forEach((row) => { row.hidden = true; });
        filteredRows.forEach((row, index) => {
            row.hidden = false;
            row.querySelector('.inventory-row-number').textContent = String(index + 1);
        });
        noResults.hidden = filteredRows.length > 0;
    }

    categoryButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeCategory = button.dataset.categoryFilter;
            categoryButtons.forEach((item) => {
                const isActive = item === button;
                item.classList.toggle('is-active', isActive);
                item.setAttribute('aria-pressed', String(isActive));
            });
            renderRows();
        });
    });

    renderRows();
})();
</script>

</body>
</html>
