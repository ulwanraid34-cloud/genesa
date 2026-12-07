
<?php
session_start();
require_once "config/koneksi.php";
require_once __DIR__ . "/includes/helper.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Variable to store error messages for the login form
$error = null;
// Menentukan path tujuan setelah login dengan memprioritaskan POST, lalu GET, lalu default
$next = get_next_path();

/**
 * Mengambil path tujuan setelah login dari POST atau GET, atau default kosong.
 * Dapat dikembangkan untuk validasi tambahan jika diperlukan.
 */
function get_next_path() {
    return tujuan_setelah_login($_POST['next'] ?? ($_GET['next'] ?? ''));
}
$next = tujuan_setelah_login($_POST['next'] ?? ($_GET['next'] ?? ''));

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === "" || $password === "") {
        $error = "Username dan password harus diisi.";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, nama, username, email, password, role
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {

            if (password_verify($password, $user['password'])) {

                // Membuat ID session baru
                session_regenerate_id(true);

                // Menyimpan identitas pengguna
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'] ?? '';
                $_SESSION['role'] = $user['role'];

                // Mengarahkan berdasarkan role
                if ($user['role'] === 'pengurus') {
                    header("Location: pengurus/dashboard.php");
                } else {
                    // Validasi $next agar hanya mengizinkan path internal
                    $safe_next = "penyewa/dashboard.php";
                    if (!empty($next) && preg_match('/^[a-zA-Z0-9_\-\/\.]+$/', $next) && strpos($next, '..') === false && strpos($next, '/') === 0) {
                        $safe_next = ltrim($next, '/');
                    }
                    header("Location: " . $safe_next);
                }

                exit;

            } else {
                $error = "Username atau password salah.";
            }

        } else {
            $error = "Username atau password salah.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UKM GENESA</title>
    <link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body class="auth-page">

<div class="auth-container">
    <div class="auth-card">

        <a class="auth-home-link" href="index.php">&larr; Kembali ke Beranda</a>
        <a class="auth-brand auth-brand-link" href="index.php" aria-label="UKM GENESA - kembali ke beranda">
            <img class="auth-logo" src="assets/img/logo-genesa-transparan.png" alt="">
            <h1>UKM GENESA</h1>
        </a>
        <h2>Login Akun</h2>
        <p>Silakan masuk untuk melanjutkan.</p>

<?php if ($error): ?>
    <div class="alert error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<form method="post" action="login.php">
    <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">

    <label for="username">Username</label>
    <input id="username" type="text" name="username" autocomplete="username" required>

    <label for="password">Password</label>
    <div class="password-field">
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false">
            <svg class="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-off-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 3.1-.5"/></svg>
        </button>
    </div>

    <button type="submit">Login</button>
</form>
<p>
    Belum punya akun?
    <a href="register.php">Daftar sekarang</a>
</p>
    </div>
</div>

<script>
const passwordInput = document.getElementById('password');
const passwordToggle = document.querySelector('.password-toggle');

passwordToggle.addEventListener('click', () => {
    const showPassword = passwordInput.type === 'password';
    passwordInput.type = showPassword ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(showPassword));
    passwordToggle.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});
</script>
</body>
</html>
