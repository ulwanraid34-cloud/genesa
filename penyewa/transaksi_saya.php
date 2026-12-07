<?php
session_start(); require_once '../config/koneksi.php';
if(!isset($_SESSION['user_id'])){header('Location: ../login.php');exit;}
if(($_SESSION['role']??'')!=='penyewa'){header('Location: ../pengurus/dashboard.php');exit;}
require_once '../includes/helper.php'; perbarui_status_terlambat($conn);
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT p.id,p.tanggal_mulai,p.tanggal_rencana_kembali,t.tanggal_pengembalian,t.status_transaksi,t.catatan_pengembalian FROM pengajuan p JOIN transaksi t ON t.pengajuan_id=p.id WHERE p.user_id=? ORDER BY t.id DESC");
$stmt->bind_param('i',$uid);$stmt->execute();$res=$stmt->get_result();
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Transaksi Saya - UKM GENESA</title><style>
* { box-sizing: border-box; }
body { margin: 0; font-family: "Plus Jakarta Sans", "Segoe UI", Arial, sans-serif; background: #f4f2ec; color: #121936; }
.dashboard-layout { display: flex; min-height: 100vh; }
.sidebar { width: 270px; background: #0e192b; color: #fff; padding: 30px 18px; position: fixed; height: 100vh; }
.sidebar-brand { text-align: center; font-size: 25px; font-weight: bold; margin-bottom: 55px; }
.sidebar-menu a { display: block; color: #fff; text-decoration: none; padding: 15px 20px; margin-bottom: 8px; border-radius: 30px; }
.sidebar-menu a:hover,.sidebar-menu a.active { background: #b19264; color: #fff; }
.dashboard-main { margin-left: 270px; width: calc(100% - 270px); padding: 25px 35px; }
.dashboard-topbar { background: #fff; padding: 25px 30px; border-radius: 0 0 25px 25px; margin: -25px -35px 30px; }
.content-card { background: #fff; padding: 28px; border-radius: 22px; }
.table-wrap { overflow-x: auto; }
table { width: 100%; min-width: 880px; border-collapse: collapse; }
th,td { padding: 13px; border-bottom: 1px solid #eee; text-align: left; vertical-align: middle; font-size: 14px; }
th { background: #f4eddc; color: #0e192b; font-size: 13px; }
.application-number { color: #0e192b; font-weight: 800; white-space: nowrap; }
.date-cell { white-space: nowrap; }
.date-late { color: #b42318; font-weight: 700; }
.status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 6px 10px; border-radius: 999px; font-size: 12px; font-weight: 800; white-space: nowrap; }
.status-badge svg { width: 14px; height: 14px; }
.status-complete { background: #e8f5ed; color: #26734d; }
.status-problem { background: #fde9e8; color: #b42318; }
.status-late { background: #fff2dd; color: #95651d; }
.status-other { background: #edf0f5; color: #536078; }
.document-actions { display: flex; flex-wrap: wrap; gap: 7px; }
.document-btn { display: inline-flex; align-items: center; gap: 6px; min-height: 34px; padding: 7px 10px; border: 1px solid; border-radius: 8px; background: #fff; font: inherit; font-size: 12px; font-weight: 700; line-height: 1.2; text-decoration: none; white-space: nowrap; transition: background .18s, border-color .18s; }
.document-btn svg { width: 15px; height: 15px; flex: 0 0 15px; }
.document-btn-rental { border-color: #b19264; color: #806541; }
.document-btn-rental:hover { background: #fbf7ef; }
.document-btn-return { border-color: #b7d5c1; color: #26734d; }
.document-btn-return:hover { background: #f0f8f2; }
.document-btn:disabled { border-color: #e1e4e8; background: #f4f5f6; color: #9aa2ad; cursor: not-allowed; }
.muted { color: #777; font-size: 13px; }
@media(max-width:700px) {
    .dashboard-layout { display: block; }
    .sidebar { position: relative; width: 100%; height: auto; }
    .dashboard-main { margin: 0; width: 100%; padding: 20px; }
    .dashboard-topbar { margin: 0 0 20px; border-radius: 18px; }
    .content-card { padding: 18px; }
}
</style><link rel="stylesheet" href="../assets/css/penyewa.css"><link rel="stylesheet" href="../assets/css/site-footer.css?v=20261205-footer-layout">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body>
<div class="dashboard-layout">
    <?php $halaman = 'transaksi'; include '../includes/sidebar_penyewa.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <h2>Surat &amp; Pengembalian Saya</h2>
            <p class="muted">Unduh surat setelah disetujui dan bukti setelah pengembalian dicatat pengurus.</p>
        </header>

        <section class="content-card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No. Pengajuan</th>
                            <th>Tanggal Penggunaan</th>
                            <th>Rencana Kembali</th>
                            <th>Pengembalian Aktual</th>
                            <th>Status</th>
                            <th>Dokumen</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($res->num_rows): ?>
                        <?php while ($r = $res->fetch_assoc()): ?>
                            <?php
                                $status = strtolower((string) $r['status_transaksi']);
                                $tanggalRencana = $r['tanggal_rencana_kembali'];
                                $tanggalAktual = $r['tanggal_pengembalian'];
                                $hariTerlambat = 0;
                                if ($tanggalAktual && $tanggalRencana) {
                                    $hariTerlambat = max(0, (int) floor((strtotime($tanggalAktual) - strtotime($tanggalRencana)) / 86400));
                                }
                                $tanggalTerlambat = $hariTerlambat > 0;

                                if ($status === 'selesai') {
                                    $statusClass = 'status-complete';
                                } elseif ($status === 'bermasalah') {
                                    $statusClass = 'status-problem';
                                } elseif ($status === 'terlambat') {
                                    $statusClass = 'status-late';
                                } else {
                                    $statusClass = 'status-other';
                                }

                                $statusTooltip = '';
                                if ($status === 'bermasalah') {
                                    $statusTooltip = trim((string) ($r['catatan_pengembalian'] ?? ''));
                                    if ($tanggalTerlambat) {
                                        $statusTooltip = "Terlambat {$hariTerlambat} hari. " . $statusTooltip;
                                    }
                                    if ($statusTooltip === '') {
                                        $statusTooltip = 'Ada masalah pada kondisi barang saat pengembalian.';
                                    }
                                } elseif ($status === 'terlambat') {
                                    $statusTooltip = 'Barang belum dikembalikan sesuai tanggal rencana.';
                                }

                                $tanggalPenggunaanTampil = $r['tanggal_mulai']
                                    ? date('d/m/Y', strtotime($r['tanggal_mulai']))
                                    : '-';
                                $tanggalRencanaTampil = $tanggalRencana
                                    ? date('d/m/Y', strtotime($tanggalRencana))
                                    : '-';
                                $tanggalAktualTampil = $tanggalAktual
                                    ? date('d/m/Y', strtotime($tanggalAktual))
                                    : '-';
                            ?>
                            <tr>
                                <td class="application-number">#<?= (int) $r['id']; ?></td>
                                <td class="date-cell"><?= htmlspecialchars($tanggalPenggunaanTampil, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="date-cell"><?= htmlspecialchars($tanggalRencanaTampil, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="date-cell <?= $tanggalTerlambat ? 'date-late' : ''; ?>">
                                    <?= htmlspecialchars($tanggalAktualTampil, ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $statusClass; ?>" title="<?= htmlspecialchars($statusTooltip, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php if ($status === 'bermasalah'): ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                                        <?php endif; ?>
                                        <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="document-actions">
                                        <a class="document-btn document-btn-rental" href="surat_penyewaan.php?id=<?= (int) $r['id']; ?>" target="_blank" rel="noopener">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/></svg>
                                            Surat Sewa
                                        </a>
                                        <?php if ($tanggalAktual): ?>
                                            <a class="document-btn document-btn-return" href="bukti_pengembalian.php?id=<?= (int) $r['id']; ?>" target="_blank" rel="noopener">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/></svg>
                                                Bukti Kembali
                                            </a>
                                        <?php else: ?>
                                            <button class="document-btn document-btn-return" type="button" disabled title="Dokumen tersedia setelah pengembalian dicatat pengurus.">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/></svg>
                                                Bukti Kembali
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">Belum ada transaksi yang disetujui.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </main>
</div>
</body>
</html>
<?php $stmt->close(); ?>
