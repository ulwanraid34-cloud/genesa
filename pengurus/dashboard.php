
<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/helper.php";
require_once "../includes/auth.php";

wajib_login("../login.php");
if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit;
}
if ($_SESSION['role'] !== 'pengurus') {
    exit;
}

function pengurusDashboardQuery($conn, $sql)
{
    $result = mysqli_query($conn, $sql);
    if ($result === false) {
        error_log('Dashboard pengurus query gagal: ' . mysqli_error($conn));
        http_response_code(500);
        exit('Data dashboard gagal dimuat. Silakan coba kembali nanti.');
    }

    return $result;
}

perbarui_status_terlambat($conn);
$query_barang = pengurusDashboardQuery($conn,
    "SELECT COUNT(*) AS total FROM barang"
);
$data_barang = mysqli_fetch_assoc($query_barang);

// Menghitung total pengajuan
$query_pengajuan = pengurusDashboardQuery($conn,
    "SELECT COUNT(*) AS total FROM pengajuan"
);
$data_pengajuan = mysqli_fetch_assoc($query_pengajuan);

// Menghitung pengajuan yang menunggu
$query_menunggu = pengurusDashboardQuery($conn,
    "SELECT COUNT(*) AS total FROM pengajuan
     WHERE status = 'menunggu'"
);
$data_menunggu = mysqli_fetch_assoc($query_menunggu);

// Menghitung transaksi yang sedang berlangsung
$query_transaksi = pengurusDashboardQuery($conn,
    "SELECT COUNT(*) AS total FROM transaksi
     WHERE status_transaksi IN ('berlangsung','terlambat')"
);
$data_transaksi = mysqli_fetch_assoc($query_transaksi);

$query_pengajuan_terbaru = pengurusDashboardQuery($conn, "
    SELECT
        p.id,
        p.tanggal_pengajuan,
        p.tanggal_mulai,
        p.tanggal_rencana_kembali,
        p.status,
        p.created_at,
        u.nama AS nama_penyewa,
        GROUP_CONCAT(
            CONCAT(b.nama_barang, ' (', dp.jumlah, ')')
            ORDER BY b.nama_barang SEPARATOR ', '
        ) AS daftar_barang
    FROM pengajuan p
    JOIN users u ON u.id = p.user_id
    JOIN detail_pengajuan dp ON dp.pengajuan_id = p.id
    JOIN barang b ON b.id = dp.barang_id
    GROUP BY p.id, p.tanggal_pengajuan, p.tanggal_mulai,
             p.tanggal_rencana_kembali, p.status, p.created_at, u.nama
    ORDER BY p.created_at DESC, p.id DESC
    LIMIT 5
");

$query_jatuh_tempo = pengurusDashboardQuery($conn, "
    SELECT
        t.id,
        t.tanggal_rencana_kembali,
        t.status_transaksi,
        u.nama AS nama_penyewa,
        GROUP_CONCAT(
            CONCAT(b.nama_barang, ' (', dp.jumlah, ')')
            ORDER BY b.nama_barang SEPARATOR ', '
        ) AS daftar_barang
    FROM transaksi t
    JOIN pengajuan p ON p.id = t.pengajuan_id
    JOIN users u ON u.id = p.user_id
    JOIN detail_pengajuan dp ON dp.pengajuan_id = p.id
    JOIN barang b ON b.id = dp.barang_id
    WHERE t.status_transaksi IN ('berlangsung', 'terlambat')
      AND t.tanggal_rencana_kembali
          BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY)
    GROUP BY t.id, t.tanggal_rencana_kembali, t.status_transaksi, u.nama
    ORDER BY t.tanggal_rencana_kembali ASC, u.nama ASC
    LIMIT 5
");

$formatTanggalIndonesia = static function (string $tanggal, bool $tampilkanTahun = true): string {
    $timestamp = strtotime($tanggal);
    if ($timestamp === false) {
        return '-';
    }

    $namaBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $format = date('d', $timestamp) . ' ' . $namaBulan[(int) date('n', $timestamp)];
    return $tampilkanTahun ? $format . ' ' . date('Y', $timestamp) : $format;
};

$formatPeriodeSewa = static function (string $mulai, string $kembali) use ($formatTanggalIndonesia): string {
    $timestampMulai = strtotime($mulai);
    $timestampKembali = strtotime($kembali);
    if ($timestampMulai === false || $timestampKembali === false) {
        return '-';
    }

    $tahunBerbeda = date('Y', $timestampMulai) !== date('Y', $timestampKembali);
    return $formatTanggalIndonesia($mulai, $tahunBerbeda)
        . ' – '
        . $formatTanggalIndonesia($kembali);
};

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengurus - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/pengurus.css?v=20261205-dashboard-no-activity">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <?php $halaman = 'dashboard'; include '../includes/sidebar_pengurus.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-topbar">
            <h2>Dashboard Pengurus</h2>
            <div class="user-info">
                Halo, <strong>
                    <?= htmlspecialchars($_SESSION['nama']); ?>
                </strong>
            </div>
        </header>

        <section class="dashboard-content">

            <div class="kpi-grid">
                <article class="kpi-card kpi-info">
                    <div class="kpi-heading">
                        <p>Total Barang</p>
                        <span class="kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z"/><path d="m3.8 7.6 8.2 4.5 8.2-4.5M12 12.1V21"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= (int) $data_barang['total']; ?></strong>
                </article>

                <article class="kpi-card kpi-neutral">
                    <div class="kpi-heading">
                        <p>Total Pengajuan</p>
                        <span class="kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6M9 13h6M9 17h6"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= (int) $data_pengajuan['total']; ?></strong>
                </article>

                <article class="kpi-card kpi-warning">
                    <div class="kpi-heading">
                        <p>Menunggu Konfirmasi</p>
                        <span class="kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= (int) $data_menunggu['total']; ?></strong>
                </article>

                <article class="kpi-card kpi-success">
                    <div class="kpi-heading">
                        <p>Transaksi Berlangsung</p>
                        <span class="kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h18v12H3zM7 8V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v3M3 13h18M10 13v2h4v-2"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= (int) $data_transaksi['total']; ?></strong>
                </article>
            </div>

            <div class="dashboard-operations">
                <section class="admin-panel recent-panel" aria-labelledby="recent-applications-title">
                    <div class="panel-heading">
                        <div>
                            <h3 id="recent-applications-title">Pengajuan Terbaru</h3>
                            <p>Periksa status dan tindak lanjuti pengajuan penyewa.</p>
                        </div>
                        <a href="pengajuan.php" class="panel-link">Semua Pengajuan</a>
                    </div>

                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Penyewa</th>
                                    <th>Barang</th>
                                    <th>Periode Sewa</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($query_pengajuan_terbaru && mysqli_num_rows($query_pengajuan_terbaru) > 0): ?>
                                    <?php while ($pengajuan = mysqli_fetch_assoc($query_pengajuan_terbaru)): ?>
                                        <?php
                                        $statusLabel = [
                                            'menunggu' => 'Menunggu',
                                            'disetujui' => 'Disetujui',
                                            'ditolak' => 'Ditolak',
                                        ][$pengajuan['status']] ?? $pengajuan['status'];
                                        $periodeSewa = $formatPeriodeSewa(
                                            (string) $pengajuan['tanggal_mulai'],
                                            (string) $pengajuan['tanggal_rencana_kembali']
                                        );
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($pengajuan['nama_penyewa'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <small>Pengajuan #<?= (int) $pengajuan['id']; ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($pengajuan['daftar_barang'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= htmlspecialchars($periodeSewa, ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <span class="status-badge status-<?= htmlspecialchars($pengajuan['status'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($pengajuan['status'] === 'menunggu'): ?>
                                                    <div class="quick-actions">
                                                        <form method="POST" action="pengajuan_proses.php" onsubmit="return confirm('Setujui pengajuan ini?')">
                                                            <input type="hidden" name="pengajuan_id" value="<?= (int) $pengajuan['id']; ?>">
                                                            <input type="hidden" name="aksi" value="disetujui">
                                                            <button type="submit" class="quick-approve">Terima</button>
                                                        </form>
                                                        <form method="POST" action="pengajuan_proses.php" class="quick-reject-form">
                                                            <input type="hidden" name="pengajuan_id" value="<?= (int) $pengajuan['id']; ?>">
                                                            <input type="hidden" name="aksi" value="ditolak">
                                                            <input type="text" name="catatan" maxlength="1000" placeholder="Alasan penolakan" aria-label="Alasan penolakan" required>
                                                            <button type="submit" class="quick-reject">Tolak</button>
                                                        </form>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="no-action">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-cell">Belum ada pengajuan terbaru.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <aside class="admin-panel due-panel" aria-labelledby="due-returns-title">
                    <div class="panel-heading">
                        <div>
                            <h3 id="due-returns-title">Pengembalian Jatuh Tempo</h3>
                            <p>Perlu dikembalikan hari ini atau besok.</p>
                        </div>
                    </div>
                    <div class="due-list">
                        <?php if ($query_jatuh_tempo && mysqli_num_rows($query_jatuh_tempo) > 0): ?>
                            <?php while ($jatuhTempo = mysqli_fetch_assoc($query_jatuh_tempo)): ?>
                                <?php
                                $tanggalJatuhTempo = $jatuhTempo['tanggal_rencana_kembali'];
                                $labelJatuhTempo = $tanggalJatuhTempo === date('Y-m-d') ? 'Hari ini' : 'Besok';
                                ?>
                                <article class="due-item">
                                    <div class="due-item-heading">
                                        <strong><?= htmlspecialchars($jatuhTempo['nama_penyewa'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span class="due-badge"><?= $labelJatuhTempo; ?></span>
                                    </div>
                                    <p><?= htmlspecialchars($jatuhTempo['daftar_barang'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <small>Rencana kembali: <?= date('d/m/Y', strtotime($tanggalJatuhTempo)); ?></small>
                                </article>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="empty-state">Tidak ada pengembalian yang jatuh tempo hari ini atau besok.</p>
                        <?php endif; ?>
                    </div>
                </aside>

            </div>

        </section>
        <?php include '../includes/footer_pengurus.php'; ?>
    </main>

</div>

</body>
</html>
