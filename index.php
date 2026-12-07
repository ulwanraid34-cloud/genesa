<?php
session_start();

// Pengguna yang sudah login langsung diarahkan ke dashboard sesuai perannya.
if (isset($_SESSION['user_id'])) {
    header('Location: ' . (($_SESSION['role'] ?? '') === 'pengurus' ? 'pengurus/dashboard.php' : 'penyewa/dashboard.php'));
    exit;
}

require_once __DIR__ . '/includes/helper.php';
$situs = require __DIR__ . '/config/situs.php';

// Ambil seluruh barang aktif untuk katalog beranda.
$produk = [];
try {
    require_once __DIR__ . '/config/koneksi.php';
    $hasil = $conn->query("SELECT * FROM barang WHERE status_barang = 'aktif' ORDER BY kategori ASC, nama_barang ASC");
    if ($hasil) {
        while ($baris = $hasil->fetch_assoc()) $produk[] = $baris;
    }
} catch (Throwable $e) {
    // abaikan: tampilkan contoh produk
}

$gunakanContoh = count($produk) === 0;
if ($gunakanContoh) {
    $produk = [
        ['nama_barang' => 'Gitar Akustik', 'kategori' => 'Alat Musik', 'harga_sewa' => 20000, 'foto' => 'assets/alat_musik/gitar-akustik.JPEG'],
        ['nama_barang' => 'Gitar Listrik', 'kategori' => 'Alat Musik', 'harga_sewa' => 30000, 'foto' => 'assets/alat_musik/gitar-listrik.JPEG'],
        ['nama_barang' => 'Bass', 'kategori' => 'Alat Musik', 'harga_sewa' => 30000, 'foto' => 'assets/alat_musik/bass.JPEG'],
        ['nama_barang' => 'Geber Besar', 'kategori' => 'Alat Teater', 'harga_sewa' => 10000, 'foto' => 'assets/alat_teater/geber-besar.JPEG'],
        ['nama_barang' => 'Geber Suwing', 'kategori' => 'Alat Teater', 'harga_sewa' => 5000, 'foto' => 'assets/alat_teater/geber-suwing.JPEG'],
        ['nama_barang' => 'Geber Besar Kuning', 'kategori' => 'Alat Teater', 'harga_sewa' => 15000, 'foto' => 'assets/alat_teater/geber-besar-kuning.JPEG'],
        ['nama_barang' => 'Sound Pasif', 'kategori' => 'Sound System', 'harga_sewa' => 40000, 'foto' => 'assets/sound_system/sound-pasif.JPEG'],
        ['nama_barang' => 'Sound Aktif', 'kategori' => 'Sound System', 'harga_sewa' => 40000, 'foto' => 'assets/sound_system/sound-aktif.JPEG'],
        ['nama_barang' => 'Set Michrophone Wireless', 'kategori' => 'Sound System', 'harga_sewa' => 30000, 'foto' => 'assets/sound_system/microphone-wireless.JPEG'],
        ['nama_barang' => 'Lampu Spotlight', 'kategori' => 'Lighting', 'harga_sewa' => 10000, 'foto' => 'assets/lighting/spotlight.JPEG'],
        ['nama_barang' => 'Lampu Flood', 'kategori' => 'Lighting', 'harga_sewa' => 10000, 'foto' => 'assets/lighting/flood.JPEG'],
        ['nama_barang' => 'Lampu Halogen Tabung', 'kategori' => 'Lighting', 'harga_sewa' => 10000, 'foto' => 'assets/lighting/halogen-tabung.JPEG'],
    ];
}

$produkPerKategori = [];
foreach ($produk as $item) {
    $kategori = $item['kategori'] ?? 'Lainnya';
    $produkPerKategori[$kategori][] = $item;
}

$ikonSosial = [
    'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>',
    'facebook'  => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v6h4v-6h3l1-4h-4V8z"/></svg>',
    'tiktok'    => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M16 3h-3v12a3 3 0 1 1-3-3v-3a6 6 0 1 0 6 6V9a7 7 0 0 0 4 1V7a4 4 0 0 1-4-4z"/></svg>',
    'youtube'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8C22 15.2 22 12 22 12s0-3.2-.4-4.8zM10 15V9l5 3-5 3z"/></svg>',
    'whatsapp'  => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.4-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.1 1 2.1 1.3 2.4 1.4.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.900.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z"/></svg>',
];
$sosialAktif = array_filter($situs['sosial'] ?? []);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Layanan penyewaan perlengkapan seni untuk Teater, Musik, Sound System, dan Lighting.">
    <title>GENESA | Sewa Perlengkapan Seni dengan Mudah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body class="landing-body">

<header class="landing-header">
    <div class="landing-nav wrap">
        <a class="brand-logo" href="index.php" aria-label="GENESA - beranda"><span class="brand-chip"><img src="assets/img/logo-genesa.png" alt=""></span><span class="brand-name">GENESA</span></a>
        <button class="nav-toggle" id="navToggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="navLinks">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <nav class="nav-links" id="navLinks">
            <a href="#beranda">Beranda</a>
            <a href="#katalog">Katalog Barang</a>
            <a href="#cara-sewa">Cara Sewa</a>
            <a href="#tentang">Tentang UKM</a>
            <a href="#kontak">Kontak</a>
            <a class="nav-auth nav-auth-mobile" href="login.php">Masuk / Daftar</a>
        </nav>
        <a class="nav-auth" href="login.php">Masuk / Daftar</a>
    </div>
</header>

<main>
    <section class="hero" id="beranda">
        <div class="wrap hero-inner">
            <div class="hero-copy">
                <h1>Cari Perlengkapan Seni dengan Mudah</h1>
                <p>Menyediakan berbagai perlengkapan seni mulai dari Teater, Musik, Sound System, dan Lighting.</p>
                <div class="hero-actions">
                    <a class="btn-gold" href="#katalog">Jelajahi Katalog</a>
                    <a class="btn-outline" href="#cara-sewa">Cara Pemesanan</a>
                </div>
            </div>
        </div>
        <div class="hero-art" aria-label="Foto bass, lampu halogen tabung, microphone wireless, dan sound aktif milik UKM GENESA">
            <img class="hero-photo" src="assets/alat_musik/bass.jpeg" alt="Bass">
            <img class="hero-photo" src="assets/lighting/halogen-tabung.jpeg" alt="Lampu halogen tabung">
            <img class="hero-photo" src="assets/sound_system/microphone-wireless.jpeg" alt="Microphone wireless">
            <img class="hero-photo" src="assets/sound_system/sound-aktif.jpeg" alt="Sound system aktif">
        </div>
    </section>

    <div class="surface">
        <section class="categories wrap" aria-label="Kategori peralatan">
            <article class="category-card">
                <svg class="category-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="12" width="40" height="25" rx="2"/><path d="M10 13v23M16 13v23M22 13v23M28 13v23M34 13v23M40 13v23"/><path d="M9 13h4v9H9zM21 13h4v9h-4zM33 13h4v9h-4z" fill="currentColor" stroke="none"/><path d="M8 41h32"/></svg>
                <strong>Alat Musik</strong>
                <span>Gitar, bass, keyboard, dan perlengkapan musik lainnya.</span>
            </article>
            <article class="category-card">
                <div class="category-icons">
                    <svg class="category-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 9c5 4 10 4 15 0 5 4 10 4 15 0 3 2 5 2 8 0"/><path d="M7 12v26c5 2 9 1 14-3V12M41 12v26c-5 2-9 1-14-3V12"/><path d="M21 12v23M27 12v23M17 25l4 2M31 25l-4 2M5 39h38"/></svg>
                    <svg class="category-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 20a7 7 0 1 1 14 0c0 3-2 4-3 7h-8c-1-3-3-4-3-7Z"/><path d="M20 31h8M21 35h6M22 39h4M24 4v4M9 13l4 2M39 13l-4 2M8 25h5M40 25h-5"/></svg>
                </div>
                <strong>Alat Teater & Lighting</strong>
                <span>Backdrop, Lampu sorot, dan perlengkapan pencahayaan teater lainnya.</span>
            </article>
            <article class="category-card">
                <svg class="category-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="15" y="5" width="18" height="38" rx="3"/><circle cx="24" cy="15" r="5"/><circle cx="24" cy="32" r="7"/><circle cx="24" cy="32" r="2"/><path d="M10 14h5M33 14h5M10 34h5M33 34h5"/></svg>
                <strong>Sound System</strong>
                <span>Sound system pasif dan aktif, microphone, dan perlengkapan audio lainnya.</span>
            </article>
        </section>

        <section class="featured" id="katalog">
            <div class="wrap">
                <h2 class="section-title">Katalog Barang</h2>
                <span class="title-line"></span>

                <?php foreach ($produkPerKategori as $kategori => $daftarProduk): ?>
                    <section class="catalog-category" aria-label="Kategori <?= e($kategori) ?>">
                        <h3 class="catalog-category-title"><?= e($kategori) ?></h3>
                        <div class="product-grid">
                            <?php foreach ($daftarProduk as $item):
                                $stokTersedia = $gunakanContoh ? null : (int)($item['stok_tersedia'] ?? 0);
                                $tersedia = $gunakanContoh || $stokTersedia > 0;
                                $href = !$gunakanContoh && isset($item['id'])
                                    ? 'login.php?next=' . rawurlencode('penyewa/pengajuan_tambah.php?id=' . (int)$item['id'])
                                    : 'login.php';
                            ?>
                                <article class="product-card">
                                    <h3 class="product-name"><?= e($item['nama_barang']) ?></h3>
                                        <div class="product-image">
                                            <img src="<?= e(gambar_barang($item)) ?>" alt="<?= e($item['nama_barang']) ?>" loading="lazy">
                                        </div>
                                        <p class="product-price">
                                            <?php if ((int)($item['harga_sewa'] ?? 0) > 0): ?>
                                                <span class="product-currency">Rp</span>
                                                <strong><?= e(number_format((int)$item['harga_sewa'], 0, ',', '.')) ?></strong>
                                            <?php else: ?>
                                                <small>Hubungi pengurus untuk harga</small>
                                            <?php endif; ?>
                                        </p>
                                        <p class="product-stock">
                                            Stok tersedia: <strong><?= $stokTersedia === null ? 'Informasi belum tersedia' : $stokTersedia ?></strong>
                                        </p>
                                        <?php if ($tersedia): ?>
                                            <a class="btn-pill" href="<?= e($href) ?>">Sewa Sekarang</a>
                                        <?php else: ?>
                                            <span class="btn-pill is-disabled" aria-disabled="true">Stok habis</span>
                                        <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
                <?php if ($gunakanContoh): ?>
                    <p class="catalog-hint">Ini contoh tampilan. Barang asli muncul setelah pengurus menambahkannya.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="how" id="cara-sewa">
            <div class="wrap">
                <h2 class="section-title">Cara Sewa</h2>
                <span class="title-line"></span>
                <ol class="steps">
                    <li><span class="step-no">1</span><h3>Masuk atau daftar</h3><p>Buat akun penyewa untuk mengakses katalog dan mengajukan sewa.</p></li>
                    <li><span class="step-no">2</span><h3>Pilih perlengkapan</h3><p>Tentukan barang, jumlah, serta tanggal mulai dan kembali.</p></li>
                    <li><span class="step-no">3</span><h3>Tunggu persetujuan</h3><p>Pengurus memeriksa pengajuan. Setelah disetujui, unduh surat penyewaan.</p></li>
                </ol>
            </div>
        </section>

        <section class="about" id="tentang">
            <div class="wrap about-inner">
                <div>
                    <h2>Tentang UKM Genesa</h2>
                    <p>UKM Genesa bergerak dalam bidang seni yang mencakup Teater, Musik, dan Tari. UKM Genesa merupakan platform seni pertama di fakultas Saintek, dan menjadi salah satu dari 7 teater di UIN Walisongo Semarang. Website ini membantu proses penyewaan perlengkapan seni agar lebih mudah, tertata, dan transparan.</p>
                </div>
                <a class="btn-gold" href="register.php">Daftar Sekarang</a>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
const navToggle = document.getElementById('navToggle');
const navLinks = document.getElementById('navLinks');
navToggle.addEventListener('click', () => {
    const terbuka = navLinks.classList.toggle('show');
    navToggle.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
});
navLinks.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
    navLinks.classList.remove('show');
    navToggle.setAttribute('aria-expanded', 'false');
}));

</script>
</body>
</html>
