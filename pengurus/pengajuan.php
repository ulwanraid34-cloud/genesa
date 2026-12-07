
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] !== 'pengurus') {
    header("Location: ../penyewa/dashboard.php");
    exit;
}

$sql = "SELECT
            p.id,
            p.tanggal_pengajuan,
            p.tanggal_mulai,
            p.tanggal_rencana_kembali,
            p.status,
            p.surat_peminjaman,
            u.nama AS nama_penyewa,
            u.no_hp,
            u.asal_instansi,
            u.asal_organisasi,
            GROUP_CONCAT(
                CONCAT(b.nama_barang, ' (', dp.jumlah, ')')
                ORDER BY b.nama_barang SEPARATOR ', '
            ) AS daftar_barang,
            SUM(dp.jumlah) AS jumlah,
            (
                SELECT k.catatan
                FROM keputusan k
                WHERE k.pengajuan_id = p.id
                  AND k.status_keputusan = 'ditolak'
                ORDER BY k.tanggal_keputusan DESC
                LIMIT 1
            ) AS alasan_penolakan
        FROM pengajuan p
        JOIN users u ON p.user_id = u.id
        JOIN detail_pengajuan dp ON p.id = dp.pengajuan_id
        JOIN barang b ON dp.barang_id = b.id
        GROUP BY p.id, p.tanggal_pengajuan, p.tanggal_mulai,
                 p.tanggal_rencana_kembali, p.status,
                 p.surat_peminjaman,
                 u.nama, u.no_hp, u.asal_instansi, u.asal_organisasi
        ORDER BY p.id DESC";

$result = $conn->query($sql);
if (!$result) {
    error_log('Gagal memuat daftar pengajuan: ' . $conn->error);
    die("Daftar pengajuan gagal dimuat. Silakan coba lagi.");
}

$pengajuanList = $result->fetch_all(MYSQLI_ASSOC);
$jumlahStatus = [
    'semua' => count($pengajuanList),
    'menunggu' => 0,
    'disetujui' => 0,
    'ditolak' => 0,
];
foreach ($pengajuanList as $pengajuan) {
    $status = strtolower((string) $pengajuan['status']);
    if (isset($jumlahStatus[$status])) {
        $jumlahStatus[$status]++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Masuk - UKM GENESA</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .application-toolbar { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px; }
        .application-toolbar h3 { margin: 0; }
        .application-controls { display: flex; flex: 1 1 580px; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 10px; }
        .status-filters { display: flex; flex-wrap: wrap; gap: 6px; }
        .status-filter { padding: 7px 10px; border: 1px solid #e6decb; border-radius: 999px; background: #fff; color: #536078; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
        .status-filter:hover, .status-filter.is-active { border-color: #b19264; background: #b19264; color: #fff; }
        .application-search { flex: 1 1 210px; max-width: 280px; }
        .application-search input { width: 100%; padding: 9px 12px; border: 1px solid #d8dce3; border-radius: 9px; font: inherit; font-size: 12px; }
        .application-search input:focus { border-color: #b19264; outline: 3px solid rgba(177,146,100,.15); }
        .table-wrapper { border-radius: 14px; }
        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 15px;
            font-family: "Plus Jakarta Sans", "Segoe UI", Arial, sans-serif;
            font-size: 12px;
        }
        th, td {
            padding: 11px 8px;
            border-bottom: 1px solid #ece8dc;
            text-align: left;
            vertical-align: middle;
            color: #4b5365;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }
        th {
            background: #f4eddc;
            color: #0e192b;
            font-size: 11px;
            font-weight: 700;
        }
        tbody tr { transition: background-color .15s ease; }
        tbody tr:hover { background: #fffdf8; }
        td:first-child { color: #0e192b; font-weight: 700; }
        .borrower-name { display: block; color: #17243b; font-size: 12px; font-weight: 800; }
        .borrower-details, .item-total { display: block; margin-top: 4px; color: #778195; font-size: 10px; line-height: 1.4; }
        .items-text { display: block; color: #27364e; }
        .whatsapp-link { display: inline-flex; align-items: center; justify-content: center; gap: 4px; max-width: 100%; padding: 6px 8px; border: 1px solid #b7dfc3; border-radius: 8px; background: #effaf2; color: #187443; font-size: 10px; font-weight: 700; line-height: 1.3; text-decoration: none; overflow-wrap: anywhere; }
        .whatsapp-link:hover { background: #e2f5e8; }
        .pdf-link { display: inline-flex; align-items: center; justify-content: center; padding: 6px 8px; border: 1px solid #d8c29d; border-radius: 7px; color: #806541; background: #fff; font-size: 10px; font-weight: 700; text-decoration: none; white-space: nowrap; }
        .pdf-link:hover { background: #fbf7ef; }
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            text-transform: capitalize;
        }
        .status-menunggu { background: #fff2d6; color: #a36b00; }
        .status-disetujui { background: #e0f7e9; color: #198754; }
        .status-ditolak { background: #fee5e5; color: #c0392b; }
        .status-lain { background: #f4eddc; color: #0e192b; }
        .status-reason { display: block; margin-top: 5px; color: #b42318; font-size: 10px; line-height: 1.4; white-space: pre-line; }
        .action-controls { display: flex; flex-wrap: wrap; gap: 5px; }
        .btn-approve, .btn-reject {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 29px;
            padding: 5px 7px;
            border: 1px solid transparent;
            border-radius: 7px;
            font: inherit;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-approve { border-color: #b7dfc3; background: #effaf2; color: #187443; }
        .btn-approve:hover { background: #e2f5e8; }
        .btn-reject { border-color: #f1c2c2; background: #fff2f2; color: #b42318; }
        .btn-reject:hover { background: #fee5e5; }
        .reject-details { position: relative; }
        .reject-details summary { list-style: none; }
        .reject-details summary::-webkit-details-marker { display: none; }
        .reject-form { position: absolute; z-index: 5; top: calc(100% + 6px); right: 0; width: 190px; padding: 8px; border: 1px solid #eee4df; border-radius: 9px; background: #fff; box-shadow: 0 5px 18px rgba(14,25,43,.08); }
        .reject-reason { display: block; width: 100%; margin-bottom: 7px; padding: 7px 8px; border: 1px solid #e4dfd2; border-radius: 7px; font: inherit; font-size: 11px; resize: vertical; }
        .btn-confirm-reject { width: 100%; padding: 7px 8px; border: 0; border-radius: 7px; background: #b94a48; color: #fff; font: inherit; font-size: 10px; font-weight: 700; cursor: pointer; }
        .date-range { display: block; color: #27364e; font-size: 11px; }
        .no-action { color: #9aa2ad; font-size: 16px; font-weight: 700; }
        .empty-results { color: #778195; text-align: center; }
        .message { color: green; margin-bottom: 15px; }
        @media (max-width: 900px) {
            .application-controls { flex-basis: 100%; justify-content: flex-start; }
            .application-search { max-width: none; }
            table { font-size: 11px; }
            th, td { padding: 9px 6px; }
        }
        @media (max-width: 620px) {
            .application-controls { align-items: stretch; }
            .application-search { flex-basis: 100%; }
            .status-filters { flex-basis: 100%; }
            .status-filter { flex: 1 1 auto; }
        }
    </style>
<link rel="stylesheet" href="../assets/css/pengurus.css?v=20261204-admin-footer">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <?php $halaman = 'pengajuan'; include '../includes/sidebar_pengurus.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-topbar">
            <h2>Pengajuan Masuk</h2>
        </header>

        <section class="dashboard-content">
            <div class="content-card">

                <div class="application-toolbar">
                    <h3>Daftar Pengajuan Penyewa</h3>
                    <div class="application-controls">
                        <div class="status-filters" role="group" aria-label="Filter status pengajuan">
                            <button type="button" class="status-filter is-active" data-status-filter="semua">
                                Semua (<?= $jumlahStatus['semua']; ?>)
                            </button>
                            <button type="button" class="status-filter" data-status-filter="menunggu">
                                Menunggu (<?= $jumlahStatus['menunggu']; ?>)
                            </button>
                            <button type="button" class="status-filter" data-status-filter="disetujui">
                                Disetujui (<?= $jumlahStatus['disetujui']; ?>)
                            </button>
                            <button type="button" class="status-filter" data-status-filter="ditolak">
                                Ditolak (<?= $jumlahStatus['ditolak']; ?>)
                            </button>
                        </div>
                        <label class="application-search">
                            <input id="application-search" type="search" placeholder="Cari nama penyewa atau barang..." aria-label="Cari nama penyewa atau barang">
                        </label>
                    </div>
                </div>

                <?php if (isset($_GET['pesan'])): ?>
                    <p class="message">
                        <?= htmlspecialchars($_GET['pesan'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <div class="table-wrapper">
                    <table>
                        <colgroup>
                            <col style="width: 4%">
                            <col style="width: 19%">
                            <col style="width: 14%">
                            <col style="width: 20%">
                            <col style="width: 12%">
                            <col style="width: 8%">
                            <col style="width: 10%">
                            <col style="width: 13%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Penyewa &amp; Asal</th>
                                <th>No. WhatsApp</th>
                                <th>Barang & Jumlah</th>
                                <th>Periode Sewa</th>
                                <th>Surat Resmi Penyewaan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if ($pengajuanList): ?>
                            <?php foreach ($pengajuanList as $no => $row): ?>
                                <?php
                                $nomorWhatsapp = preg_replace('/\D+/', '', (string)($row['no_hp'] ?? ''));
                                $status = strtolower((string) $row['status']);
                                $statusClass = [
                                    'menunggu' => 'status-menunggu',
                                    'disetujui' => 'status-disetujui',
                                    'ditolak' => 'status-ditolak',
                                ][$status] ?? 'status-lain';
                                if ($nomorWhatsapp !== '' && substr($nomorWhatsapp, 0, 1) === '0') {
                                    $nomorWhatsapp = '62' . substr($nomorWhatsapp, 1);
                                } elseif ($nomorWhatsapp !== '' && substr($nomorWhatsapp, 0, 1) === '8') {
                                    $nomorWhatsapp = '62' . $nomorWhatsapp;
                                }
                                $asalPenyewa = array_filter(
                                    [
                                        trim((string) ($row['asal_instansi'] ?? '')),
                                        trim((string) ($row['asal_organisasi'] ?? '')),
                                    ],
                                    static function ($nilai): bool {
                                        return $nilai !== '';
                                    }
                                );
                                $rincianAsal = $asalPenyewa
                                    ? implode(' • ', $asalPenyewa)
                                    : 'Asal belum diisi';
                                $periodeSewa = date('d/m/Y', strtotime($row['tanggal_mulai']))
                                    . ' – '
                                    . date('d/m/Y', strtotime($row['tanggal_rencana_kembali']));
                                $teksPencarian = implode(' ', [
                                    (string) $row['nama_penyewa'],
                                    $rincianAsal,
                                    (string) ($row['no_hp'] ?? ''),
                                    (string) $row['daftar_barang'],
                                    $periodeSewa,
                                ]);
                                ?>
                                <tr class="application-row"
                                    data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-search="<?= htmlspecialchars($teksPencarian, ENT_QUOTES, 'UTF-8'); ?>">
                                    <td><?= $no + 1; ?></td>
                                    <td>
                                        <strong class="borrower-name"><?= htmlspecialchars($row['nama_penyewa'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <small class="borrower-details"><?= htmlspecialchars($rincianAsal, ENT_QUOTES, 'UTF-8'); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($nomorWhatsapp !== ''): ?>
                                            <a class="whatsapp-link" href="https://wa.me/<?= rawurlencode($nomorWhatsapp); ?>" target="_blank" rel="noopener noreferrer">
                                                <span aria-hidden="true">💬</span>
                                                <?= htmlspecialchars($row['no_hp'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="items-text"><?= htmlspecialchars($row['daftar_barang'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <small class="item-total">Total: <?= (int) $row['jumlah']; ?> unit</small>
                                    </td>
                                    <td>
                                        <span class="date-range">
                                            <small>Mulai</small> <?= date('d/m/Y', strtotime($row['tanggal_mulai'])); ?><br>
                                            <small>Kembali</small> <?= date('d/m/Y', strtotime($row['tanggal_rencana_kembali'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['surat_peminjaman'])): ?>
                                            <a class="pdf-link" href="../penyewa/surat_pengajuan.php?id=<?= (int) $row['id']; ?>" target="_blank" rel="noopener noreferrer">📄 PDF</a>
                                        <?php else: ?>
                                            <small>Belum tersedia</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-pill <?= $statusClass; ?>">
                                            <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                        <?php if ($status === 'ditolak' && !empty($row['alasan_penolakan'])): ?>
                                            <small class="status-reason"><?= nl2br(htmlspecialchars($row['alasan_penolakan'], ENT_QUOTES, 'UTF-8')); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($status === 'menunggu'): ?>
                                            <div class="action-controls">
                                                <form method="POST" action="pengajuan_proses.php" onsubmit="return confirm('Setujui pengajuan ini?')">
                                                    <input type="hidden" name="pengajuan_id" value="<?= (int) $row['id']; ?>">
                                                    <input type="hidden" name="aksi" value="disetujui">
                                                    <button type="submit" class="btn-approve">✓ Setujui</button>
                                                </form>
                                                <details class="reject-details">
                                                    <summary class="btn-reject">✕ Tolak</summary>
                                                    <form class="reject-form" method="POST" action="pengajuan_proses.php" onsubmit="return confirm('Tolak pengajuan ini?')">
                                                        <input type="hidden" name="pengajuan_id" value="<?= (int) $row['id']; ?>">
                                                        <input type="hidden" name="aksi" value="ditolak">
                                                        <textarea class="reject-reason" name="catatan" maxlength="1000" rows="2" placeholder="Alasan penolakan" aria-label="Alasan penolakan" required></textarea>
                                                        <button type="submit" class="btn-confirm-reject">Konfirmasi Tolak</button>
                                                    </form>
                                                </details>
                                            </div>
                                        <?php else: ?>
                                            <span class="no-action" aria-label="Tidak ada aksi">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td class="empty-results" colspan="8">
                                    Belum ada pengajuan barang.
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr class="empty-results" id="no-filter-results" hidden>
                            <td colspan="8">Tidak ada pengajuan yang cocok dengan filter atau pencarian.</td>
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
    const filterButtons = Array.from(document.querySelectorAll('[data-status-filter]'));
    const rows = Array.from(document.querySelectorAll('.application-row'));
    const searchInput = document.getElementById('application-search');
    const noResults = document.getElementById('no-filter-results');
    let activeStatus = 'semua';

    if (!rows.length) {
        return;
    }

    function applyFilters() {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesStatus = activeStatus === 'semua' || row.dataset.status === activeStatus;
            const matchesSearch = (row.dataset.search || '').toLowerCase().includes(query);
            row.hidden = !(matchesStatus && matchesSearch);
            if (!row.hidden) {
                visibleCount++;
            }
        });

        noResults.hidden = visibleCount > 0;
    }

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeStatus = button.dataset.statusFilter;
            filterButtons.forEach((item) => item.classList.toggle('is-active', item === button));
            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);
})();
</script>
</body>
</html>

