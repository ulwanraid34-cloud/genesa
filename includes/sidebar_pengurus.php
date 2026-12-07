<?php
/**
 * Sidebar pengurus yang dipakai bersama semua halaman pengurus.
 * Set $halaman sebelum include: dashboard | barang | pengajuan | pengembalian
 */
$halaman = $halaman ?? '';
$namaPengurus = $_SESSION['nama'] ?? 'Pengurus';
preg_match('/./u', trim($namaPengurus), $huruf);
$inisial = strtoupper($huruf[0] ?? 'P');

$svg = fn(string $isi) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
$menuPengurus = [
    'dashboard'   => ['dashboard.php',   'Dashboard',       $svg('<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>')],
    'barang'      => ['barang.php',      'Kelola Barang',   $svg('<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>')],
    'pengajuan'   => ['pengajuan.php',   'Pengajuan Masuk', $svg('<path d="M4 4h16v13H8l-4 4V4z"/><path d="M8 9h8M8 13h5"/>')],
    'pengembalian'=> ['pengembalian.php','Pengembalian',    $svg('<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>')],
];
?>
<aside class="sidebar sidebar-pengurus">
    <a class="sp-brand" href="dashboard.php">
        <span class="sp-mark"><img src="../assets/img/logo-genesa.png" alt=""></span>
        <span class="sp-brand-text"><strong>UKM GENESA</strong><small>Panel Pengurus</small></span>
    </a>

    <p class="sp-label">Menu Utama</p>
    <nav class="sp-menu">
        <?php foreach ($menuPengurus as $kunci => [$url, $label, $ikon]): ?>
            <a href="<?= $url ?>"<?= $kunci === $halaman ? ' class="active" aria-current="page"' : '' ?>><?= $ikon ?><span><?= $label ?></span></a>
        <?php endforeach; ?>
    </nav>

    <div class="sp-bottom">
        <div class="sp-user">
            <span class="sp-avatar"><?= htmlspecialchars($inisial) ?></span>
            <span><strong><?= htmlspecialchars($namaPengurus) ?></strong><small>Pengurus</small></span>
        </div>
        <a class="sp-logout" href="../logout.php">
            <?= $svg('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>') ?><span>Logout</span>
        </a>
    </div>
</aside>
