<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth.php";

wajib_login("../login.php");

$role = $_SESSION['role'] ?? '';
if ($role !== 'penyewa') {
    if ($role === 'pengurus') {
        header("Location: ../pengurus/dashboard.php");
    } else {
        header("Location: ../login.php");
    }
    exit;
}

$user_id = (int) ($_SESSION['user_id'] ?? 0);

// Menghitung jumlah barang aktif
$query_barang = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM barang WHERE status_barang = 'aktif'"
);
$data_barang = $query_barang ? mysqli_fetch_assoc($query_barang) : ['total' => 0];

// Menghitung jumlah pengajuan milik penyewa
$stmt_pengajuan = $conn->prepare("SELECT COUNT(*) AS total FROM pengajuan WHERE user_id = ?");
$stmt_pengajuan->bind_param("i", $user_id);
$stmt_pengajuan->execute();
$data_pengajuan = $stmt_pengajuan->get_result()->fetch_assoc() ?? ['total' => 0];
$stmt_pengajuan->close();

// Menghitung pengajuan milik penyewa yang masih menunggu
$stmt_menunggu = $conn->prepare(
    "SELECT COUNT(*) AS total FROM pengajuan WHERE user_id = ? AND status = 'menunggu'"
);
$stmt_menunggu->bind_param("i", $user_id);
$stmt_menunggu->execute();
$data_menunggu = $stmt_menunggu->get_result()->fetch_assoc() ?? ['total' => 0];
$stmt_menunggu->close();

$stmt_terbaru = $conn->prepare(
    "SELECT p.id, p.tanggal_mulai, p.status,
            GROUP_CONCAT(
                CONCAT(b.nama_barang, ' (', d.jumlah, ')')
                ORDER BY b.nama_barang SEPARATOR ', '
            ) AS daftar_barang
     FROM pengajuan p
     JOIN detail_pengajuan d ON p.id = d.pengajuan_id
     JOIN barang b ON d.barang_id = b.id
     WHERE p.user_id = ?
     GROUP BY p.id, p.tanggal_mulai, p.status
     ORDER BY p.id DESC
     LIMIT 3"
);
if (!$stmt_terbaru) {
    die("Gagal menyiapkan daftar pengajuan terbaru: " . $conn->error);
}
$stmt_terbaru->bind_param("i", $user_id);
$stmt_terbaru->execute();
$pengajuan_terbaru = $stmt_terbaru->get_result();

$nama = $_SESSION['nama'] ?? 'Penyewa';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Penyewa - UKM GENESA</title>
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
    gap: 30px;
    padding: 34px 38px;
    border-radius: 24px;
    background: linear-gradient(120deg, #0e192b 0%, #243754 100%);
    color: #fff;
    box-shadow: 0 10px 24px rgba(14, 25, 43, .12);
}

.welcome-copy {
    flex: 1;
    min-width: 0;
}

.welcome-box h2 {
    margin-bottom: 10px;
    color: #fff;
    font-size: 25px;
}

.welcome-box p {
    max-width: 740px;
    color: #d7deea;
    font-size: 14px;
    line-height: 1.7;
}

/* STATISTICS */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.stat-card {
    background: white;
    padding: 28px;
    border-radius: 24px;
    box-shadow: 0 5px 20px rgba(14,25,43,.04);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 15px;
    background: #f4eddc;
    color: #0e192b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    margin-bottom: 18px;
}

.stat-card p {
    color: #6b7385;
    font-size: 14px;
    margin-bottom: 12px;
}

.stat-card h3 {
    font-size: 32px;
    color: #0e192b;
}

.content-card {
    background: white;
    padding: 24px;
    border: 1px solid #ece9e2;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(14,25,43,.04);
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 16px;
}

.card-heading h3 {
    margin-bottom: 5px;
    color: #17243b;
    font-size: 18px;
}

.card-heading p {
    color: #6b7385;
    font-size: 13px;
}

.dashboard-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    padding: 13px 20px;
    border-radius: 11px;
    background: #b19264;
    color: #fff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
    transition: background .2s, transform .2s;
}

.dashboard-button:hover {
    background: #95764a;
    transform: translateY(-1px);
}

.recent-table-wrap {
    overflow-x: auto;
}

.recent-table {
    width: 100%;
    min-width: 520px;
    border-collapse: collapse;
}

.recent-table th,
.recent-table td {
    padding: 13px 12px;
    border-bottom: 1px solid #ece9e2;
    text-align: left;
    vertical-align: middle;
}

.recent-table th {
    background: #f4eddc;
    color: #27364e;
    font-size: 12px;
    font-weight: 800;
}

.recent-table td {
    color: #536078;
    font-size: 13px;
    line-height: 1.5;
}

.recent-table td:first-child {
    color: #17243b;
    font-weight: 700;
}

.recent-table tbody tr:last-child td {
    border-bottom: 0;
}

.request-status {
    display: inline-flex;
    align-items: center;
    padding: 5px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.request-status-pending {
    background: #fff2dd;
    color: #95651d;
}

.request-status-approved {
    background: #e8f5ed;
    color: #26734d;
}

.request-status-rejected {
    background: #fde9e8;
    color: #a33c3c;
}

.request-status-other {
    background: #edf0f5;
    color: #536078;
}

.recent-empty {
    padding: 22px 10px;
    color: #6b7385;
    font-size: 14px;
    text-align: center;
}

.recent-empty a,
.view-all-link {
    color: #8b6a36;
    font-weight: 800;
    text-decoration: none;
}

.recent-empty a:hover,
.view-all-link:hover {
    text-decoration: underline;
}

.view-all-link {
    flex: 0 0 auto;
    font-size: 13px;
    white-space: nowrap;
}

/* RESPONSIVE */
@media(max-width: 950px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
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

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .welcome-box {
        align-items: flex-start;
        flex-direction: column;
        padding: 25px;
    }

    .dashboard-button {
        width: 100%;
    }

    .content-card {
        padding: 18px;
    }

    .card-heading {
        align-items: flex-start;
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
    <?php $halaman = 'dashboard'; include '../includes/sidebar_penyewa.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="dashboard-main">

        <header class="dashboard-topbar">
            <h2>Dashboard Penyewa</h2>
            <div class="user-info">
                Halo, <strong><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
        </header>

        <section class="dashboard-content">

            <!-- SAMBUTAN -->
            <div class="welcome-box">
                <div class="welcome-copy">
                    <h2>Selamat Datang, <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>!</h2>
                    <p>
                        Selamat datang di layanan penyewaan perlengkapan seni UKM GENESA.
                        Jelajahi katalog, ajukan barang yang kamu perlukan, dan pantau status
                        pengajuanmu dari satu tempat.
                    </p>
                </div>
                <a href="barang.php" class="dashboard-button">Lihat Daftar Barang →</a>
            </div>

            <!-- STATISTIK -->
            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon">▣</div>
                    <p>Total Barang Aktif</p>
                    <h3><?= (int) ($data_barang['total'] ?? 0); ?></h3>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">▤</div>
                    <p>Total Pengajuan Saya</p>
                    <h3><?= (int) ($data_pengajuan['total'] ?? 0); ?></h3>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">◷</div>
                    <p>Pengajuan Menunggu</p>
                    <h3><?= (int) ($data_menunggu['total'] ?? 0); ?></h3>
                </div>

            </div>

            <div class="content-card">
                <div class="card-heading">
                    <div>
                        <h3>Pengajuan Terakhir Saya</h3>
                        <p>Pantau status tiga pengajuan terbarumu.</p>
                    </div>
                    <a class="view-all-link" href="pengajuan_saya.php">Lihat Semua →</a>
                </div>

                <?php if ($pengajuan_terbaru->num_rows > 0): ?>
                    <div class="recent-table-wrap">
                        <table class="recent-table">
                            <thead>
                                <tr>
                                    <th>Barang</th>
                                    <th>Tanggal Sewa</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pengajuan = $pengajuan_terbaru->fetch_assoc()): ?>
                                    <?php
                                        $statusKey = strtolower((string) $pengajuan['status']);
                                        if ($statusKey === 'menunggu') {
                                            $statusClass = 'request-status-pending';
                                        } elseif (in_array($statusKey, ['disetujui', 'selesai'], true)) {
                                            $statusClass = 'request-status-approved';
                                        } elseif ($statusKey === 'ditolak') {
                                            $statusClass = 'request-status-rejected';
                                        } else {
                                            $statusClass = 'request-status-other';
                                        }
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($pengajuan['daftar_barang'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($pengajuan['tanggal_mulai'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="request-status <?= $statusClass; ?>">
                                                <?= htmlspecialchars(ucfirst((string) $pengajuan['status']), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="recent-empty">
                        Belum ada pengajuan. <a href="barang.php">Lihat katalog barang →</a>
                    </div>
                <?php endif; ?>
            </div>

        </section>

        <?php include '../includes/footer.php'; ?>

    </main>

</div>

</body>
</html>
<?php $stmt_terbaru->close(); ?>