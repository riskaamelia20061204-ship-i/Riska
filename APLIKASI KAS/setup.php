<?php
/**
 * KasKita - Inisialisasi Database Otomatis (Setup Helper)
 * File: setup.php
 */
require_once __DIR__ . '/config.php';

$message = '';
$status = 'info';

// Proses saat tombol setup ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrfToken()) {
        $message = 'Token keamanan CSRF tidak valid. Silakan coba lagi.';
        $status = 'danger';
    } else {
        $action = $_POST['action'];
        if ($action === 'setup_db') {
            try {
                // Koneksi ke server MySQL tanpa memilih database
                $dsnServer = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
                $pdoSetup = new PDO($dsnServer, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);

                // Baca file database.sql
                $sqlFile = __DIR__ . '/database.sql';
                if (!file_exists($sqlFile)) {
                    throw new Exception("File database.sql tidak ditemukan di direktori proyek!");
                }

                $sqlContent = file_get_contents($sqlFile);
                
                // Eksekusi SQL
                $pdoSetup->exec($sqlContent);

                $message = "Selamat! Database 'kaskita_db' dan tabel berhasil dibuat beserta data akun demo.";
                $status = 'success';
            } catch (Exception $e) {
                $message = "Gagal melakukan setup database: " . $e->getMessage();
                $status = 'danger';
            }
        }
    }
}

// Cek status database saat ini
$dbReady = false;
$userCount = 0;
$txCount = 0;
$connectionError = null;

try {
    $dsnTest = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $testPdo = new PDO($dsnTest, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $userCount = $testPdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $txCount = $testPdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    $dbReady = true;
} catch (PDOException $e) {
    $connectionError = $e->getMessage();
    $dbReady = false;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup & Konfigurasi Database - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="setup-body">
    <div class="setup-container">
        <div class="setup-card">
            <div class="setup-header">
                <div class="setup-logo">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="5" width="20" height="14" rx="3" stroke="currentColor"/>
                        <line x1="2" y1="10" x2="22" y2="10" stroke="currentColor"/>
                        <circle cx="17" cy="15" r="1.5" fill="currentColor"/>
                    </svg>
                </div>
                <h1>Inisialisasi Database <?= APP_NAME ?></h1>
                <p>Panduan dan perkakas instalasi database otomatis untuk kemudahan pengujian</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $status ?>">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <div class="setup-status-box <?= $dbReady ? 'status-ready' : 'status-not-ready' ?>">
                <div class="status-indicator"></div>
                <div class="status-text">
                    <strong>Status Database: </strong>
                    <?php if ($dbReady): ?>
                        <span class="badge-success">Siap & Terhubung</span>
                        <p class="small-text">Ditemukan <?= $userCount ?> pengguna dan <?= $txCount ?> transaksi.</p>
                    <?php else: ?>
                        <span class="badge-danger">Belum Dibuat / Belum Terhubung</span>
                        <p class="small-text error-detail"><?= e($connectionError) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="setup-info-grid">
                <div class="info-item">
                    <span class="info-label">Host MySQL:</span>
                    <span class="info-val"><?= DB_HOST ?>:<?= DB_PORT ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Nama Database:</span>
                    <span class="info-val"><?= DB_NAME ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">User / Password:</span>
                    <span class="info-val"><?= DB_USER ?> / (kosong)</span>
                </div>
                <div class="info-item">
                    <span class="info-label">File Skema:</span>
                    <span class="info-val">database.sql</span>
                </div>
            </div>

            <form method="POST" class="setup-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="setup_db">

                <div class="setup-actions">
                    <button type="submit" class="btn btn-primary btn-block">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        <?= $dbReady ? 'Inisialisasi Ulang Database & Reset Data Demo' : 'Buat Database & Muat Data Awal Sekarang' ?>
                    </button>
                    
                    <?php if ($dbReady): ?>
                        <a href="login.php" class="btn btn-success btn-block">
                            Lanjut ke Halaman Login &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="setup-credentials">
                <h3>Akun Demo Bawaan:</h3>
                <div class="cred-cards">
                    <div class="cred-card">
                        <div class="cred-role">Administrator</div>
                        <div><strong>Username:</strong> <code>admin</code></div>
                        <div><strong>Password:</strong> <code>admin123</code></div>
                    </div>
                    <div class="cred-card">
                        <div class="cred-role">Staff Bendahara</div>
                        <div><strong>Username:</strong> <code>bendahara</code></div>
                        <div><strong>Password:</strong> <code>bendahara123</code></div>
                    </div>
                </div>
            </div>

            <div class="setup-footer">
                <a href="index.php" class="text-link">&larr; Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</body>
</html>

