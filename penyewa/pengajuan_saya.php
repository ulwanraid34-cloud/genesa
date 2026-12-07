
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] !== 'penyewa') {
    header("Location: ../pengurus/dashboard.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama'] ?? 'Penyewa';

function formatTanggalSewaIndonesia(string $tanggal, bool $tampilkanTahun = true): string
{
    $timestamp = strtotime($tanggal);
    if ($timestamp === false) {
        return '-';
    }

    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $format = date('d', $timestamp) . ' ' . $bulan[(int) date('n', $timestamp)];
    return $tampilkanTahun ? $format . ' ' . date('Y', $timestamp) : $format;
}

$formatPeriodeSewa = static function (string $mulai, string $kembali): string {
    $tahunMulai = date('Y', strtotime($mulai));
    $tahunKembali = date('Y', strtotime($kembali));
    $formatMulai = formatTanggalSewaIndonesia($mulai, $tahunMulai !== $tahunKembali);
    return $formatMulai . ' – ' . formatTanggalSewaIndonesia($kembali);
};

$stmt = $conn->prepare(
    "SELECT p.id, p.tanggal_pengajuan,
            p.tanggal_mulai, p.tanggal_rencana_kembali,
    p.status, p.surat_peminjaman,
            GROUP_CONCAT(
                CONCAT(b.nama_barang, ' (', d.jumlah, ')')
                ORDER BY b.nama_barang SEPARATOR '|||'
            ) AS daftar_barang
     FROM pengajuan p
     JOIN detail_pengajuan d ON p.id = d.pengajuan_id
     JOIN barang b ON d.barang_id = b.id
     WHERE p.user_id = ?
     GROUP BY p.id, p.tanggal_pengajuan,
              p.tanggal_mulai, p.tanggal_rencana_kembali, p.status,
              p.surat_peminjaman
     ORDER BY p.id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total_pengajuan = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengajuan Saya - UKM Genesa</title>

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

.welcome-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    background: white;
    padding: 24px 28px;
    border: 1px solid #ece9e2;
    border-radius: 22px;
    box-shadow: 0 5px 20px rgba(14,25,43,.04);
}

.welcome-copy { min-width: 0; }
.welcome-box h2 {
    font-size: 21px;
    color: #0e192b;
    margin-bottom: 7px;
}

.welcome-box p {
    color: #6b7385;
    font-size: 13px;
    line-height: 1.6;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 14px;
    flex: 0 0 auto;
    min-width: 190px;
    padding: 13px 17px;
    border: 1px solid #eee6d6;
    border-radius: 15px;
    background: #fbf8f1;
}

.summary-icon {
    display: grid;
    width: 40px;
    height: 40px;
    place-items: center;
    border-radius: 12px;
    background: #f0e5d0;
    color: #806541;
    font-size: 19px;
}

.summary-card p {
    margin-bottom: 2px;
    color: #6b7385;
    font-size: 12px;
}

.summary-card h3 {
    color: #0e192b;
    font-size: 25px;
    line-height: 1.1;
}

/* TABLE CARD */
.content-card {
    background: white;
    padding: 24px;
    border: 1px solid #ece9e2;
    border-radius: 22px;
    box-shadow: 0 5px 20px rgba(14,25,43,.04);
}

.card-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 18px;
}

.request-toolbar .card-heading { margin-bottom: 0; }
.request-controls { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }

.card-heading h3 {
    color: #17243b;
    font-size: 19px;
}

.card-heading p {
    color: #6b7385;
    margin-top: 5px;
    font-size: 12px;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
}

th {
    background: #f4eddc;
    color: #0e192b;
    padding: 13px 12px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 13px 12px;
    border-bottom: 1px solid #ece8dc;
    font-size: 13px;
    color: #4b5365;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fffdf8;
}

td:first-child {
    color: #0e192b;
    font-weight: bold;
    white-space: nowrap;
}

.request-items {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 180px;
    color: #27364e;
    font-weight: 600;
}

.request-items span::before {
    content: "•";
    margin-right: 7px;
    color: #b19264;
}

.request-submitted {
    display: block;
    margin-top: 7px;
    color: #8790a0;
    font-size: 11px;
    font-weight: 400;
    white-space: nowrap;
}

.rental-period {
    min-width: 150px;
    color: #27364e;
    font-weight: 600;
    white-space: nowrap;
}

.request-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 18px;
}

.status-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.status-filter {
    min-height: 34px;
    padding: 7px 12px;
    border: 1px solid #e3ded4;
    border-radius: 999px;
    background: #fff;
    color: #596276;
    font: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: background .18s, border-color .18s, color .18s;
}

.status-filter:hover,
.status-filter.is-active {
    border-color: #b19264;
    background: #b19264;
    color: #fff;
}

.table-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
}

.document-link,
.document-unavailable {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 32px;
    padding: 6px 9px;
    border: 1px solid #d8c6a5;
    border-radius: 8px;
    background: #fff;
    color: #806541;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
    white-space: nowrap;
}

.document-link:hover { background: #fbf7ef; }
.document-link svg { width: 14px; height: 14px; }

.document-link-download {
    border-color: #b7d5c1;
    color: #26734d;
}

.document-link-download:hover { background: #f0f8f2; }

.document-unavailable {
    border-color: #e1e4e8;
    background: #f4f5f6;
    color: #9aa2ad;
}

.request-row[hidden],
.table-empty-filter[hidden] {
    display: none !important;
}

.table-empty-filter {
    color: #6b7385;
    text-align: center;
}

/* STATUS */
.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: capitalize;
}

.status-menunggu {
    background: #fff2d6;
    color: #a36b00;
}

.status-disetujui {
    background: #e0f7e9;
    color: #198754;
}

.status-ditolak {
    background: #fee5e5;
    color: #c0392b;
}

.status-lain {
    background: #f4eddc;
    color: #0e192b;
}

/* PESAN */
.pesan {
    padding: 13px 17px;
    background: #e5f8ed;
    color: #198754;
    border-radius: 10px;
    margin-bottom: 20px;
}

.pesan-followup {
    display: block;
    margin-top: 6px;
}

/* DATA KOSONG */
.empty-box {
    text-align: center;
    padding: 45px 20px;
    color: #6b7385;
}

.empty-box .empty-icon {
    font-size: 45px;
    margin-bottom: 15px;
}

.empty-box h3 {
    color: #0e192b;
    margin-bottom: 10px;
}

.empty-box p {
    line-height: 1.7;
    margin-bottom: 20px;
}

.dashboard-button {
    display: inline-block;
    padding: 13px 22px;
    background: #0e192b;
    color: white;
    text-decoration: none;
    border-radius: 12px;
    font-weight: bold;
}

.dashboard-button:hover {
    background: #b19264;
}

/* RESPONSIVE */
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

    .content-card {
        padding: 20px;
    }

    .welcome-box {
        align-items: stretch;
        flex-direction: column;
        padding: 22px;
    }

    .summary-card {
        width: 100%;
    }

    .request-controls {
        width: 100%;
        justify-content: space-between;
    }

    .status-filters {
        flex: 1 1 100%;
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
    <?php $halaman = 'pengajuan'; include '../includes/sidebar_penyewa.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <h2>Pengajuan Saya</h2>

            <div class="user-info">
                Penyewa:
                <strong><?= htmlspecialchars($nama); ?></strong>
            </div>

        </header>

        <section class="dashboard-content">

            <div class="welcome-box">
                <div class="welcome-copy">
                    <h2>Riwayat Pengajuan</h2>
                    <p>
                        Pantau daftar barang yang pernah kamu ajukan, periode sewa, dan statusnya.
                    </p>
                </div>
                <div class="summary-card" aria-label="Total pengajuan saya: <?= (int) $total_pengajuan; ?>">
                    <div class="summary-icon" aria-hidden="true">▤</div>
                    <div>
                        <p>Total Pengajuan Saya</p>
                        <h3><?= (int) $total_pengajuan; ?></h3>
                    </div>
                </div>
            </div>

            <div class="content-card">
                <div class="request-toolbar">
                    <div class="card-heading">
                        <div>
                        <h3>Daftar Riwayat Pengajuan</h3>
                        <p>Informasi pengajuan barang kamu.</p>
                        </div>
                    </div>
                    <div class="request-controls">
                        <div class="status-filters" role="group" aria-label="Filter status pengajuan">
                            <button class="status-filter is-active" type="button" data-status-filter="semua">Semua</button>
                            <button class="status-filter" type="button" data-status-filter="disetujui">Disetujui</button>
                            <button class="status-filter" type="button" data-status-filter="menunggu">Menunggu</button>
                            <button class="status-filter" type="button" data-status-filter="ditolak">Ditolak</button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['pesan'])): ?>

                    <div class="pesan">
                        <?= htmlspecialchars($_GET['pesan']); ?>
                        <?php if (($_GET['pesan'] ?? '') === 'Pengajuan berhasil dikirim'): ?>
                            <strong class="pesan-followup">Silahkan hubungi pengurus kami pada kontak yang tersedia di bawah tabel untuk melakukan konfirmasi lebih lanjut.</strong>
                        <?php endif; ?>
                    </div>

                <?php endif; ?>

                <?php if ($result->num_rows > 0): ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>No. Pengajuan</th>
                                    <th>Barang &amp; Tanggal Pengajuan</th>
                                    <th>Periode Sewa</th>
                                    <th>Status</th>
                                    <th>Surat Resmi Penyewaan</th>
                                    <th>Surat Sewa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($data = $result->fetch_assoc()): ?>
                                    <?php
                                        $status = strtolower((string) $data['status']);
                                        if ($status === 'menunggu') {
                                            $statusClass = 'status-menunggu';
                                        } elseif ($status === 'disetujui') {
                                            $statusClass = 'status-disetujui';
                                        } elseif ($status === 'ditolak') {
                                            $statusClass = 'status-ditolak';
                                        } else {
                                            $statusClass = 'status-lain';
                                        }
                                        $daftarBarang = explode('|||', (string) $data['daftar_barang']);
                                        $tanggalPengajuan = date('d/m/Y', strtotime($data['tanggal_pengajuan']));
                                        $periodeSewa = $formatPeriodeSewa(
                                            (string) $data['tanggal_mulai'],
                                            (string) $data['tanggal_rencana_kembali']
                                        );
                                    ?>
                                    <tr class="request-row" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
                                        <td>#<?= (int) $data['id']; ?></td>
                                        <td>
                                            <div class="request-items">
                                                <?php foreach ($daftarBarang as $item): ?>
                                                    <span><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                            <small class="request-submitted">Diajukan <?= htmlspecialchars($tanggalPengajuan, ENT_QUOTES, 'UTF-8'); ?></small>
                                        </td>
                                        <td class="rental-period"><?= htmlspecialchars($periodeSewa, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="status <?= $statusClass; ?>">
                                                <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                            <?php if (!empty($data['surat_peminjaman'])): ?>
                                                <a class="document-link" href="surat_pengajuan.php?id=<?= (int) $data['id']; ?>" target="_blank" rel="noopener">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/></svg>
                                                    Lihat PDF
                                                </a>
                                            <?php else: ?>
                                                <span class="document-unavailable">Belum tersedia</span>
                                            <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                            <?php if ($status === 'disetujui'): ?>
                                                <a class="document-link document-link-download" href="surat_penyewaan.php?id=<?= (int) $data['id']; ?>" target="_blank" rel="noopener">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 11v6m-3-3 3 3 3-3"/></svg>
                                                    Unduh Surat
                                                </a>
                                            <?php else: ?>
                                                <span class="document-unavailable">
                                                    <?= $status === 'menunggu' ? 'Menunggu disetujui' : 'Tidak tersedia'; ?>
                                                </span>
                                            <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr class="table-empty-filter" id="empty-filter-row" hidden>
                                    <td colspan="6">Tidak ada pengajuan dengan status ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-box">
                        <div class="empty-icon">▤</div>
                        <h3>Belum Ada Pengajuan</h3>
                        <p>
                            Kamu belum pernah mengajukan penyewaan barang.
                            Silakan lihat daftar barang yang tersedia.
                        </p>
                        <a href="barang.php" class="dashboard-button">
                            Lihat Daftar Barang →
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        </section>

        <?php include '../includes/footer.php'; ?>

    </main>

</div>

<script>
(() => {
    const filters = [...document.querySelectorAll('.status-filter')];
    const rows = [...document.querySelectorAll('.request-row')];
    const emptyRow = document.getElementById('empty-filter-row');

    filters.forEach((filter) => {
        filter.addEventListener('click', () => {
            const selectedStatus = filter.dataset.statusFilter;
            let visibleRows = 0;

            filters.forEach((button) => {
                const active = button === filter;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', String(active));
            });

            rows.forEach((row) => {
                const visible = selectedStatus === 'semua' || row.dataset.status === selectedStatus;
                row.hidden = !visible;
                if (visible) visibleRows += 1;
            });

            if (emptyRow) {
                emptyRow.hidden = visibleRows > 0;
            }
        });
        filter.setAttribute('aria-pressed', String(filter.classList.contains('is-active')));
    });
})();
</script>
</body>
</html>

<?php
$stmt->close();
?>
