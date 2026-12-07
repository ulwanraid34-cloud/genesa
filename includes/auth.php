<?php
/**
 * Helper autentikasi opsional untuk halaman yang ingin memakai guard terpusat.
 * Panggil setelah session_start().
 */
function wajib_login(string $tujuan = '../login.php'): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . $tujuan);
        exit;
    }
}

function wajib_role(string $role, string $tujuan_lain): void
{
    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . $tujuan_lain);
        exit;
    }
}
