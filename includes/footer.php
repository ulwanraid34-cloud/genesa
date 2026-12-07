<?php
$footerSitus = $situs ?? require __DIR__ . '/../config/situs.php';
$footerSocialIcons = $ikonSosial ?? [
    'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>',
    'facebook' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v6h4v-6h3l1-4h-4V8z"/></svg>',
    'tiktok' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 3h-3v12a3 3 0 1 1-3-3v-3a6 6 0 1 0 6 6V9a7 7 0 0 0 4 1V7a4 4 0 0 1-4-4z"/></svg>',
    'youtube' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8C22 15.2 22 12 22 12s0-3.2-.4-4.8zM10 15V9l5 3-5 3z"/></svg>',
    'whatsapp' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.4-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.1 1 2.1 1.3 2.4 1.4.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z"/></svg>',
];
$footerActiveSocial = $sosialAktif ?? array_filter($footerSitus['sosial'] ?? []);
$footerScriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (in_array(basename($footerScriptDirectory), ['penyewa', 'pengurus'], true)) {
    $footerScriptDirectory = dirname($footerScriptDirectory);
}
$footerHome = rtrim($footerScriptDirectory, '/') . '/index.php';
$footerMapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($footerSitus['alamat']);
?>
<footer class="site-footer" id="kontak">
    <div class="site-footer-grid">
        <div>
            <h3>Hubungi Kami</h3>
            <ul class="site-footer-contact">
                <li>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <a href="<?= htmlspecialchars($footerMapUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($footerSitus['alamat'], ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
                <li>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>
                    <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D/', '', $footerSitus['whatsapp']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($footerSitus['whatsapp'], ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
                <li>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span><?= htmlspecialchars($footerSitus['jam'], ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
            </ul>
        </div>
        <div>
            <h3>Tautan Cepat</h3>
            <ul class="site-footer-links">
                <li><a href="<?= htmlspecialchars($footerHome, ENT_QUOTES, 'UTF-8'); ?>#beranda">Beranda</a></li>
                <li><a href="<?= htmlspecialchars($footerHome, ENT_QUOTES, 'UTF-8'); ?>#katalog">Katalog Barang</a></li>
                <li><a href="<?= htmlspecialchars($footerHome, ENT_QUOTES, 'UTF-8'); ?>#cara-sewa">Cara Sewa</a></li>
                <li><a href="<?= htmlspecialchars($footerHome, ENT_QUOTES, 'UTF-8'); ?>#tentang">Tentang UKM</a></li>
                <li><a href="<?= htmlspecialchars($footerHome, ENT_QUOTES, 'UTF-8'); ?>#kontak">Kontak</a></li>
            </ul>
        </div>
        <?php if ($footerActiveSocial): ?>
            <div>
                <h3>Ikuti Kami</h3>
                <div class="site-footer-social">
                    <?php foreach ($footerActiveSocial as $name => $url): ?>
                        <?php if (isset($footerSocialIcons[$name])): ?>
                            <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= htmlspecialchars(ucfirst($name), ENT_QUOTES, 'UTF-8'); ?>"><?= $footerSocialIcons[$name]; ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="site-footer-bottom">
        <div>&copy; <?= date('Y'); ?> UKM GENESA. Seluruh hak cipta dilindungi.</div>
    </div>
</footer>
