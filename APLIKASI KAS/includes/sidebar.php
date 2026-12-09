<?php
/**
 * KasKita - Sidebar Layout Component
 * File: includes/sidebar.php
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$user = currentUser();
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand / Logo -->
    <div class="sidebar-brand">
        <a href="dashboard.php" class="brand-link">
            <div class="brand-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="3"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                    <circle cx="16" cy="15" r="1.5" fill="currentColor"></circle>
                </svg>
            </div>
            <div class="brand-text">
                <span class="brand-title"><?= APP_NAME ?></span>
                <span class="brand-subtitle">Kas & Kas Kecil</span>
            </div>
        </a>
        <button class="sidebar-close-btn" onclick="toggleSidebar(false)" aria-label="Tutup Menu">
            &times;
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="sidebar-nav">
        <div class="nav-section-title">Menu Utama</div>
        <ul class="nav-list">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <span class="nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                            <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                            <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                            <rect x="3" y="16" width="7" height="5" rx="1"></rect>
                        </svg>
                    </span>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>

            <div class="nav-section-title">Transaksi Kas</div>

            <li class="nav-item">
                <a href="transaksi_masuk.php" class="nav-link <?= $currentPage === 'transaksi_masuk.php' ? 'active' : '' ?>">
                    <span class="nav-icon nav-icon-income">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="8 12 12 8 16 12"></polyline>
                            <line x1="12" y1="16" x2="12" y2="8"></line>
                        </svg>
                    </span>
                    <span class="nav-text">Penerimaan Kas</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="transaksi_keluar.php" class="nav-link <?= $currentPage === 'transaksi_keluar.php' ? 'active' : '' ?>">
                    <span class="nav-icon nav-icon-expense">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="16 12 12 16 8 12"></polyline>
                            <line x1="12" y1="8" x2="12" y2="16"></line>
                        </svg>
                    </span>
                    <span class="nav-text">Kas Kecil Keluar</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="riwayat.php" class="nav-link <?= $currentPage === 'riwayat.php' ? 'active' : '' ?>">
                    <span class="nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <span class="nav-text">Riwayat & Laporan</span>
                </a>
            </li>

            <div class="nav-section-title">Alat & Utilitas</div>

            <li class="nav-item">
                <a href="import.php" class="nav-link <?= $currentPage === 'import.php' ? 'active' : '' ?>">
                    <span class="nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                    </span>
                    <span class="nav-text">Import Excel / CSV</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="export.php" class="nav-link <?= $currentPage === 'export.php' ? 'active' : '' ?>">
                    <span class="nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                    </span>
                    <span class="nav-text">Ekspor Excel & PDF</span>
                </a>
            </li>

            <div class="nav-section-title">Akun & Pengaturan</div>

            <li class="nav-item">
                <a href="profil.php" class="nav-link <?= $currentPage === 'profil.php' ? 'active' : '' ?>">
                    <span class="nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </span>
                    <span class="nav-text">Pengaturan Profil</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="logout.php" class="nav-link nav-link-logout" onclick="return confirm('Apakah Anda yakin ingin keluar dari KasKita?')">
                    <span class="nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </span>
                    <span class="nav-text">Keluar (Logout)</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Sidebar User Footer -->
    <div class="sidebar-user">
        <a href="profil.php" class="sidebar-user-link" title="Buka Pengaturan Profil">
            <?= renderUserAvatar($user, 'user-avatar', $user['nama_lengkap']) ?>
            <div class="user-details">
                <span class="user-name" title="<?= e($user['nama_lengkap']) ?>"><?= e($user['nama_lengkap']) ?></span>
                <span class="user-username" title="@<?= e($user['username']) ?>">@<?= e($user['username']) ?></span>
                <span class="user-role badge-role"><?= strtoupper(e($user['role'])) ?></span>
            </div>
        </a>
        <a href="logout.php" class="user-logout" title="Keluar / Logout" onclick="return confirm('Apakah Anda yakin ingin keluar dari KasKita?')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
        </a>
    </div>
</aside>

