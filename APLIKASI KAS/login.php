<?php
/**
 * KasKita - Halaman Login
 * File: login.php
 */
require_once __DIR__ . '/config.php';

// Jika sudah login, redirect langsung ke dashboard
requireGuest();

$error = '';
$username = '';

// Proses Form Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Validasi keamanan formulir gagal (CSRF token invalid). Silakan segarkan halaman.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            $error = 'Silakan masukkan username dan password.';
        } elseif (!$dbConnected) {
            $error = 'Koneksi ke database gagal. Pastikan MySQL berjalan dan jalankan <a href="setup.php" style="text-decoration:underline;">setup database</a>.';
        } else {
            try {
                // Cari pengguna berdasarkan username dengan prepared statement PDO
                $stmt = $pdo->prepare("SELECT id, username, password, nama_lengkap, email, foto_profil, role FROM users WHERE username = :username LIMIT 1");
                $stmt->execute(['username' => $username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Regenerasi ID sesi untuk mencegah session fixation
                    session_regenerate_id(true);

                    // Simpan data autentikasi ke sesi
                    $_SESSION['user_id']      = $user['id'];
                    $_SESSION['username']     = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['role']         = $user['role'];
                    $_SESSION['email']        = $user['email'] ?? '';
                    $_SESSION['foto_profil']  = $user['foto_profil'] ?? '';

                    setFlash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');

                    // Redirect ke halaman tujuan yang aman (lokal) atau dashboard
                    $redirect = trim($_GET['redirect'] ?? 'dashboard.php');
                    if (empty($redirect) || preg_match('/^(https?:)?\/\//i', $redirect)) {
                        $redirect = 'dashboard.php';
                    }
                    header("Location: " . $redirect);
                    exit;
                } else {
                    $error = 'Username atau password yang Anda masukkan salah.';
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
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
    <title>Masuk — <?= APP_NAME ?></title>
    <!-- Script Anti-Flicker Mode Gelap -->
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
                        <rect x="2" y="4" width="20" height="16" rx="3"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                        <circle cx="16" cy="15" r="1.5" fill="currentColor"></circle>
                    </svg>
                </div>
                <h1 class="auth-title"><?= APP_NAME ?></h1>
                <p class="auth-subtitle">Aplikasi Penerimaan Kas & Pengeluaran Kas Kecil</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <div class="alert-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                    </div>
                    <div class="alert-content"><?= $error ?></div>
                </div>
            <?php endif; ?>

            <?php require_once __DIR__ . '/includes/alerts.php'; ?>

            <?php if (!$dbConnected): ?>
                <div class="alert alert-warning">
                    <div class="alert-content">
                        <strong>Perhatian:</strong> Database belum terhubung. Silakan buka menu 
                        <a href="setup.php" style="font-weight:700; text-decoration:underline;">Inisialisasi Database (Setup)</a> 
                        untuk membuat database dan tabel secara otomatis.
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" autocomplete="off">
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username Anda" value="<?= e($username) ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password Anda" required>
                </div>

                <div class="form-group" style="margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary btn-block">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                        Masuk ke Aplikasi
                    </button>
                </div>

                <div style="text-align: center; font-size: 0.85rem; margin-top: 0.75rem; color: var(--text-muted);">
                    Belum memiliki akun? <a href="register.php" style="font-weight: 600;">Daftar Akun Baru</a>
                </div>
            </form>

            <!-- Akun Demo untuk Kemudahan Review Dosen / Penguji -->
            <div class="demo-box">
                <div class="demo-title">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    Klik untuk Menggunakan Akun Demo:
                </div>
                <div class="demo-creds">
                    <div class="demo-pill" onclick="fillLogin('admin', 'admin123')">
                        <div class="demo-role">Administrator</div>
                        <div>User: <strong>admin</strong></div>
                        <div>Pass: <strong>admin123</strong></div>
                    </div>
                    <div class="demo-pill" onclick="fillLogin('bendahara', 'bendahara123')">
                        <div class="demo-role">Bendahara</div>
                        <div>User: <strong>bendahara</strong></div>
                        <div>Pass: <strong>bendahara123</strong></div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 1.5rem; text-align: center; font-size: 0.8rem; color: var(--text-muted);">
                <a href="setup.php" style="color: var(--text-secondary); text-decoration: underline;">Status / Setup Database</a>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>

