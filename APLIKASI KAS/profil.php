<?php
/**
 * KasKita - Pengaturan Profil Pengguna
 * File: profil.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Pengaturan Profil';
$pageSubtitle = 'Kelola Informasi Akun, Foto Profil, dan Keamanan Password';

$user = currentUser(true);
$userId = (int)$user['id'];

$namaLengkap = $user['nama_lengkap'];
$username    = $user['username'];
$email       = $user['email'];

// Pastikan direktori upload foto profil tersedia
$uploadRelDir = 'uploads/profiles';
$uploadAbsDir = __DIR__ . '/' . $uploadRelDir;
if (!is_dir($uploadAbsDir)) {
    @mkdir($uploadAbsDir, 0775, true);
}

/**
 * Menghapus file foto profil lama secara aman
 */
function deleteOldProfilePhoto($oldRelPath, $baseDir) {
    if (empty($oldRelPath)) {
        return;
    }
    $cleanRel = ltrim(str_replace('\\', '/', $oldRelPath), '/');
    if (strpos($cleanRel, 'uploads/profiles/') !== 0) {
        return;
    }
    $fullPath = $baseDir . '/' . $cleanRel;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('danger', 'Validasi keamanan formulir (CSRF) gagal. Silakan coba lagi.');
        header("Location: profil.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    // --------------------------------------------------------
    // 1. PERBARUI DATA PROFIL & FOTO PROFIL
    // --------------------------------------------------------
    if ($action === 'update_profile') {
        $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
        $username    = trim($_POST['username'] ?? '');
        $email       = trim($_POST['email'] ?? '');

        $errors = [];

        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($namaLengkap, 'UTF-8') > 100) {
            $errors[] = 'Nama lengkap maksimal 100 karakter.';
        }

        if ($username === '') {
            $errors[] = 'Username wajib diisi.';
        } elseif (strlen($username) < 4 || strlen($username) > 50) {
            $errors[] = 'Username harus terdiri dari 4 hingga 50 karakter.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            $errors[] = 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau tanda hubung (-).';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format alamat email tidak valid.';
        }

        // Cek keunikan username jika berubah atau milik user lain
        if (empty($errors)) {
            try {
                $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = :username AND id != :id LIMIT 1");
                $stmtCheck->execute(['username' => $username, 'id' => $userId]);
                if ($stmtCheck->fetch()) {
                    $errors[] = 'Username "' . $username . '" sudah digunakan oleh akun lain.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Gagal memeriksa ketersediaan username: ' . $e->getMessage();
            }
        }

        // Proses upload foto profil baru jika diunggah
        $newPhotoRelPath = $user['foto_profil'] ?? '';
        $uploadedNewPhoto = false;

        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['foto_profil'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Gagal mengunggah foto profil (kode error: ' . (int)$file['error'] . ').';
            } else {
                $maxSize = 2 * 1024 * 1024; // 2 MB
                if ($file['size'] > $maxSize) {
                    $errors[] = 'Ukuran foto profil maksimal 2 MB.';
                } else {
                    $imgInfo = @getimagesize($file['tmp_name']);
                    $allowedMimes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                        'image/gif'  => 'gif'
                    ];
                    $mime = $imgInfo['mime'] ?? '';
                    if ($imgInfo === false || !isset($allowedMimes[$mime])) {
                        $errors[] = 'Format foto profil harus berupa gambar JPG, PNG, WEBP, atau GIF.';
                    } else {
                        if (!is_dir($uploadAbsDir)) {
                            @mkdir($uploadAbsDir, 0775, true);
                        }
                        $ext = $allowedMimes[$mime];
                        $newFileName = 'profile_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        $targetAbsPath = $uploadAbsDir . '/' . $newFileName;
                        if (@move_uploaded_file($file['tmp_name'], $targetAbsPath)) {
                            $newPhotoRelPath = $uploadRelDir . '/' . $newFileName;
                            $uploadedNewPhoto = true;
                        } else {
                            $errors[] = 'Gagal menyimpan berkas foto profil ke server.';
                        }
                    }
                }
            }
        }

        if (empty($errors)) {
            try {
                $oldPhoto = $user['foto_profil'] ?? '';

                $stmtUpd = $pdo->prepare("UPDATE users SET nama_lengkap = :nama_lengkap, username = :username, email = :email, foto_profil = :foto_profil WHERE id = :id");
                $stmtUpd->execute([
                    'nama_lengkap' => $namaLengkap,
                    'username'     => $username,
                    'email'        => $email !== '' ? $email : null,
                    'foto_profil'  => $newPhotoRelPath !== '' ? $newPhotoRelPath : null,
                    'id'           => $userId
                ]);

                // Hapus foto lama jika diganti dengan foto baru
                if ($uploadedNewPhoto && $oldPhoto !== '' && $oldPhoto !== $newPhotoRelPath) {
                    deleteOldProfilePhoto($oldPhoto, __DIR__);
                }

                // Perbarui data sesi dan cache pengguna
                $_SESSION['nama_lengkap'] = $namaLengkap;
                $_SESSION['username']     = $username;
                $_SESSION['email']        = $email;
                $_SESSION['foto_profil']  = $newPhotoRelPath;
                currentUser(true);

                setFlash('success', 'Profil berhasil diperbarui dan disimpan ke database.');
                header("Location: profil.php");
                exit;
            } catch (PDOException $e) {
                if ($uploadedNewPhoto) {
                    deleteOldProfilePhoto($newPhotoRelPath, __DIR__);
                }
                setFlash('danger', 'Gagal menyimpan perubahan profil: ' . $e->getMessage());
            }
        } else {
            if ($uploadedNewPhoto) {
                deleteOldProfilePhoto($newPhotoRelPath, __DIR__);
            }
            setFlash('danger', implode(' | ', $errors));
        }
    }

    // --------------------------------------------------------
    // 2. HAPUS FOTO PROFIL
    // --------------------------------------------------------
    elseif ($action === 'remove_photo') {
        try {
            $oldPhoto = $user['foto_profil'] ?? '';
            $stmtRm = $pdo->prepare("UPDATE users SET foto_profil = NULL WHERE id = :id");
            $stmtRm->execute(['id' => $userId]);

            deleteOldProfilePhoto($oldPhoto, __DIR__);
            $_SESSION['foto_profil'] = '';
            currentUser(true);

            setFlash('success', 'Foto profil berhasil dihapus.');
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menghapus foto profil: ' . $e->getMessage());
        }
        header("Location: profil.php");
        exit;
    }

    // --------------------------------------------------------
    // 3. UBAH PASSWORD
    // --------------------------------------------------------
    elseif ($action === 'update_password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = trim((string)($_POST['new_password'] ?? ''));
        $confirmPassword = trim((string)($_POST['confirm_password'] ?? ''));

        $errors = [];

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $errors[] = 'Semua kolom password wajib diisi.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        }

        if (empty($errors)) {
            try {
                $stmtAuth = $pdo->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
                $stmtAuth->execute(['id' => $userId]);
                $hash = $stmtAuth->fetchColumn();

                if (!$hash || !password_verify($currentPassword, $hash)) {
                    $errors[] = 'Password saat ini yang Anda masukkan salah.';
                } else {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmtPass = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
                    $stmtPass->execute([
                        'password' => $newHash,
                        'id'       => $userId
                    ]);

                    setFlash('success', 'Password akun berhasil diperbarui di database.');
                    header("Location: profil.php");
                    exit;
                }
            } catch (PDOException $e) {
                $errors[] = 'Gagal memperbarui password: ' . $e->getMessage();
            }
        }

        if (!empty($errors)) {
            setFlash('danger', implode(' | ', $errors));
        }
    }
}

$photoPath = getUserPhotoPath($user);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="profile-page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h3 style="font-size: 1.35rem; font-weight: 700; color: var(--text-primary);">
            Pengaturan Profil Akun
        </h3>
        <p style="font-size: 0.82rem; color: var(--text-muted);">
            Perbarui nama lengkap, username, foto profil, dan kata sandi akun Anda.
        </p>
    </div>
    <a href="dashboard.php" class="btn btn-secondary btn-sm">&larr; Kembali ke Dashboard</a>
</div>

<div class="profile-grid">
    <!-- KARTU RINGKASAN PROFIL SAAT INI -->
    <div class="card profile-summary-card">
        <div class="card-body" style="text-align: center; padding: 2rem 1.5rem;">
            <div class="profile-avatar-wrapper">
                <?php if ($photoPath !== null): ?>
                    <img src="<?= e($photoPath) ?>?v=<?= @filemtime(__DIR__ . '/' . $photoPath) ?: time() ?>" alt="Foto Profil <?= e($user['nama_lengkap']) ?>" class="profile-avatar-lg" id="profileAvatarPreviewImg">
                <?php else: ?>
                    <div class="profile-avatar-lg profile-avatar-initial" id="profileAvatarPreviewInitial">
                        <?= e(strtoupper(mb_substr(trim($user['nama_lengkap']), 0, 1, 'UTF-8'))) ?>
                    </div>
                    <img src="" alt="Preview Foto Profil" class="profile-avatar-lg" id="profileAvatarPreviewImg" style="display: none;">
                <?php endif; ?>
            </div>

            <h3 style="font-size: 1.2rem; font-weight: 700; color: var(--text-primary); margin-top: 1rem;">
                <?= e($user['nama_lengkap']) ?>
            </h3>
            <div style="font-size: 0.9rem; color: var(--color-primary); font-weight: 600; margin-top: 0.15rem;">
                @<?= e($user['username']) ?>
            </div>

            <div style="margin-top: 0.75rem;">
                <span class="user-role" style="font-size: 0.75rem; padding: 0.2rem 0.75rem;">
                    <?= strtoupper(e($user['role'])) ?>
                </span>
            </div>

            <div class="profile-meta-list">
                <div class="profile-meta-item">
                    <span class="meta-label">Email</span>
                    <span class="meta-value"><?= !empty($user['email']) ? e($user['email']) : '-' ?></span>
                </div>
                <div class="profile-meta-item">
                    <span class="meta-label">Terdaftar Sejak</span>
                    <span class="meta-value"><?= !empty($user['created_at']) ? formatTanggalIndo($user['created_at']) : '-' ?></span>
                </div>
            </div>

            <?php if ($photoPath !== null): ?>
                <form method="POST" action="profil.php" style="margin-top: 1.25rem;" onsubmit="return confirm('Hapus foto profil saat ini?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="remove_photo">
                    <button type="submit" class="btn btn-secondary btn-sm btn-block">
                        Hapus Foto Profil
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- FORM EDIT PROFIL & UBAH PASSWORD -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Form Edit Informasi Profil & Foto -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <div class="card-title-group">
                    <h3>Edit Informasi Profil & Foto</h3>
                    <p>Perubahan data akan langsung disimpan ke database dan diperbarui di seluruh aplikasi</p>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="profil.php" enctype="multipart/form-data" autocomplete="off">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="required">*</span></label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="<?= e($namaLengkap) ?>" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            <label for="username" class="form-label">Username <span class="required">*</span></label>
                            <input type="text" id="username" name="username" class="form-control" value="<?= e($username) ?>" minlength="4" maxlength="50" pattern="[a-zA-Z0-9_.-]+" title="Huruf, angka, titik, garis bawah, atau tanda hubung (minimal 4 karakter)" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email" class="form-label">Alamat Email</label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= e($email) ?>" maxlength="100">
                        </div>

                        <div class="form-group">
                            <label for="foto_profil" class="form-label">Ganti Foto Profil (Opsional)</label>
                            <input type="file" id="foto_profil" name="foto_profil" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewProfilePhoto(this)">
                            <small style="display: block; margin-top: 0.3rem; color: var(--text-muted); font-size: 0.76rem;">
                                Format JPG, PNG, WEBP, atau GIF. Ukuran maksimal 2 MB.
                            </small>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem;">
                        <button type="submit" class="btn btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Form Ubah Password -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <div class="card-title-group">
                    <h3>Ubah Password</h3>
                    <p>Gunakan kombinasi kata sandi yang kuat minimal 6 karakter</p>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="profil.php" autocomplete="off">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_password">

                    <div class="form-group">
                        <label for="current_password" class="form-label">Password Saat Ini <span class="required">*</span></label>
                        <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Masukkan password saat ini" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password" class="form-label">Password Baru <span class="required">*</span></label>
                            <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" minlength="6" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Konfirmasi Password Baru <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" minlength="6" required>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem;">
                        <button type="submit" class="btn btn-success">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            Perbarui Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

