<?php
/**
 * KasKita - Dashboard Utama
 * File: dashboard.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Dashboard Ringkasan';
$pageSubtitle = 'Ikhtisar Penerimaan Kas dan Pengeluaran Kas Kecil';

$user = currentUser();
$userId = $user['id'];

// Hitung data statistik dari database MySQL
$totalMasuk = 0;
$totalKeluar = 0;
$jumlahTransaksi = 0;
$saldoBersih = 0;
$recentTransactions = [];
$topKategoriKeluar = [];

if ($dbConnected) {
    try {
        // 1. Total Penerimaan Kas
        $stmtMasuk = $pdo->prepare("SELECT COALESCE(SUM(nominal), 0) FROM transactions WHERE user_id = :uid AND jenis = 'masuk'");
        $stmtMasuk->execute(['uid' => $userId]);
        $totalMasuk = (int) $stmtMasuk->fetchColumn();

        // 2. Total Pengeluaran Kas Kecil
        $stmtKeluar = $pdo->prepare("SELECT COALESCE(SUM(nominal), 0) FROM transactions WHERE user_id = :uid AND jenis = 'keluar'");
        $stmtKeluar->execute(['uid' => $userId]);
        $totalKeluar = (int) $stmtKeluar->fetchColumn();

        // 3. Jumlah Seluruh Transaksi
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE user_id = :uid");
        $stmtCount->execute(['uid' => $userId]);
        $jumlahTransaksi = (int) $stmtCount->fetchColumn();

        // 4. Saldo Bersih = Total Masuk - Total Keluar
        $saldoBersih = $totalMasuk - $totalKeluar;

        // 5. Riwayat 7 Transaksi Terkini
        $stmtRecent = $pdo->prepare("SELECT * FROM transactions WHERE user_id = :uid ORDER BY tanggal DESC, id DESC LIMIT 7");
        $stmtRecent->execute(['uid' => $userId]);
        $recentTransactions = $stmtRecent->fetchAll();

        // 6. Top 4 Kategori Pengeluaran Terbesar
        $stmtCat = $pdo->prepare("SELECT kategori, SUM(nominal) as total, COUNT(*) as count FROM transactions WHERE user_id = :uid AND jenis = 'keluar' GROUP BY kategori ORDER BY total DESC LIMIT 4");
        $stmtCat->execute(['uid' => $userId]);
        $topKategoriKeluar = $stmtCat->fetchAll();

    } catch (PDOException $e) {
        setFlash('danger', 'Gagal memuat data dashboard: ' . $e->getMessage());
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Banner Selamat Datang -->
<div class="card" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, rgba(37, 99, 235, 0.08) 0%, rgba(59, 130, 246, 0.03) 100%); border-left: 4px solid var(--color-primary);">
    <div class="card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.25rem;">
                Halo, <?= e($user['nama_lengkap']) ?> <span style="font-size: 0.9rem; font-weight: 600; color: var(--color-primary);">(@<?= e($user['username']) ?>)</span>
            </h3>
            <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 0;">
                Selamat datang di KasKita. Pantau penerimaan kas operasional dan kelola saldo kas kecil dengan rapi dan transparan.
            </p>
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <a href="transaksi_masuk.php" class="btn btn-success btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                + Penerimaan Kas
            </a>
            <a href="transaksi_keluar.php" class="btn btn-danger btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                - Kas Kecil Keluar
            </a>
            <a href="export.php" class="btn btn-secondary btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                Unduh Laporan
            </a>
        </div>
    </div>
</div>

<!-- 4 KARTU STATISTIK UTAMA -->
<div class="stats-grid">
    <!-- Kartu 1: Total Penerimaan Kas -->
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Penerimaan Kas</span>
            <span class="stat-value" style="color: var(--color-success);"><?= formatRupiah($totalMasuk) ?></span>
            <span class="stat-desc">Akumulasi seluruh kas masuk</span>
        </div>
        <div class="stat-icon stat-icon-income">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="8 12 12 8 16 12"></polyline>
                <line x1="12" y1="16" x2="12" y2="8"></line>
            </svg>
        </div>
    </div>

    <!-- Kartu 2: Total Pengeluaran Kas Kecil -->
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Pengeluaran Kas Kecil</span>
            <span class="stat-value" style="color: var(--color-danger);"><?= formatRupiah($totalKeluar) ?></span>
            <span class="stat-desc">Akumulasi beban & pengeluaran</span>
        </div>
        <div class="stat-icon stat-icon-expense">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="16 12 12 16 8 12"></polyline>
                <line x1="12" y1="8" x2="12" y2="16"></line>
            </svg>
        </div>
    </div>

    <!-- Kartu 3: Jumlah Transaksi -->
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Jumlah Transaksi</span>
            <span class="stat-value"><?= number_format($jumlahTransaksi, 0, ',', '.') ?></span>
            <span class="stat-desc">Total transaksi dicatat</span>
        </div>
        <div class="stat-icon stat-icon-tx">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
            </svg>
        </div>
    </div>

    <!-- Kartu 4: Saldo Bersih Kas -->
    <div class="stat-card stat-card-balance">
        <div class="stat-info">
            <span class="stat-label">Saldo Bersih Kas</span>
            <span class="stat-value" style="color: <?= $saldoBersih >= 0 ? 'var(--color-primary)' : 'var(--color-danger)' ?>;">
                <?= formatRupiah($saldoBersih) ?>
            </span>
            <span class="stat-desc">Penerimaan - Pengeluaran Kas</span>
        </div>
        <div class="stat-icon stat-icon-balance">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
                <circle cx="16" cy="15" r="1.5" fill="currentColor"></circle>
            </svg>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <!-- TABEL TRANSAKSI TERBARU -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <div class="card-title-group">
                <h3>Riwayat Transaksi Terbaru</h3>
                <p>7 transaksi mutasi kas terakhir yang dicatat ke sistem</p>
            </div>
            <a href="riwayat.php" class="btn btn-secondary btn-sm">
                Lihat Semua &rarr;
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Bukti</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                            <tr>
                                <td colspan="6" class="text-center" style="padding: 3rem 1rem; color: var(--text-muted);">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 0.5rem; opacity: 0.5;">
                                        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                        <line x1="9" y1="9" x2="15" y2="15"></line>
                                        <line x1="15" y1="9" x2="9" y2="15"></line>
                                    </svg>
                                    <div>Belum ada transaksi kas yang dicatat.</div>
                                    <div style="margin-top: 0.5rem;">
                                        <a href="transaksi_masuk.php" class="btn btn-primary btn-sm">Catat Kas Pertama</a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $tx): ?>
                                <tr>
                                    <td><?= formatTanggalIndo($tx['tanggal']) ?></td>
                                    <td><code style="font-weight: 600;"><?= e($tx['no_bukti']) ?></code></td>
                                    <td>
                                        <?php if ($tx['jenis'] === 'masuk'): ?>
                                            <span class="badge badge-masuk">&darr; Kas Masuk</span>
                                        <?php else: ?>
                                            <span class="badge badge-keluar">&uarr; Kas Keluar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-category"><?= e($tx['kategori']) ?></span></td>
                                    <td style="max-width: 250px;" title="<?= e($tx['keterangan']) ?>">
                                        <span style="display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;">
                                            <?= e($tx['keterangan']) ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <span class="<?= $tx['jenis'] === 'masuk' ? 'amount-masuk' : 'amount-keluar' ?>">
                                            <?= $tx['jenis'] === 'masuk' ? '+' : '-' ?> <?= formatRupiah($tx['nominal']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- WIDGET RINGKASAN KATEGORI & AKSI CEPAT -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Card Pengeluaran Berdasarkan Kategori -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <div class="card-title-group">
                    <h3>Kategori Beban Terbesar</h3>
                    <p>Pos pengeluaran kas kecil teratas</p>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($topKategoriKeluar)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; margin: 1rem 0;">Belum ada data pengeluaran kas.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($topKategoriKeluar as $item): ?>
                            <?php 
                                $catTotal = (int) $item['total'];
                                $percent = $totalKeluar > 0 ? round(($catTotal / $totalKeluar) * 100, 1) : 0;
                            ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem;">
                                    <span><?= e($item['kategori']) ?> (<?= $item['count'] ?>x)</span>
                                    <span style="color: var(--color-danger);"><?= formatRupiah($catTotal) ?></span>
                                </div>
                                <div style="height: 6px; background-color: var(--bg-surface-alt); border-radius: 99px; overflow: hidden;">
                                    <div style="width: <?= min(100, $percent) ?>%; height: 100%; background: linear-gradient(90deg, #ef4444, #f59e0b); border-radius: 99px;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Panduan Singkat -->
        <div class="card" style="margin-bottom: 0; background-color: var(--bg-surface-alt);">
            <div class="card-body">
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    Informasi KasKita
                </h4>
                <p style="font-size: 0.82rem; color: var(--text-secondary); line-height: 1.5; margin-bottom: 0.75rem;">
                    Sistem ini mengisolasi data per-pengguna secara aman. Transaksi yang Anda buat hanya dapat diakses oleh akun Anda (<code><?= e($user['username']) ?></code>).
                </p>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="template.csv" download class="btn btn-secondary btn-sm" style="flex: 1;">
                        &darr; Template CSV
                    </a>
                    <a href="import.php" class="btn btn-outline-primary btn-sm" style="flex: 1;">
                        &uarr; Import Data
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

