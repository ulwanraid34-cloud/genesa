<?php
/**
 * Sidebar penyewa yang dipakai bersama semua halaman penyewa.
 * Set $halaman sebelum include: dashboard | barang | pengajuan | transaksi | profil
 */
$halaman = $halaman ?? '';
$menuPenyewa = [
    'dashboard' => ['dashboard.php',      '⌂', 'Dashboard'],
    'barang'    => ['barang.php',         '▣', 'Katalog Barang'],
    'pengajuan' => ['pengajuan_saya.php', '▤', 'Pengajuan Saya'],
    'transaksi' => ['transaksi_saya.php', '▥', 'Surat &amp; Pengembalian'],
    'profil'    => ['profil.php',         '♙', 'Profil Saya'],
];
?>
<aside class="sidebar">
    <div class="sidebar-brand logo"><span class="sb-chip"><img src="../assets/img/logo-genesa.png" alt=""></span>GENESA</div>
    <nav class="sidebar-menu menu">
        <?php foreach ($menuPenyewa as $kunci => [$url, $ikon, $label]): ?>
            <a href="<?= $url ?>"<?= $kunci === $halaman ? ' class="active"' : '' ?>><span><?= $ikon ?></span> <?= $label ?></a>
        <?php endforeach; ?>
        <a href="../logout.php" class="logout-link"><span>⇥</span> Logout</a>
    </nav>
</aside>
