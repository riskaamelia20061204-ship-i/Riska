<?php
/**
 * KasKita - Aplikasi Penerimaan Kas dan Pengeluaran Kas Kecil
 * File: config.php
 * Konfigurasi Database, Sesi, Keamanan, dan Helper Functions
 */

// Zona Waktu Default Indonesia (WIB)
date_default_timezone_set('Asia/Jakarta');

// Pastikan direktori sesi dapat ditulis (mencegah error permission di Windows / Laragon / XAMPP)
$savePath = session_save_path() ?: ini_get('session.save_path');
$canWrite = false;
if (!empty($savePath) && @is_dir($savePath)) {
    $testFile = rtrim($savePath, '/\\') . '/.kaskita_test_' . uniqid();
    if (@file_put_contents($testFile, '1') !== false) {
        @unlink($testFile);
        $canWrite = true;
    }
}

if (!$canWrite) {
    $customSessionPath = __DIR__ . '/sessions';
    if (!is_dir($customSessionPath)) {
        @mkdir($customSessionPath, 0777, true);
    }
    session_save_path($customSessionPath);
    ini_set('session.save_path', $customSessionPath);
}

// Mulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    // Pengaturan cookie sesi yang aman
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Konfigurasi Database MySQL
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'kaskita_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Nama Aplikasi
define('APP_NAME', 'KasKita');
define('APP_DESC', 'Aplikasi Penerimaan Kas & Pengeluaran Kas Kecil');
define('APP_VERSION', '1.0.0');

// Autoload Composer jika tersedia (PhpSpreadsheet & Dompdf)
$composerAutoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
    define('HAS_COMPOSER', true);
} else {
    define('HAS_COMPOSER', false);
}

// Inisialisasi Koneksi PDO
$pdo = null;
$dbConnected = false;
$dbError = null;

try {
    // Coba koneksi langsung ke database kaskita_db
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $dbConnected = true;
    ensureDatabaseSchema($pdo);
} catch (PDOException $e) {
    // Simpan pesan error untuk ditampilkan jika halaman membutuhkan database
    $dbError = $e->getMessage();
    
    // Coba koneksi tanpa database untuk mengecek apakah server MySQL hidup
    try {
        $dsnWithoutDb = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
        $pdoServer = new PDO($dsnWithoutDb, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        // MySQL hidup tapi database kaskita_db belum dibuat
        $dbNeedsSetup = true;
    } catch (PDOException $e2) {
        $dbNeedsSetup = false;
    }
}

/**
 * Migrasi skema otomatis yang aman tanpa menghapus data lama:
 * - Menambah kolom foto_profil pada tabel users jika belum ada
 * - Memastikan tipe data nominal pada tabel transactions adalah BIGINT
 */
function ensureDatabaseSchema($pdo) {
    if (!empty($_SESSION['schema_checked_v2'])) {
        return;
    }
    try {
        // Cek kolom foto_profil pada users
        $stmtCol = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'foto_profil'");
        $stmtCol->execute(['db' => DB_NAME]);
        if ((int)$stmtCol->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `foto_profil` VARCHAR(255) NULL DEFAULT NULL AFTER `email`");
        }

        // Cek tipe kolom nominal pada transactions
        $stmtNom = $pdo->prepare("SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'nominal'");
        $stmtNom->execute(['db' => DB_NAME]);
        $dataType = strtolower((string)$stmtNom->fetchColumn());
        if ($dataType !== '' && $dataType !== 'bigint') {
            $pdo->exec("ALTER TABLE `transactions` MODIFY COLUMN `nominal` BIGINT NOT NULL");
        }

        $_SESSION['schema_checked_v2'] = true;
    } catch (Exception $e) {
        // Abaikan jika tabel belum ada (setup belum dijalankan)
    }
}

// ==========================================================
// FUNGSI KEAMANAN & AUTENTIKASI
// ==========================================================

/**
 * Menghasilkan CSRF Token
 */
function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input tersembunyi CSRF untuk formulir
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken()) . '">';
}

/**
 * Verifikasi CSRF Token
 */
function verifyCsrfToken($token = null) {
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? '';
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Mendapatkan data user yang sedang login (selalu sinkron dengan database)
 */
function currentUser($forceRefresh = false) {
    static $cachedUser = null;

    if (!isLoggedIn()) {
        $cachedUser = null;
        return null;
    }

    if ($cachedUser !== null && !$forceRefresh) {
        return $cachedUser;
    }

    global $pdo, $dbConnected;
    if ($dbConnected && $pdo) {
        try {
            $stmt = $pdo->prepare("SELECT id, username, nama_lengkap, email, foto_profil, role, created_at FROM users WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $_SESSION['user_id']]);
            $row = $stmt->fetch();
            if ($row) {
                $_SESSION['username']     = $row['username'];
                $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
                $_SESSION['role']         = $row['role'];
                $_SESSION['email']        = $row['email'] ?? '';
                $_SESSION['foto_profil']  = $row['foto_profil'] ?? '';

                $cachedUser = [
                    'id'           => (int)$row['id'],
                    'username'     => $row['username'],
                    'nama_lengkap' => $row['nama_lengkap'],
                    'role'         => $row['role'],
                    'email'        => $row['email'] ?? '',
                    'foto_profil'  => $row['foto_profil'] ?? '',
                    'created_at'   => $row['created_at'] ?? ''
                ];
                return $cachedUser;
            } else {
                // User tidak ditemukan di database, bersihkan sesi
                $_SESSION = [];
                $cachedUser = null;
                return null;
            }
        } catch (PDOException $e) {
            // Fallback ke data sesi jika terjadi error sementara
        }
    }

    $cachedUser = [
        'id'           => $_SESSION['user_id'],
        'username'     => $_SESSION['username'] ?? '',
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? 'Pengguna',
        'role'         => $_SESSION['role'] ?? 'user',
        'email'        => $_SESSION['email'] ?? '',
        'foto_profil'  => $_SESSION['foto_profil'] ?? '',
        'created_at'   => ''
    ];
    return $cachedUser;
}

/**
 * Mendapatkan path relatif foto profil yang valid jika file tersedia
 */
function getUserPhotoPath($user) {
    if (empty($user['foto_profil'])) {
        return null;
    }
    $relPath = ltrim(str_replace('\\', '/', $user['foto_profil']), '/');
    if (strpos($relPath, 'uploads/profiles/') !== 0) {
        return null;
    }
    $fullPath = __DIR__ . '/' . $relPath;
    if (is_file($fullPath)) {
        return $relPath;
    }
    return null;
}

/**
 * Merender avatar pengguna (foto profil jika ada, atau inisial huruf)
 */
function renderUserAvatar($user, $class = 'user-avatar', $alt = 'Foto Profil') {
    $photoPath = getUserPhotoPath($user);
    if ($photoPath !== null) {
        $ver = @filemtime(__DIR__ . '/' . $photoPath) ?: time();
        return '<img src="' . e($photoPath) . '?v=' . $ver . '" alt="' . e($alt) . '" class="' . e($class) . ' avatar-img">';
    }
    $initial = strtoupper(mb_substr(trim($user['nama_lengkap'] ?? 'U'), 0, 1, 'UTF-8'));
    return '<span class="' . e($class) . '">' . e($initial) . '</span>';
}

/**
 * Proteksi halaman - wajib login
 */
function requireLogin() {
    if (!isLoggedIn() || currentUser() === null) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
        $currentUri = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
        header("Location: login.php?redirect=" . urlencode($currentUri));
        exit;
    }
}

/**
 * Proteksi halaman tamu - jika sudah login, lempar ke dashboard
 */
function requireGuest() {
    if (isLoggedIn() && currentUser() !== null) {
        header("Location: dashboard.php");
        exit;
    }
}

// ==========================================================
// FUNGSI FLASH MESSAGE & NOTIFIKASI
// ==========================================================

/**
 * Menyimpan pesan flash (success, error, warning, info)
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Mengambil dan menghapus pesan flash
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ==========================================================
// FUNGSI FORMATTING & UTILITIES
// ==========================================================

/**
 * Format angka bulat dengan pemisah ribuan titik tanpa pembulatan float
 * Contoh: 1 -> 1, 10000 -> 10.000, 1000000 -> 1.000.000
 */
function formatNominalAngka($nominal) {
    if (is_int($nominal)) {
        $negative = $nominal < 0;
        $digits = $negative ? substr((string)$nominal, 1) : (string)$nominal;
    } else {
        $str = trim((string)$nominal);
        $negative = strpos($str, '-') === 0;
        if ($negative) {
            $str = substr($str, 1);
        }
        if (preg_match('/^(\d+)\.(\d+)$/', $str, $m)) {
            $digits = $m[1];
        } else {
            $digits = preg_replace('/[^0-9]/', '', $str);
        }
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            $digits = '0';
        }
    }

    if ($digits === '0') {
        return '0';
    }

    $formatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $digits);
    return ($negative ? '-' : '') . $formatted;
}

/**
 * Format angka ke mata uang Rupiah (contoh: Rp1, Rp10.000, Rp1.000.000)
 */
function formatRupiah($nominal) {
    $formatted = formatNominalAngka($nominal);
    if (strpos($formatted, '-') === 0) {
        return '-Rp' . substr($formatted, 1);
    }
    return 'Rp' . $formatted;
}

/**
 * Format tanggal Indonesia lengkap (contoh: 28 Oktober 2026)
 */
function formatTanggalIndo($tanggal, $tampilkanHari = false) {
    if (empty($tanggal) || $tanggal === '0000-00-00') {
        return '-';
    }
    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $hariIndo = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
    ];

    $time = strtotime($tanggal);
    $hari = $hariIndo[date('l', $time)] ?? '';
    $tgl = date('d', $time);
    $bln = $bulanIndo[(int)date('m', $time)] ?? '';
    $thn = date('Y', $time);

    if ($tampilkanHari) {
        return "$hari, $tgl $bln $thn";
    }
    return "$tgl $bln $thn";
}

/**
 * Sanitasi output teks untuk mencegah XSS
 */
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Membersihkan input nominal rupiah (menghapus Rp, spasi, pemisah ribuan titik/koma)
 * Mengembalikan nilai integer akurat tanpa pembulatan atau salah baca titik ribuan.
 */
function cleanNominal($input) {
    if (is_int($input)) {
        return $input;
    }
    if (is_float($input)) {
        return (int) round($input);
    }

    $str = trim((string)$input);
    if ($str === '') {
        return 0;
    }

    $isNegative = false;
    if (strpos($str, '-') === 0) {
        $isNegative = true;
        $str = substr($str, 1);
    }

    // Hapus awalan Rp / IDR dan spasi
    $str = preg_replace('/^(rp\.?|idr)\s*/i', '', trim($str));
    $str = preg_replace('/\s+/', '', $str);

    // Hapus bagian desimal di akhir (.00 atau ,00) agar tidak menjadi digit tambahan
    if (preg_match('/,\d{1,2}$/', $str)) {
        $str = preg_replace('/,\d{1,2}$/', '', $str);
    } elseif (preg_match('/^\d+(,\d{3})*\.\d{1,2}$/', $str)) {
        $str = preg_replace('/\.\d{1,2}$/', '', $str);
    }

    $digits = preg_replace('/[^0-9]/', '', $str);
    if ($digits === '') {
        return 0;
    }

    $digits = ltrim($digits, '0');
    if ($digits === '') {
        return 0;
    }

    $maxIntStr = (string) PHP_INT_MAX;
    if (strlen($digits) > strlen($maxIntStr) || (strlen($digits) === strlen($maxIntStr) && strcmp($digits, $maxIntStr) > 0)) {
        return $isNegative ? -PHP_INT_MAX : PHP_INT_MAX;
    }

    $val = (int) $digits;
    return $isNegative ? -$val : $val;
}

/**
 * Generate nomor bukti otomatis (KM-YYYYMMDD-XXXX atau KK-YYYYMMDD-XXXX)
 */
function generateNoBukti($pdo, $userId, $jenis) {
    $prefix = ($jenis === 'masuk') ? 'KM' : 'KK';
    $datePart = date('Ymd');
    $pattern = $prefix . '-' . $datePart . '-%';

    try {
        $stmt = $pdo->prepare("SELECT no_bukti FROM transactions WHERE user_id = :user_id AND no_bukti LIKE :pattern ORDER BY id DESC LIMIT 1");
        $stmt->execute(['user_id' => $userId, 'pattern' => $pattern]);
        $last = $stmt->fetchColumn();

        if ($last) {
            $parts = explode('-', $last);
            $seq = isset($parts[2]) ? (int)$parts[2] + 1 : 1;
        } else {
            $seq = 1;
        }
        return sprintf("%s-%s-%04d", $prefix, $datePart, $seq);
    } catch (Exception $e) {
        return sprintf("%s-%s-%04d", $prefix, $datePart, rand(1000, 9999));
    }
}
