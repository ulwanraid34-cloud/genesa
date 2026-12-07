<?php
session_start();
require_once __DIR__ . "/config/koneksi.php";
require_once __DIR__ . "/config/registrasi.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $asal_instansi = trim($_POST['asal_instansi'] ?? '');
    $asal_organisasi = trim($_POST['asal_organisasi'] ?? '');
    $role = $_POST['role'] ?? 'penyewa';
    $kode_pengurus = trim($_POST['kode_pengurus'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (!in_array($role, ['penyewa', 'pengurus'], true)) {
        $error = "Pilihan jenis akun tidak valid.";
    } elseif ($nama === "" || $username === "" || $password === "") {
        $error = "Nama, username, dan password wajib diisi.";
    } elseif (!preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username)) {
        $error = "Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.";
    } elseif ($role === 'penyewa' && ($asal_instansi === '' || $asal_organisasi === '')) {
        $error = "Asal instansi dan organisasi wajib diisi untuk penyewa.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } elseif ($role === 'pengurus' && !hash_equals(KODE_UNDANGAN_PENGURUS, $kode_pengurus)) {
        $error = "Kode undangan pengurus salah.";
    } else {
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = "Username sudah digunakan.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO users (nama, username, email, password, no_hp, asal_instansi, asal_organisasi, role)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $instansiAkun = $role === 'penyewa' ? $asal_instansi : null;
            $organisasiAkun = $role === 'penyewa' ? $asal_organisasi : null;
            $emailAkun = null;
            $stmt->bind_param("ssssssss", $nama, $username, $emailAkun, $hash, $no_hp, $instansiAkun, $organisasiAkun, $role);

            if ($stmt->execute()) {
                $success = "Pendaftaran sebagai " . ($role === 'pengurus' ? 'pengurus' : 'penyewa') . " berhasil. Silakan login.";
            } else {
                $error = "Pendaftaran gagal. Silakan coba lagi.";
            }
            $stmt->close();
        }
        $cek->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - UKM GENESA</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <style>
        .auth-card.register-card { max-width: 680px; padding: 34px 38px; }
        .register-card .auth-brand { margin-bottom: 12px; }
        .register-card > p { margin-bottom: 18px; }
        .register-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; }
        .register-field { min-width: 0; }
        .register-field-full { grid-column: 1 / -1; }
        .register-grid .register-field label { margin: 0 0 7px; }
        .register-grid .register-field input,
        .register-grid .register-field select { min-height: 43px; }
        #asalPenyewaGroup { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; }
        .register-grid button { grid-column: 1 / -1; margin-top: 5px; }
        .register-card .auth-link { margin: 16px 0 0; }
        .register-card .auth-link a { color: #8d6f43; font-weight: 800; text-decoration: none; }
        .register-card .auth-link a:hover { text-decoration: underline; }
        @media (max-width: 600px) {
            .auth-card.register-card { padding: 25px 22px; }
            .register-grid, #asalPenyewaGroup { grid-template-columns: minmax(0, 1fr); }
            .register-field-full, .register-grid button { grid-column: auto; }
        }
    </style>
</head>
<body class="auth-page">
<div class="auth-container">
    <div class="auth-card register-card">
        <a class="auth-brand auth-brand-link" href="index.php" aria-label="UKM GENESA - kembali ke beranda">
            <img class="auth-logo" src="assets/img/logo-genesa-transparan.png" alt="">
            <h1>UKM GENESA</h1>
        </a>
        <h2>Daftar Akun</h2>
        <p>Buat akun sebagai penyewa atau pengurus.</p>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success">
                <?= htmlspecialchars($success) ?><br>
                <a href="login.php">Login sekarang</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="register-grid">
                <div class="register-field register-field-full">
                    <label for="role">Daftar Sebagai</label>
                    <select id="role" name="role" required>
                        <option value="penyewa" <?= (($_POST['role'] ?? 'penyewa') === 'penyewa') ? 'selected' : '' ?>>Penyewa</option>
                        <option value="pengurus" <?= (($_POST['role'] ?? '') === 'pengurus') ? 'selected' : '' ?>>Pengurus</option>
                    </select>
                </div>

                <div class="register-field">
                    <label for="nama">Nama Lengkap</label>
                    <input id="nama" type="text" name="nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
                </div>

                <div class="register-field">
                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                </div>

                <div class="register-field register-field-full">
                    <label for="no_hp">Nomor HP / WhatsApp</label>
                    <input id="no_hp" type="text" name="no_hp" placeholder="Contoh: 0812xxxx" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
                </div>

                <div id="asalPenyewaGroup" class="register-field-full">
                    <div class="register-field">
                        <label for="asal_instansi">Asal Instansi / Universitas</label>
                        <input id="asal_instansi" type="text" name="asal_instansi" maxlength="150" value="<?= htmlspecialchars($_POST['asal_instansi'] ?? '') ?>" required>
                    </div>
                    <div class="register-field">
                        <label for="asal_organisasi">Asal Organisasi</label>
                        <input id="asal_organisasi" type="text" name="asal_organisasi" maxlength="150" value="<?= htmlspecialchars($_POST['asal_organisasi'] ?? '') ?>" required>
                    </div>
                </div>

                <div id="kodePengurusGroup" class="register-field register-field-full" style="display:none;">
                    <label for="kode_pengurus">Kode Undangan Pengurus</label>
                    <input id="kode_pengurus" type="password" name="kode_pengurus" autocomplete="off" placeholder="Masukkan kode undangan">
                    <small class="form-note">Kode ini hanya diberikan kepada pengurus UKM GENESA.</small>
                </div>

                <div class="register-field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" minlength="8" required>
                </div>

                <div class="register-field">
                    <label for="konfirmasi">Konfirmasi Password</label>
                    <input id="konfirmasi" type="password" name="konfirmasi" minlength="8" required>
                </div>

                <button type="submit">Daftar Sekarang</button>
            </div>
        </form>

        <p class="auth-link">Sudah punya akun? <a href="login.php">Login</a></p>
    </div>
</div>
<script>
const pilihanRole = document.getElementById('role');
const grupKode = document.getElementById('kodePengurusGroup');
const inputKode = document.getElementById('kode_pengurus');
const grupAsalPenyewa = document.getElementById('asalPenyewaGroup');
const inputAsalInstansi = document.getElementById('asal_instansi');
const inputAsalOrganisasi = document.getElementById('asal_organisasi');

function aturKodePengurus() {
    const pengurus = pilihanRole.value === 'pengurus';
    grupKode.style.display = pengurus ? 'block' : 'none';
    inputKode.required = pengurus;
    if (!pengurus) inputKode.value = '';
    grupAsalPenyewa.style.display = pengurus ? 'none' : 'grid';
    inputAsalInstansi.required = !pengurus;
    inputAsalOrganisasi.required = !pengurus;
    if (pengurus) {
        inputAsalInstansi.value = '';
        inputAsalOrganisasi.value = '';
    }
}
pilihanRole.addEventListener('change', aturKodePengurus);
aturKodePengurus();
</script>
</body>
</html>
