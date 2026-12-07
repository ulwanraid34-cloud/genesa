<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
if (($_SESSION['role'] ?? '') !== 'penyewa') {
    header("Location: ../pengurus/dashboard.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$pesanProfil = "";

$stmt = $conn->prepare("SELECT nama, username, email, no_hp, asal_instansi, asal_organisasi FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $emailAkun = $email === '' ? null : $email;
    $no_hp = trim($_POST['no_hp'] ?? '');
    $asal_instansi = trim($_POST['asal_instansi'] ?? '');
    $asal_organisasi = trim($_POST['asal_organisasi'] ?? '');

    if ($nama === '' || !preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username)) {
        $pesanProfil = "Nama wajib diisi dan username harus 3-50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesanProfil = "Format email tidak valid.";
    } else {
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
        $cek->bind_param("si", $username, $user_id);
        $cek->execute();
        $username_ada = $cek->get_result()->num_rows > 0;
        $cek->close();

        $email_ada = false;
        if ($email !== '') {
            $cek = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
            $cek->bind_param("si", $email, $user_id);
            $cek->execute();
            $email_ada = $cek->get_result()->num_rows > 0;
            $cek->close();
        }

        if ($username_ada) {
            $pesanProfil = "Username sudah digunakan akun lain.";
        } elseif ($email_ada) {
            $pesanProfil = "Email sudah digunakan akun lain.";
        } else {
            $stmt = $conn->prepare(
                "UPDATE users
                 SET nama = ?, username = ?, email = ?, no_hp = ?, asal_instansi = ?, asal_organisasi = ?
                 WHERE id = ?"
            );
            $stmt->bind_param("ssssssi", $nama, $username, $emailAkun, $no_hp, $asal_instansi, $asal_organisasi, $user_id);

            if ($stmt->execute()) {
                $_SESSION['nama'] = $nama;
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $emailAkun ?? '';
                $stmt->close();
                header("Location: profil.php?pesan=" . urlencode("Profil berhasil diperbarui"));
                exit;
            }
            $pesanProfil = "Gagal menyimpan perubahan. Silakan coba lagi.";
            $stmt->close();
        }
    }

    $user['nama'] = $nama;
    $user['username'] = $username;
    $user['email'] = $emailAkun;
    $user['no_hp'] = $no_hp;
    $user['asal_instansi'] = $asal_instansi;
    $user['asal_organisasi'] = $asal_organisasi;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profil - UKM GENESA</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:"Plus Jakarta Sans","Segoe UI",Arial,sans-serif;background:#f4f2ec;color:#121936}
.dashboard-layout{display:flex;min-height:100vh}
.sidebar{width:270px;background:#0e192b;color:#fff;padding:30px 18px;position:fixed;height:100vh}
.sidebar-brand{text-align:center;font-size:25px;font-weight:bold;margin-bottom:65px}
.sidebar-menu a{display:block;color:#fff;text-decoration:none;padding:17px 22px;margin-bottom:8px;border-radius:35px;font-size:15px}
.sidebar-menu a:hover,.sidebar-menu a.active{background:#b19264;color:#fff}
.sidebar-menu a span{margin-right:12px}
.logout-link{margin-top:35px}
.dashboard-main{margin-left:270px;width:calc(100% - 270px);padding:25px 35px}
.dashboard-topbar{background:#fff;padding:25px 30px;border-radius:0 0 28px 28px;margin:-25px -35px 35px}
.dashboard-topbar h2{font-size:26px}
.dashboard-content{width:100%;max-width:none;margin:0;display:grid;gap:22px}
.content-card{width:100%;background:#fff;padding:32px;border-radius:24px;box-shadow:0 5px 20px rgba(14,25,43,.04)}
.content-card h3{color:#0e192b;font-size:23px;margin-bottom:10px}
.subtitle{color:#6b7385;line-height:1.7;margin-bottom:28px}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 20px}
.form-group{min-width:0;margin-bottom:19px}
.form-group label{display:block;margin-bottom:9px;font-weight:bold;font-size:14px}
.form-group input{width:100%;padding:13px 15px;border:1px solid #e4dfd0;border-radius:11px;font:inherit;color:#121936;background:#fffdf8;outline:none}
.form-group input:focus{border-color:#b19264;box-shadow:0 0 0 3px rgba(177,146,100,.14)}
.form-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:28px}
.form-submit,.cancel-button{display:inline-block;padding:13px 22px;border:0;border-radius:11px;font-weight:bold;font-size:14px;text-decoration:none;cursor:pointer}
.form-submit{background:#b19264;color:#fff}.form-submit:hover{background:#95764a}.cancel-button{background:#f4eddc;color:#0e192b}
.error-message{background:#fee5e5;color:#c0392b;padding:14px;border-radius:10px;margin-bottom:22px;line-height:1.5}
.dashboard-topbar{display:flex;align-items:center;justify-content:space-between;gap:16px}
.back-link{color:#8a6c3e;text-decoration:none;font-size:14px;font-weight:700;white-space:nowrap}
.back-link:hover{text-decoration:underline}
@media(max-width:900px){.form-grid{grid-template-columns:1fr 1fr}.dashboard-main{padding:22px}}
@media(max-width:700px){.dashboard-layout{display:block}.sidebar{width:100%;height:auto;position:relative}.sidebar-brand{margin-bottom:25px}.dashboard-main{width:100%;margin:0;padding:20px}.dashboard-topbar{margin:0 0 20px;border-radius:18px;align-items:flex-start;flex-direction:column}.content-card{padding:22px}.form-grid{grid-template-columns:1fr}.back-link{font-size:13px}}
</style>
<link rel="stylesheet" href="../assets/css/penyewa.css">
<link rel="stylesheet" href="../assets/css/site-footer.css?v=20261205-footer-layout">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body>
<div class="dashboard-layout">
<?php $halaman = 'profil'; include '../includes/sidebar_penyewa.php'; ?>
<main class="dashboard-main">
    <header class="dashboard-topbar">
        <h2>Edit Profil Saya</h2>
        <a class="back-link" href="profil.php">← Kembali ke Profil Saya</a>
    </header>
    <section class="dashboard-content">
        <div class="content-card">
            <h3>Ubah Informasi Profil</h3>
            <p class="subtitle">Perbarui informasi akun kamu melalui formulir di bawah ini.</p>
            <?php if ($pesanProfil !== ''): ?>
                <div class="error-message"><?= htmlspecialchars($pesanProfil, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input id="nama" type="text" name="nama" value="<?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input id="username" type="text" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" value="<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email (opsional)</label>
                        <input id="email" type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="no_hp">Nomor HP</label>
                        <input id="no_hp" type="text" name="no_hp" value="<?= htmlspecialchars($user['no_hp'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: 0812xxxx">
                    </div>
                    <div class="form-group">
                        <label for="asal_instansi">Asal Instansi / Universitas</label>
                        <input id="asal_instansi" type="text" name="asal_instansi" maxlength="150" value="<?= htmlspecialchars($user['asal_instansi'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: Universitas Negeri Semarang">
                    </div>
                    <div class="form-group">
                        <label for="asal_organisasi">Asal Organisasi</label>
                        <input id="asal_organisasi" type="text" name="asal_organisasi" maxlength="150" value="<?= htmlspecialchars($user['asal_organisasi'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: BEM Fakultas Teknik">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="form-submit">✓ Simpan Perubahan</button>
                    <a href="profil.php" class="cancel-button">Batal</a>
                </div>
            </form>
        </div>
    </section>
    <?php include '../includes/footer.php'; ?>
</main>
</div>
</body>
</html>
