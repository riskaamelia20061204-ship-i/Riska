<?php
/**
 * KasKita - Proses Logout
 * File: logout.php
 */
require_once __DIR__ . '/config.php';

// Hapus semua data sesi
$_SESSION = [];

// Hapus cookie sesi
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Hancurkan sesi
session_destroy();

// Mulai sesi baru dengan ID baru untuk pesan flash
session_start();
session_regenerate_id(true);
setFlash('info', 'Anda telah berhasil keluar dari akun.');

header("Location: login.php");
exit;

