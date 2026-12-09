<?php
/**
 * KasKita - Top Navigation Bar Component
 * File: includes/navbar.php
 */
$user = currentUser();
$hariIni = formatTanggalIndo(date('Y-m-d'), true);
?>
<header class="app-navbar">
    <div class="navbar-left">
        <button class="mobile-toggle-btn" id="mobileToggleBtn" onclick="toggleSidebar(true)" aria-label="Buka Menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <div class="navbar-page-title">
            <h2><?= e($pageTitle ?? APP_NAME) ?></h2>
            <span class="navbar-subtitle"><?= e($pageSubtitle ?? 'Sistem Pembukuan Kas & Kas Kecil Modern') ?></span>
        </div>
    </div>

    <div class="navbar-right">
        <!-- Date Badge -->
        <div class="navbar-date-pill">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span><?= $hariIni ?></span>
        </div>

        <!-- Dark / Light Theme Toggle -->
        <button class="theme-toggle-btn" id="themeToggleBtn" title="Ganti Tema Terang/Gelap" aria-label="Ganti Tema">
            <!-- Sun Icon for Light Mode -->
            <svg class="theme-icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="5"></circle>
                <line x1="12" y1="1" x2="12" y2="3"></line>
                <line x1="12" y1="21" x2="12" y2="23"></line>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                <line x1="1" y1="12" x2="3" y2="12"></line>
                <line x1="21" y1="12" x2="23" y2="12"></line>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
            </svg>
            <!-- Moon Icon for Dark Mode -->
            <svg class="theme-icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
            </svg>
        </button>

        <!-- Quick Action / User Profile Dropdown -->
        <div class="navbar-user-menu" id="navbarUserMenu">
            <button type="button" class="navbar-user-chip" id="navbarUserTrigger" onclick="toggleUserDropdown(event)" aria-haspopup="true" aria-expanded="false">
                <?= renderUserAvatar($user, 'chip-avatar', $user['nama_lengkap']) ?>
                <div class="chip-info">
                    <span class="chip-name"><?= e($user['nama_lengkap']) ?></span>
                    <span class="chip-username">@<?= e($user['username']) ?></span>
                </div>
                <svg class="chip-caret" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </button>

            <div class="user-dropdown" id="userDropdown">
                <div class="user-dropdown-header">
                    <div class="dropdown-user-name"><?= e($user['nama_lengkap']) ?></div>
                    <div class="dropdown-user-meta">@<?= e($user['username']) ?> &bull; <?= strtoupper(e($user['role'])) ?></div>
                </div>
                <a href="profil.php" class="user-dropdown-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Pengaturan Profil
                </a>
                <a href="logout.php" class="user-dropdown-item user-dropdown-logout" onclick="return confirm('Apakah Anda yakin ingin keluar dari KasKita?')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    Keluar / Logout
                </a>
            </div>
        </div>
    </div>
</header>
<main class="app-main-content">
    <div class="content-container">
        <?php require_once __DIR__ . '/alerts.php'; ?>

