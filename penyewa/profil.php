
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

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT nama, username, email, no_hp, asal_instansi, asal_organisasi, role, created_at
     FROM users WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Data profil tidak ditemukan.");
}

$inisial = strtoupper(substr($user['nama'], 0, 1));
$tanggal = date('d F Y', strtotime($user['created_at']));
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil Saya - UKM GENESA</title>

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

.layout {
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

.logo {
    text-align: center;
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 65px;
}

.menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 17px 22px;
    margin-bottom: 8px;
    border-radius: 35px;
    font-size: 15px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: white;
    color: #121936;
}

.menu a span {
    margin-right: 12px;
}

/* MAIN */
.main {
    margin-left: 270px;
    width: calc(100% - 270px);
    padding: 25px 35px;
}

.header {
    background: white;
    padding: 25px 30px;
    border-radius: 0 0 28px 28px;
    margin: -25px -35px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    font-size: 27px;
}

.header small {
    color: #8a93a5;
}

/* PROFILE CARD */
.profile-card {
    display: grid;
    grid-template-columns: 125px minmax(0, 1fr);
    align-items: start;
    gap: 28px;
    background: white;
    border: 1px solid #ece9e2;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(14,25,43,.04);
}

.avatar {
    width: 112px;
    height: 112px;
    border-radius: 50%;
    background: linear-gradient(135deg, #c9ae7c, #0e192b);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 46px;
    font-weight: bold;
}

.profile-info {
    min-width: 0;
}

.profile-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
}

.profile-heading h2 {
    margin-bottom: 5px;
    color: #0e192b;
    font-size: 24px;
}

.profile-heading p {
    color: #778195;
    font-size: 13px;
}

.profile-details-grid,
.account-details-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px 20px;
}

.profile-field {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 6px;
}

.profile-field > span:first-child {
    color: #8390a3;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.profile-field strong {
    color: #27364e;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.status {
    align-self: flex-start;
    display: inline-flex;
    padding: 5px 10px;
    border-radius: 999px;
    background: #e5f8ed;
    color: #198754;
    font-size: 12px;
    font-weight: 800;
}

.edit-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 40px;
    padding: 10px 15px;
    border-radius: 10px;
    background: #b19264;
    color: white;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

.edit-btn:hover {
    background: #95764a;
}

.account-section {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #ece9e2;
}

.account-section h3 {
    margin-bottom: 15px;
    color: #17243b;
    font-size: 16px;
}

.account-details-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

/* RESPONSIVE */
@media(max-width: 850px) {
    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
        width: calc(100% - 210px);
        padding: 20px;
    }

    .profile-details-grid,
    .account-details-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media(max-width: 600px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .layout {
        display: block;
    }

    .main {
        width: 100%;
        margin: 0;
    }

    .profile-card { grid-template-columns: 1fr; padding: 22px; }
    .profile-details-grid,
    .account-details-grid { grid-template-columns: 1fr; }
    .profile-heading { align-items: flex-start; }

    .header {
        margin: 0 0 20px;
        border-radius: 15px;
    }

    .avatar {
        width: 120px;
        height: 120px;
        min-width: 120px;
        font-size: 45px;
    }
}
</style>
<link rel="stylesheet" href="../assets/css/penyewa.css">
<link rel="stylesheet" href="../assets/css/site-footer.css?v=20261205-footer-layout">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <?php $halaman = 'profil'; include '../includes/sidebar_penyewa.php'; ?>

    <!-- KONTEN -->
    <main class="main dashboard-main">

        <header class="header">
            <h1>Profil Saya</h1>
            <small>UKM GENESA</small>
        </header>

        <?php if (isset($_GET['pesan'])): ?>
            <div style="background:#e5f8ed;color:#198754;padding:14px 18px;border-radius:12px;margin-bottom:20px;">
                <?= htmlspecialchars($_GET['pesan'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- KARTU PROFIL -->
        <section class="profile-card">
            <div class="avatar"><?= htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8'); ?></div>

            <div class="profile-info">
                <div class="profile-heading">
                    <div>
                        <h2><?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p>Profil anggota UKM GENESA</p>
                    </div>
                    <a href="edit_profil.php" class="edit-btn">✎ Edit Profil</a>
                </div>

                <div class="profile-details-grid">
                    <div class="profile-field">
                        <span>Tanggal Bergabung</span>
                        <strong><?= htmlspecialchars($tanggal, ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Username</span>
                        <strong><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Email</span>
                        <strong><?= htmlspecialchars($user['email'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Nomor HP</span>
                        <strong><?= htmlspecialchars($user['no_hp'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Asal Instansi</span>
                        <strong><?= htmlspecialchars($user['asal_instansi'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Asal Organisasi</span>
                        <strong><?= htmlspecialchars($user['asal_organisasi'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Status Akun</span>
                        <strong><span class="status">Aktif</span></strong>
                    </div>
                </div>

                <div class="account-section">
                    <h3>Informasi Akun</h3>
                    <div class="account-details-grid">
                        <div class="profile-field">
                            <span>Jenis Akun</span>
                            <strong>Penyewa</strong>
                        </div>
                        <div class="profile-field">
                            <span>Organisasi</span>
                            <strong>UKM GENESA</strong>
                        </div>
                        <div class="profile-field">
                            <span>ID Pengguna</span>
                            <strong><?= (int) $user_id; ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php include '../includes/footer.php'; ?>

    </main>
</div>

</body>
</html>
