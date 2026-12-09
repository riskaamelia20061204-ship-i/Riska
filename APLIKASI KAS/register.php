<?php
/**
 * KasKita - Registrasi Pengguna Baru
 * File: register.php
 */
require_once __DIR__ . '/config.php';
requireGuest();

$error = '';
$success = '';
$username = '';
$namaLengkap = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Validasi keamanan formulir gagal (CSRF). Silakan segarkan halaman.';
    } else {
        $username    = trim($_POST['username'] ?? '');
        $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $password    = trim($_POST['password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        if (empty($username) || empty($namaLengkap) || empty($password)) {
            $error = 'Harap isi semua kolom yang wajib.';
        } elseif (strlen($username) < 4) {
            $error = 'Username minimal 4 karakter alfanumerik.';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter demi keamanan.';
        } elseif ($password !== $confirmPass) {
            $error = 'Konfirmasi password tidak cocok.';
        } elseif (!$dbConnected) {
            $error = 'Database belum terhubung. Jalankan setup terlebih dahulu.';
        } else {
            try {
                // Cek username sudah dipakai atau belum
                $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
                $stmtCheck->execute(['username' => $username]);
                if ($stmtCheck->fetch()) {
                    $error = 'Username sudah digunakan oleh akun lain. Silakan pilih username berbeda.';
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmtInsert = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, email, role, created_at) VALUES (:username, :password, :nama_lengkap, :email, 'user', NOW())");
                    $stmtInsert->execute([
                        'username'     => $username,
                        'password'     => $hashedPassword,
                        'nama_lengkap' => $namaLengkap,
                        'email'        => $email
                    ]);

                    setFlash('success', 'Akun berhasil dibuat! Silakan login menggunakan username dan password Anda.');
                    header("Location: login.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error = 'Gagal mendaftarkan akun: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru — <?= APP_NAME ?></title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kaskita_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card animate-fade-in">
            <div class="auth-header">
                <div class="auth-logo">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="8.5" cy="7" r="4"></circle>
                        <line x1="20" y1="8" x2="20" y2="14"></line>
                        <line x1="23" y1="11" x2="17" y2="11"></line>
                    </svg>
                </div>
                <h1 class="auth-title">Daftar Akun Baru</h1>
                <p class="auth-subtitle">Kelola kas kecil Anda dengan akun pribadi di <?= APP_NAME ?></p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-content"><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" autocomplete="off">
                <?= csrfField() ?>

                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Muhammad Budi" value="<?= e($namaLengkap) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Username <span class="required">*</span></label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: budi_kas" value="<?= e($username) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat Email (Opsional)</label>
                    <input type="email" name="email" class="form-control" placeholder="budi@email.com" value="<?= e($email) ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Password <span class="required">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Ulangi Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Ketik ulang password" required>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary btn-block">
                        Daftar & Buat Akun
                    </button>
                </div>

                <div style="text-align: center; font-size: 0.85rem; margin-top: 1rem; color: var(--text-muted);">
                    Sudah memiliki akun? <a href="login.php" style="font-weight: 600;">Masuk di sini</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

