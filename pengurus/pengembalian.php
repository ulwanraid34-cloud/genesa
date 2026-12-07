<?php
session_start();
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'pengurus') {
    header('Location: ../penyewa/dashboard.php');
    exit;
}
require_once '../includes/helper.php';
perbarui_status_terlambat($conn);

$sql = "SELECT
            t.id AS transaksi_id,
            t.pengajuan_id,
            t.tanggal_rencana_kembali,
            t.tanggal_pengembalian,
            t.status_transaksi,
            t.catatan_pengembalian,
            u.nama,
            u.asal_instansi,
            u.asal_organisasi,
            GROUP_CONCAT(CONCAT(b.nama_barang, ' (', d.jumlah, ')') ORDER BY b.nama_barang SEPARATOR ', ') AS daftar_barang
        FROM transaksi t
        JOIN pengajuan p ON p.id = t.pengajuan_id
        JOIN users u ON u.id = p.user_id
        JOIN detail_pengajuan d ON d.pengajuan_id = p.id
        JOIN barang b ON b.id = d.barang_id
        GROUP BY t.id, t.pengajuan_id, t.tanggal_rencana_kembali,
                 t.tanggal_pengembalian, t.status_transaksi, t.catatan_pengembalian,
                 u.nama, u.asal_instansi, u.asal_organisasi
        ORDER BY t.id DESC";
$res = $conn->query($sql);
if (!$res) {
    error_log('Gagal memuat daftar pengembalian: ' . $conn->error);
    die("Daftar pengembalian gagal dimuat. Silakan coba lagi.");
}

$transaksiList = $res->fetch_all(MYSQLI_ASSOC);
$jumlahStatus = [
    'semua' => count($transaksiList),
    'belum-kembali' => 0,
    'selesai' => 0,
    'bermasalah' => 0,
];
foreach ($transaksiList as $transaksi) {
    $status = strtolower((string) $transaksi['status_transaksi']);
    if (in_array($status, ['berlangsung', 'terlambat'], true)) {
        $jumlahStatus['belum-kembali']++;
    } elseif (isset($jumlahStatus[$status])) {
        $jumlahStatus[$status]++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengembalian - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .return-toolbar { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px; }
        .return-toolbar h3 { margin: 0; }
        .return-controls { display: flex; flex: 1 1 auto; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 10px; }
        .return-filters { display: flex; flex-wrap: wrap; gap: 6px; }
        .return-filter { padding: 7px 10px; border: 1px solid #e6decb; border-radius: 999px; background: #fff; color: #536078; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
        .return-filter:hover, .return-filter.is-active { border-color: #b19264; background: #b19264; color: #fff; }
        .return-table-wrap { width: 100%; }
        .return-table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 12px; }
        .return-table th, .return-table td { padding: 12px 9px; border-bottom: 1px solid #ece8dc; text-align: left; vertical-align: middle; line-height: 1.45; overflow-wrap: anywhere; }
        .return-table th { background: #f4eddc; color: #0e192b; font-size: 11px; font-weight: 700; }
        .return-table tbody tr:hover { background: #fffdf8; }
        .return-table td:first-child { color: #0e192b; font-weight: 700; }
        .return-borrower { display: block; color: #17243b; font-size: 12px; font-weight: 800; }
        .return-borrower-details { display: block; margin-top: 4px; color: #778195; font-size: 10px; line-height: 1.4; }
        .return-items { color: #27364e; }
        .return-date { color: #27364e; white-space: nowrap; }
        .return-status { display: inline-flex; align-items: center; gap: 5px; padding: 5px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap; }
        .return-status svg { width: 14px; height: 14px; }
        .return-status-borrowed { background: #e8f0fc; color: #315b91; }
        .return-status-late { background: #fff2dd; color: #95651d; }
        .return-status-complete { background: #e7f4ed; color: #287348; }
        .return-status-problem { background: #feeeee; color: #a33c3c; }
        .return-status-other { background: #edf0f5; color: #536078; }
        .return-process { position: relative; }
        .return-process summary { list-style: none; }
        .return-process summary::-webkit-details-marker { display: none; }
        .return-cta { display: inline-flex; align-items: center; justify-content: center; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: #b19264; color: #fff; font: inherit; font-size: 11px; font-weight: 800; text-align: center; cursor: pointer; }
        .return-cta:hover { background: #95764a; }
        .return-form { display: grid; gap: 8px; margin-top: 8px; padding: 10px; border: 1px solid #e6decb; border-radius: 9px; background: #fff; }
        .return-form label { color: #536078; font-size: 10px; font-weight: 700; }
        .return-form select, .return-form input { width: 100%; padding: 8px; border: 1px solid #d8dce3; border-radius: 7px; font: inherit; font-size: 11px; }
        .return-submit { padding: 8px 10px; border: 0; border-radius: 7px; background: #0e192b; color: #fff; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
        .return-submit:hover { background: #263a5c; }
        .recorded-badge { display: inline-flex; align-items: center; gap: 5px; padding: 6px 9px; border-radius: 999px; background: #e7f4ed; color: #287348; font-size: 10px; font-weight: 800; white-space: nowrap; }
        .return-detail { position: relative; display: inline-block; margin-top: 6px; }
        .return-detail summary { color: #8a6c3e; font-size: 10px; font-weight: 700; text-decoration: underline; cursor: pointer; }
        .return-detail-box { position: absolute; z-index: 4; top: calc(100% + 5px); right: 0; width: min(230px, calc(100vw - 48px)); margin: 0; padding: 10px; border: 1px solid #e6decb; border-radius: 8px; background: #fff; box-shadow: 0 5px 18px rgba(14,25,43,.1); color: #536078; font-size: 11px; line-height: 1.5; }
        .return-warning { display: flex; align-items: flex-start; gap: 10px; margin: 18px 0 0; padding: 13px 15px; border: 1px solid #f1e4c9; border-left: 4px solid #d9a441; border-radius: 9px; background: #fffbeb; color: #334155; font-size: 12px; font-weight: 500; line-height: 1.55; text-shadow: none; }
        .return-warning-icon { flex: 0 0 auto; }
        .return-message { margin: 0 0 14px; padding: 11px 13px; border-radius: 8px; background: #e8f7ee; color: #176b3a; font-size: 12px; }
        .return-empty { padding: 18px; color: #64748b; text-align: center; }
        @media (max-width: 1000px) {
            .return-controls { flex-basis: 100%; justify-content: flex-start; }
            .return-table th, .return-table td { padding: 10px 6px; font-size: 11px; }
        }
        @media (max-width: 680px) {
            .return-controls, .return-filters { flex-basis: 100%; }
            .return-filter { flex: 1 1 auto; }
            .return-table th, .return-table td { padding: 8px 4px; font-size: 10px; }
            .return-status { white-space: normal; }
            .return-date { white-space: normal; }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/pengurus.css?v=20261205-return-table">
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body class="dashboard-body">
<div class="dashboard-layout">
    <?php $halaman = 'pengembalian'; include '../includes/sidebar_pengurus.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar"><h2>Pengembalian Barang</h2></header>
        <section class="dashboard-content">
            <div class="content-card">
                <div class="return-toolbar">
                    <h3>Daftar Transaksi</h3>
                    <div class="return-controls">
                        <div class="return-filters" role="group" aria-label="Filter transaksi pengembalian">
                            <button type="button" class="return-filter is-active" data-return-filter="semua">Semua (<?= $jumlahStatus['semua']; ?>)</button>
                            <button type="button" class="return-filter" data-return-filter="belum-kembali">Belum Kembali (<?= $jumlahStatus['belum-kembali']; ?>)</button>
                            <button type="button" class="return-filter" data-return-filter="selesai">Selesai (<?= $jumlahStatus['selesai']; ?>)</button>
                            <button type="button" class="return-filter" data-return-filter="bermasalah">Bermasalah (<?= $jumlahStatus['bermasalah']; ?>)</button>
                        </div>
                    </div>
                </div>
                <?php if (isset($_GET['pesan'])): ?>
                    <p class="return-message"><?= htmlspecialchars($_GET['pesan'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <div class="return-table-wrap">
                    <table class="return-table">
                        <colgroup>
                            <col style="width: 5%">
                            <col style="width: 24%">
                            <col style="width: 22%">
                            <col style="width: 14%">
                            <col style="width: 13%">
                            <col style="width: 22%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Penyewa &amp; Asal</th>
                                <th>Barang &amp; Jumlah</th>
                                <th>Rencana Kembali</th>
                                <th>Status</th>
                                <th>Proses Pengembalian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($transaksiList): ?>
                                <?php foreach ($transaksiList as $index => $r): ?>
                                    <?php
                                        $status = strtolower((string) $r['status_transaksi']);
                                        $statusInfo = [
                                            'berlangsung' => ['Dipinjam', 'return-status-borrowed', 'belum-kembali'],
                                            'terlambat' => ['Terlambat', 'return-status-late', 'belum-kembali'],
                                            'selesai' => ['Selesai', 'return-status-complete', 'selesai'],
                                            'bermasalah' => ['Bermasalah', 'return-status-problem', 'bermasalah'],
                                        ][$status] ?? [ucfirst($status), 'return-status-other', $status];
                                        $asalPenyewa = array_filter(
                                            [
                                                trim((string) ($r['asal_instansi'] ?? '')),
                                                trim((string) ($r['asal_organisasi'] ?? '')),
                                            ],
                                            static function ($nilai): bool {
                                                return $nilai !== '';
                                            }
                                        );
                                        $rincianAsal = $asalPenyewa ? implode(' • ', $asalPenyewa) : 'Asal belum diisi';
                                        $tanggalRencana = $r['tanggal_rencana_kembali']
                                            ? date('d/m/Y', strtotime($r['tanggal_rencana_kembali']))
                                            : '-';
                                        $catatanPengembalian = trim((string) ($r['catatan_pengembalian'] ?? ''));
                                    ?>
                                    <tr class="return-row"
                                        data-status="<?= htmlspecialchars($statusInfo[2], ENT_QUOTES, 'UTF-8'); ?>">
                                        <td><?= $index + 1; ?></td>
                                        <td>
                                            <strong class="return-borrower"><?= htmlspecialchars($r['nama'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <small class="return-borrower-details"><?= htmlspecialchars($rincianAsal, ENT_QUOTES, 'UTF-8'); ?></small>
                                        </td>
                                        <td class="return-items"><?= htmlspecialchars($r['daftar_barang'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="return-date"><?= htmlspecialchars($tanggalRencana, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="return-status <?= $statusInfo[1]; ?>">
                                                <?php if ($status === 'bermasalah'): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                                                <?php endif; ?>
                                                <?= htmlspecialchars($statusInfo[0], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (in_array($status, ['berlangsung', 'terlambat'], true)): ?>
                                                <details class="return-process">
                                                    <summary class="return-cta">Catat Pengembalian</summary>
                                                    <form class="return-form" method="post" action="pengembalian_proses.php" onsubmit="return confirm('Catat barang sudah dikembalikan?')">
                                                        <input type="hidden" name="transaksi_id" value="<?= (int) $r['transaksi_id']; ?>">
                                                        <label for="kondisi-<?= (int) $r['transaksi_id']; ?>">Kondisi barang</label>
                                                        <select id="kondisi-<?= (int) $r['transaksi_id']; ?>" name="kondisi" required>
                                                            <option value="">Pilih kondisi</option>
                                                            <option value="Baik">Baik</option>
                                                            <option value="Rusak Ringan">Rusak ringan</option>
                                                            <option value="Rusak Berat">Rusak berat</option>
                                                        </select>
                                                        <label for="catatan-<?= (int) $r['transaksi_id']; ?>">Catatan (opsional)</label>
                                                        <input id="catatan-<?= (int) $r['transaksi_id']; ?>" name="catatan" placeholder="Tambahkan catatan" maxlength="500">
                                                        <button class="return-submit" type="submit">Konfirmasi Pengembalian</button>
                                                    </form>
                                                </details>
                                            <?php else: ?>
                                                <span class="recorded-badge">✓ Selesai dicatat</span>
                                                <?php if ($catatanPengembalian !== ''): ?>
                                                    <details class="return-detail">
                                                        <summary>Lihat Detail</summary>
                                                        <p class="return-detail-box"><?= nl2br(htmlspecialchars($catatanPengembalian, ENT_QUOTES, 'UTF-8')); ?></p>
                                                    </details>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td class="return-empty" colspan="6">Belum ada transaksi.</td></tr>
                            <?php endif; ?>
                            <tr id="return-no-results" hidden>
                                <td class="return-empty" colspan="6">Tidak ada transaksi yang cocok dengan filter.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <aside class="return-warning">
                    <span class="return-warning-icon" aria-hidden="true">ℹ️</span>
                    <span>Stok hanya ditambahkan kembali jika kondisi barang dinyatakan baik. Barang rusak dicatat sebagai bermasalah dan tidak masuk stok tersedia.</span>
                </aside>
            </div>
        </section>
        <?php include '../includes/footer_pengurus.php'; ?>
    </main>
</div>
<script>
(() => {
    const buttons = Array.from(document.querySelectorAll('[data-return-filter]'));
    const rows = Array.from(document.querySelectorAll('.return-row'));
    const noResults = document.getElementById('return-no-results');
    let activeFilter = 'semua';

    if (!rows.length) {
        return;
    }

    function filterRows() {
        let visibleCount = 0;
        rows.forEach((row) => {
            const matchesStatus = activeFilter === 'semua' || row.dataset.status === activeFilter;
            row.hidden = !matchesStatus;
            if (!row.hidden) {
                visibleCount++;
            }
        });
        noResults.hidden = visibleCount > 0;
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.returnFilter;
            buttons.forEach((item) => item.classList.toggle('is-active', item === button));
            filterRows();
        });
    });
})();
</script>
</body>
</html>
