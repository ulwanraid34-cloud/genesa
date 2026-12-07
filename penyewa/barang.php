
<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/helper.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] !== 'penyewa') {
    header("Location: ../pengurus/dashboard.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$query = mysqli_query($conn,
    "SELECT * FROM barang
     WHERE status_barang = 'aktif'
     ORDER BY kategori ASC, nama_barang ASC"
);

if (!$query) {
    die("Gagal mengambil data barang: " . mysqli_error($conn));
}

$barangPerKategori = [];
while ($barang = mysqli_fetch_assoc($query)) {
    $barangPerKategori[$barang['kategori']][] = $barang;
}

$kategoriDipilih = '';
if (isset($_GET['kategori']) && is_string($_GET['kategori'])) {
    $kategoriDiminta = trim($_GET['kategori']);
    if ($kategoriDiminta !== '' && isset($barangPerKategori[$kategoriDiminta])) {
        $kategoriDipilih = $kategoriDiminta;
    }
}

$nama = $_SESSION['nama'] ?? 'Penyewa';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Katalog Barang - UKM GENESA</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Plus Jakarta Sans", "Segoe UI", Arial, sans-serif;
    background: #f4f2ec;
    color: #121936;
}

.dashboard-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 270px;
    background: #0e192b;
    color: white;
    padding: 30px 18px;
    position: fixed;
    height: 100vh;
}

.sidebar-brand {
    text-align: center;
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 65px;
}

.sidebar-menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 17px 22px;
    margin-bottom: 8px;
    border-radius: 35px;
    font-size: 15px;
    transition: .2s;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: #b19264;
    color: #fff;
}

.sidebar-menu a span {
    margin-right: 12px;
}

.logout-link {
    margin-top: 35px;
}

/* MAIN */
.dashboard-main {
    margin-left: 270px;
    width: calc(100% - 270px);
    padding: 25px 35px;
}

.dashboard-topbar {
    background: white;
    padding: 25px 30px;
    border-radius: 0 0 28px 28px;
    margin: -25px -35px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.dashboard-topbar h2 {
    font-size: 26px;
}

.user-info {
    color: #6b7385;
}

.user-info strong {
    color: #0e192b;
}

/* CONTENT */
.dashboard-content {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.catalog-toolbar {
    display: grid;
    grid-template-columns: minmax(240px, .8fr) minmax(0, 2fr);
    align-items: center;
    gap: 16px;
    padding: 20px 22px;
    border: 1px solid #e8e4dc;
    border-radius: 18px;
    background: #fff;
}

.catalog-search {
    position: relative;
}

.catalog-search svg {
    position: absolute;
    top: 50%;
    left: 14px;
    width: 18px;
    height: 18px;
    color: #7b8494;
    transform: translateY(-50%);
    pointer-events: none;
}

.catalog-search input {
    width: 100%;
    min-height: 44px;
    padding: 10px 14px 10px 42px;
    border: 1px solid #d8d5cd;
    border-radius: 11px;
    background: #fff;
    color: #121936;
    font: inherit;
    font-size: 14px;
}

.catalog-search input:focus {
    border-color: #b19264;
    outline: 3px solid rgba(177, 146, 100, .15);
}

.category-pills {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
}

.category-pill {
    min-height: 38px;
    padding: 8px 15px;
    border: 1px solid #e3ded4;
    border-radius: 999px;
    background: #fff;
    color: #596276;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: color .18s ease, background .18s ease, border-color .18s ease;
}

.category-pill:hover,
.category-pill.is-active {
    border-color: #b19264;
    background: #b19264;
    color: #fff;
}

.catalog-empty {
    display: none;
    padding: 28px;
    border: 1px dashed #d8d5cd;
    border-radius: 14px;
    background: #fff;
    color: #6b7385;
    text-align: center;
}

.jumlah-pilih {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin: 8px 0 0;
    color: #121936;
    font-size: 12px;
    font-weight: 600;
}

.jumlah-kontrol {
    display: flex;
    align-items: center;
    gap: 3px;
    flex: 0 0 auto;
}

.jumlah-kontrol button,
.jumlah-kontrol input {
    height: 32px;
    border: 1.5px solid #121936;
    border-radius: 8px;
    background: #fff;
    font: inherit;
    font-size: 14px;
    font-weight: 700;
}

.jumlah-kontrol button {
    width: 26px;
    padding: 0;
    color: #121936;
    font-size: 18px;
    font-weight: 900;
    cursor: pointer;
}

.jumlah-kontrol button:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.jumlah-kontrol input {
    width: 38px;
    padding: 4px 2px;
    color: #ff0000;
    color-scheme: light;
    text-align: center;
    appearance: textfield;
    box-shadow: 0 0 0 1px rgba(18, 25, 54, .12);
}

.jumlah-kontrol input::-webkit-inner-spin-button,
.jumlah-kontrol input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    appearance: none;
    margin: 0;
}

.bulk-submit {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding: 20px 24px;
    background: white;
    border-radius: 20px;
}

.bulk-submit p {
    color: #6b7385;
}

.bulk-submit button {
    padding: 13px 20px;
    border: 0;
    border-radius: 11px;
    background: #0e192b;
    color: white;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}

.bulk-submit button:hover {
    background: #b19264;
}

.pilih-barang-form {
    display: flex;
    flex-direction: column;
    gap: 40px;
}

/* BARANG GRID */
.kategori-section {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.kategori-heading {
    color: #17243b;
    font-size: 21px;
    font-weight: 800;
    line-height: 1.3;
}

.barang-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 18px;
}

.barang-item {
    min-width: 0;
    background: white;
    padding: 16px;
    border: 1px solid #ece9e2;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(14,25,43,.04);
    transition: transform .2s, box-shadow .2s;
    display: flex;
    flex-direction: column;
}

.barang-item[hidden],
.kategori-section[hidden] {
    display: none !important;
}

.barang-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(14,25,43,.10);
}

.barang-foto { aspect-ratio: 1 / 1; display: flex; align-items: center; justify-content: center; padding: 8px; background: #f8f8f6; border-radius: 18px; overflow: hidden; margin-bottom: 18px; }
.barang-foto img { width: auto; height: auto; max-width: 100%; max-height: 100%; object-fit: contain; display: block; border: 6px solid #806541; border-radius: 16px; }
.barang-item h3 {
    color: #17243b;
    font-size: 16px;
    line-height: 1.35;
    margin-bottom: 8px;
}
.harga-sewa { display:flex; align-items:baseline; gap:4px; font-weight:800; font-size:17px !important; color:#121936 !important; margin-bottom:9px !important; }
.harga-sewa .mata-uang { color: #f0202f; }
.harga-sewa .nilai-harga { color: #121936; }
.harga-sewa small { font-weight:600; color:#6b7385; font-size:12px; }
.barang-icon {
    width: 55px;
    height: 55px;
    border-radius: 17px;
    background: #f4eddc;
    color: #0e192b;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 27px;
    margin-bottom: 20px;
}

.barang-item p {
    color: #6b7385;
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 9px;
}

.barang-item p.barang-meta {
    display: -webkit-box;
    min-height: 39px;
    overflow: hidden;
    color: #6b7385;
    font-size: 12px;
    line-height: 1.6;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.condition-badge {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0 0 10px;
    padding: 5px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}

.condition-badge::before {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
    content: "";
}

.condition-badge-good {
    background: #e8f5ed;
    color: #26734d;
}

.condition-badge-warning {
    background: #fff2dd;
    color: #9c671c;
}

.stok-label {
    margin-top: auto;
    font-weight: 700;
    font-size: 13px;
    color: #0e192b !important;
}

.stok-habis {
    display: inline-block;
    color: #c0392b;
    background: #fee9e7;
    padding: 7px 10px;
    border-radius: 8px;
    margin-top: 8px;
    font-size: 11px;
    font-weight: bold;
}

.selection-summary {
    position: fixed;
    z-index: 1000;
    right: 0;
    bottom: 0;
    left: 290px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 14px 28px;
    border-top: 1px solid #e5dfd4;
    background: rgba(255,255,255,.97);
    box-shadow: 0 -8px 26px rgba(14,25,43,.12);
    backdrop-filter: blur(12px);
}

body.has-selection .pilih-barang-form {
    padding-bottom: 115px;
}

.selection-summary[hidden] {
    display: none;
}

.selection-summary-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.selection-summary-count {
    color: #17243b;
    font-size: 15px;
    font-weight: 800;
}

.selection-summary-total {
    color: #6b7385;
    font-size: 13px;
}

.selection-summary-note {
    color: #9c671c;
    font-size: 11px;
}

.selection-summary button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    flex: 0 0 auto;
    padding: 11px 18px;
    border: 0;
    border-radius: 11px;
    background: #b19264;
    color: #fff;
    font: inherit;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: background .18s, transform .18s;
}

.selection-summary button:hover {
    background: #95764a;
    transform: translateY(-1px);
}

.selection-summary button svg {
    width: 17px;
    height: 17px;
}

.dashboard-button {
    display: block;
    text-align: center;
    padding: 13px 18px;
    background: #0e192b;
    color: white;
    text-decoration: none;
    border-radius: 12px;
    font-weight: bold;
    margin-top: auto;
    transition: .2s;
}

.dashboard-button:hover {
    background: #b19264;
}

.empty-box {
    background: white;
    padding: 45px;
    border-radius: 25px;
    text-align: center;
    color: #6b7385;
    line-height: 1.8;
}

/* RESPONSIVE */
@media(max-width: 950px) {
    .catalog-toolbar {
        grid-template-columns: minmax(0, 1fr);
    }

    .barang-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 700px) {
    .dashboard-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .sidebar-brand {
        margin-bottom: 25px;
    }

    .dashboard-main {
        width: 100%;
        margin: 0;
        padding: 20px;
    }

    .dashboard-topbar {
        margin: 0 0 20px;
        border-radius: 18px;
        flex-direction: column;
        align-items: flex-start;
    }

    .barang-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .selection-summary {
        left: 0;
        padding: 12px 16px;
    }

    .selection-summary button {
        min-height: 42px;
        padding: 10px 13px;
        font-size: 12px;
    }
}

@media(max-width: 460px) {
    .barang-grid {
        grid-template-columns: 1fr;
    }

    .selection-summary {
        align-items: stretch;
        flex-direction: column;
        gap: 10px;
    }

    .selection-summary button {
        width: 100%;
    }
}
</style>
<link rel="stylesheet" href="../assets/css/penyewa.css">
<link rel="stylesheet" href="../assets/css/site-footer.css?v=20261205-footer-layout">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>

<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <?php $halaman = 'barang'; include '../includes/sidebar_penyewa.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <h2>Katalog Barang</h2>

            <div class="user-info">
                Penyewa:
                <strong><?= htmlspecialchars($nama); ?></strong>
            </div>

        </header>

        <section class="dashboard-content">

            <div class="catalog-toolbar">
                <label class="catalog-search" for="barang-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    <input id="barang-search" type="search" placeholder="Cari nama alat atau perlengkapan..." autocomplete="off">
                </label>

                <nav class="category-pills" aria-label="Filter kategori barang">
                    <button class="category-pill <?= $kategoriDipilih === '' ? 'is-active' : ''; ?>" type="button" data-category-filter="">Semua</button>
                    <?php foreach (array_keys($barangPerKategori) as $kategori): ?>
                        <button
                            class="category-pill <?= $kategoriDipilih === $kategori ? 'is-active' : ''; ?>"
                            type="button"
                            data-category-filter="<?= e($kategori); ?>"
                        ><?= e($kategori); ?></button>
                    <?php endforeach; ?>
                </nav>
            </div>

            <!-- DAFTAR BARANG -->
            <?php if (!empty($barangPerKategori)): ?>

                <form class="pilih-barang-form" method="post" action="pengajuan_banyak.php">
                    <p class="catalog-empty" id="catalog-empty" role="status">Tidak ada barang yang cocok dengan pencarian atau kategori ini.</p>
                <?php foreach ($barangPerKategori as $kategori => $daftarBarang): ?>
                    <section class="kategori-section" data-category="<?= e($kategori); ?>">
                        <h3 class="kategori-heading"><?= e($kategori); ?></h3>
                        <div class="barang-grid">

                            <?php foreach ($daftarBarang as $barang): ?>
                                <?php
                                    $stokTersedia = (int) $barang['stok_tersedia'];
                                    $hargaBarang = (int) ($barang['harga_sewa'] ?? 0);
                                    $kondisiBarang = (string) ($barang['kondisi'] ?? '');
                                    $kataKunciBarang = $barang['nama_barang'] . ' ' . $kategori . ' ' . ($barang['deskripsi'] ?? '');
                                ?>
                                <article
                                    class="barang-item <?= $stokTersedia > 0 ? '' : 'stok-kosong'; ?>"
                                    data-search="<?= e($kataKunciBarang); ?>"
                                    data-price="<?= $hargaBarang; ?>"
                                >
                                    <div class="barang-foto">
                                        <img src="<?= e(gambar_barang($barang, '../')); ?>" alt="<?= e($barang['nama_barang']); ?>" loading="lazy">
                                    </div>

                                    <h3><?= e($barang['nama_barang']); ?></h3>

                                    <p class="harga-sewa">
                                        <?php if ($hargaBarang > 0): ?>
                                            <span class="mata-uang">Rp</span>
                                            <span class="nilai-harga"><?= e(number_format($hargaBarang, 0, ',', '.')); ?></span>
                                        <?php else: ?>
                                            <small>Harga: hubungi pengurus</small>
                                        <?php endif; ?>
                                    </p>

                                    <p class="barang-meta"><?= e($barang['deskripsi'] ?: 'Tidak ada deskripsi.'); ?></p>
                                    <span class="condition-badge <?= $kondisiBarang === 'Baik' ? 'condition-badge-good' : 'condition-badge-warning'; ?>">
                                        <?= e($kondisiBarang ?: 'Tidak diketahui'); ?>
                                    </span>

                                    <p class="stok-label">
                                        Stok tersedia:
                                        <?= $stokTersedia; ?>
                                    </p>

                                    <?php if ($stokTersedia > 0): ?>

                                        <div class="jumlah-pilih">
                                            <label for="barang-<?= (int)$barang['id']; ?>">Jumlah yang dipilih</label>
                                            <div class="jumlah-kontrol">
                                                <button type="button" data-step="-1" aria-label="Kurangi satu <?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>">-</button>
                                                <input id="barang-<?= (int)$barang['id']; ?>"
                                                       type="number"
                                                       name="barang[<?= (int)$barang['id']; ?>]"
                                                       min="0"
                                                       max="<?= $stokTersedia; ?>"
                                                       value="0">
                                                <button type="button" data-step="1" aria-label="Tambah satu <?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>">+</button>
                                            </div>
                                        </div>

                                    <?php else: ?>

                                        <div class="stok-habis">
                                            Stok sedang habis
                                        </div>

                                    <?php endif; ?>

                                </article>

                            <?php endforeach; ?>

                        </div>
                    </section>
                <?php endforeach; ?>

                    <div class="selection-summary" id="selection-summary" aria-live="polite" hidden>
                        <div class="selection-summary-info">
                            <span class="selection-summary-count" id="selection-summary-count">0 barang dipilih</span>
                            <span class="selection-summary-total" id="selection-summary-total">Total: Rp 0</span>
                            <span class="selection-summary-note" id="selection-summary-note" hidden></span>
                        </div>
                        <button type="submit">
                            Konfirmasi Pengajuan
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </form>

            <?php else: ?>

                <div class="empty-box">
                    <h3>Belum Ada Barang</h3>
                    <p>
                        Saat ini belum ada barang aktif yang tersedia.
                        Silakan kembali lagi nanti.
                    </p>
                </div>

            <?php endif; ?>

        </section>

        <?php include '../includes/footer.php'; ?>

    </main>

</div>

<script>
(() => {
    const quantityInputs = [...document.querySelectorAll('.jumlah-kontrol input[type="number"]')];
    const summary = document.getElementById('selection-summary');
    const summaryCount = document.getElementById('selection-summary-count');
    const summaryTotal = document.getElementById('selection-summary-total');
    const summaryNote = document.getElementById('selection-summary-note');
    const searchInput = document.getElementById('barang-search');
    const categoryButtons = [...document.querySelectorAll('[data-category-filter]')];
    const sections = [...document.querySelectorAll('.kategori-section')];
    const emptyResult = document.getElementById('catalog-empty');
    const numberFormat = new Intl.NumberFormat('id-ID');

    function updateSummary() {
        let selectedQuantity = 0;
        let totalPerDay = 0;
        let missingPrice = false;

        quantityInputs.forEach((input) => {
            const quantity = Math.max(0, Number(input.value) || 0);
            if (quantity === 0) return;

            selectedQuantity += quantity;
            const price = Number(input.closest('.barang-item').dataset.price) || 0;
            if (price > 0) {
                totalPerDay += price * quantity;
            } else {
                missingPrice = true;
            }
        });

        summary.hidden = selectedQuantity === 0;
        document.body.classList.toggle('has-selection', selectedQuantity > 0);
        summaryCount.textContent = `${selectedQuantity} barang dipilih`;
        summaryTotal.textContent = `${missingPrice ? 'Total sementara' : 'Total'}: Rp ${numberFormat.format(totalPerDay)}`;
        summaryNote.hidden = !missingPrice;
        summaryNote.textContent = missingPrice ? 'Tarif sebagian barang belum tersedia.' : '';
    }

    function updateQuantityButtons(control) {
        const input = control.querySelector('input[type="number"]');
        const value = Number(input.value || input.min);
        control.querySelectorAll('button[data-step]').forEach((button) => {
            const nextValue = value + Number(button.dataset.step);
            button.disabled = nextValue < Number(input.min) || nextValue > Number(input.max);
        });
    }

    document.querySelectorAll('.jumlah-kontrol').forEach((control) => {
        const input = control.querySelector('input[type="number"]');

        control.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-step]');
            if (!button) return;

            const value = Number(input.value || input.min);
            const min = Number(input.min);
            const max = Number(input.max);
            input.value = String(Math.min(max, Math.max(min, value + Number(button.dataset.step))));
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });

        input.addEventListener('input', () => {
            updateQuantityButtons(control);
            updateSummary();
        });
        updateQuantityButtons(control);
    });

    function filterCatalog() {
        const activePill = document.querySelector('.category-pill.is-active');
        const activeCategory = activePill ? activePill.dataset.categoryFilter : '';
        const query = searchInput.value.trim().toLocaleLowerCase('id');
        let visibleCount = 0;

        sections.forEach((section) => {
            const categoryMatches = !activeCategory || section.dataset.category === activeCategory;
            let sectionCount = 0;
            section.querySelectorAll('.barang-item').forEach((card) => {
                const searchMatches = (card.dataset.search || '').toLocaleLowerCase('id').includes(query);
                const visible = categoryMatches && searchMatches;
                card.hidden = !visible;
                if (visible) sectionCount += 1;
            });
            section.hidden = sectionCount === 0;
            visibleCount += sectionCount;
        });

        emptyResult.style.display = visibleCount === 0 ? 'block' : 'none';
    }

    categoryButtons.forEach((button) => {
        button.addEventListener('click', () => {
            categoryButtons.forEach((pill) => pill.classList.remove('is-active'));
            button.classList.add('is-active');
            filterCatalog();
        });
    });

    searchInput.addEventListener('input', filterCatalog);
    filterCatalog();
    updateSummary();
})();
</script>
</body>
</html>
