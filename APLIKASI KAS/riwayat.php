<?php
/**
 * KasKita - Riwayat dan Laporan Seluruh Transaksi Kas
 * File: riwayat.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Riwayat Transaksi';
$pageSubtitle = 'Semua Catatan Mutasi Penerimaan dan Pengeluaran Kas';

$user = currentUser();
$userId = $user['id'];

// ----------------------------------------------------
// 1. PROSES HAPUS DARI RIWAYAT
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verifyCsrfToken()) {
        setFlash('danger', 'Validasi keamanan (CSRF) gagal. Silakan coba lagi.');
    } else {
        $delId = (int)($_POST['id'] ?? 0);
        try {
            $stmtDel = $pdo->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id");
            $stmtDel->execute(['id' => $delId, 'user_id' => $userId]);
            if ($stmtDel->rowCount() > 0) {
                setFlash('success', 'Transaksi berhasil dihapus dari riwayat.');
            } else {
                setFlash('warning', 'Transaksi tidak ditemukan atau bukan milik akun Anda.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
    header("Location: riwayat.php?" . http_build_query($_GET));
    exit;
}

// ----------------------------------------------------
// 2. FILTER & PENCARIAN
// ----------------------------------------------------
$search    = trim($_GET['search'] ?? '');
$jenis     = trim($_GET['jenis'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate   = trim($_GET['end_date'] ?? '');

$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$where = ["user_id = :user_id"];
$params = ['user_id' => $userId];

if (!empty($search)) {
    $where[] = "(no_bukti LIKE :search OR keterangan LIKE :search OR kategori LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if (!empty($jenis) && in_array($jenis, ['masuk', 'keluar'])) {
    $where[] = "jenis = :jenis";
    $params['jenis'] = $jenis;
}

if (!empty($startDate)) {
    $where[] = "tanggal >= :start_date";
    $params['start_date'] = $startDate;
}

if (!empty($endDate)) {
    $where[] = "tanggal <= :end_date";
    $params['end_date'] = $endDate;
}

$whereSql = implode(' AND ', $where);

// Ambil Statistik Terfilter & Data Transaksi
$totalItems = 0;
$totalMasukFilter = 0;
$totalKeluarFilter = 0;
$transactions = [];

if ($dbConnected) {
    try {
        // Query Agregat Filter
        $aggSql = "SELECT 
                    COUNT(*) as total_count,
                    COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
                    COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) as total_keluar
                   FROM transactions WHERE " . $whereSql;
        $stmtAgg = $pdo->prepare($aggSql);
        $stmtAgg->execute($params);
        $aggData = $stmtAgg->fetch();

        $totalItems = (int)$aggData['total_count'];
        $totalMasukFilter = (int)$aggData['total_masuk'];
        $totalKeluarFilter = (int)$aggData['total_keluar'];
        $saldoBersihFilter = $totalMasukFilter - $totalKeluarFilter;

        $totalPages = ceil($totalItems / $limit);

        // Ambil Daftar Transaksi
        $dataSql = "SELECT * FROM transactions WHERE " . $whereSql . " ORDER BY tanggal DESC, id DESC LIMIT :limit OFFSET :offset";
        $stmtData = $pdo->prepare($dataSql);
        foreach ($params as $k => $v) {
            $stmtData->bindValue(':' . $k, $v);
        }
        $stmtData->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtData->execute();
        $transactions = $stmtData->fetchAll();

    } catch (PDOException $e) {
        setFlash('danger', 'Gagal memuat riwayat transaksi: ' . $e->getMessage());
    }
}

// Susun URL untuk Export sesuai parameter filter saat ini
$exportParams = http_build_query([
    'search'     => $search,
    'jenis'      => $jenis,
    'start_date' => $startDate,
    'end_date'   => $endDate
]);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h3 style="font-size: 1.35rem; font-weight: 700; color: var(--text-primary);">
            Riwayat dan Laporan Transaksi Kas
        </h3>
        <p style="font-size: 0.82rem; color: var(--text-muted);">
            Lacak seluruh mutasi keluar-masuk kas kecil dengan pencarian dan filter tanggal fleksibel.
        </p>
    </div>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <a href="export.php?format=excel&<?= $exportParams ?>" class="btn btn-secondary btn-sm" title="Ekspor ke File Excel / Spreadsheet">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="8" y1="13" x2="16" y2="13"></line>
                <line x1="8" y1="17" x2="16" y2="17"></line>
            </svg>
            Ekspor Excel
        </a>
        <a href="export.php?format=csv&<?= $exportParams ?>" class="btn btn-secondary btn-sm" title="Ekspor ke Format CSV">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            Ekspor CSV
        </a>
        <a href="export_pdf.php?<?= $exportParams ?>" target="_blank" class="btn btn-primary btn-sm" title="Buka / Cetak Laporan PDF">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Cetak / PDF
        </a>
    </div>
</div>

<!-- FILTER BAR -->
<div class="filter-bar">
    <form method="GET" action="riwayat.php" class="filter-form">
        <div class="filter-item">
            <label class="filter-label">Kata Kunci Pencarian</label>
            <input type="text" name="search" class="form-control" placeholder="No. Bukti / Kategori / Keterangan..." value="<?= e($search) ?>">
        </div>

        <div class="filter-item">
            <label class="filter-label">Jenis Transaksi</label>
            <select name="jenis" class="form-control">
                <option value="">Semua Jenis (Masuk & Keluar)</option>
                <option value="masuk" <?= $jenis === 'masuk' ? 'selected' : '' ?>>Penerimaan Kas (Masuk)</option>
                <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>Kas Kecil (Keluar)</option>
            </select>
        </div>

        <div class="filter-item">
            <label class="filter-label">Tanggal Awal</label>
            <input type="date" name="start_date" class="form-control" value="<?= e($startDate) ?>">
        </div>

        <div class="filter-item">
            <label class="filter-label">Tanggal Akhir</label>
            <input type="date" name="end_date" class="form-control" value="<?= e($endDate) ?>">
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                Filter Data
            </button>
            <a href="riwayat.php" class="btn btn-secondary">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- KARTU RINGKASAN HASIL FILTER -->
<div class="stats-grid stats-grid-3" style="margin-bottom: 1.5rem;">
    <div class="stat-card" style="padding: 1rem 1.25rem;">
        <div class="stat-info">
            <span class="stat-label">Total Masuk (Terfilter)</span>
            <span class="stat-value" style="font-size: 1.35rem; color: var(--color-success);"><?= formatRupiah($totalMasukFilter) ?></span>
        </div>
        <div class="stat-icon stat-icon-income" style="width: 42px; height: 42px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="8 12 12 8 16 12"></polyline>
                <line x1="12" y1="16" x2="12" y2="8"></line>
            </svg>
        </div>
    </div>

    <div class="stat-card" style="padding: 1rem 1.25rem;">
        <div class="stat-info">
            <span class="stat-label">Total Keluar (Terfilter)</span>
            <span class="stat-value" style="font-size: 1.35rem; color: var(--color-danger);"><?= formatRupiah($totalKeluarFilter) ?></span>
        </div>
        <div class="stat-icon stat-icon-expense" style="width: 42px; height: 42px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="16 12 12 16 8 12"></polyline>
                <line x1="12" y1="8" x2="12" y2="16"></line>
            </svg>
        </div>
    </div>

    <div class="stat-card stat-card-balance" style="padding: 1rem 1.25rem;">
        <div class="stat-info">
            <span class="stat-label">Saldo Mutasi (Terfilter)</span>
            <span class="stat-value" style="font-size: 1.35rem; color: <?= $saldoBersihFilter >= 0 ? 'var(--color-primary)' : 'var(--color-danger)' ?>;">
                <?= formatRupiah($saldoBersihFilter) ?>
            </span>
        </div>
        <div class="stat-icon stat-icon-balance" style="width: 42px; height: 42px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
        </div>
    </div>
</div>

<!-- TABEL RIWAYAT TRANSAKSI LENGKAP -->
<div class="card">
    <div class="card-header">
        <div class="card-title-group">
            <h3>Daftar Seluruh Mutasi Kas</h3>
            <p>Diurutkan dari transaksi paling baru</p>
        </div>
        <div style="font-size: 0.85rem; color: var(--text-muted);">
            Total Data: <strong><?= $totalItems ?></strong> baris
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Tanggal</th>
                        <th>No. Bukti</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th class="text-right">Penerimaan (Masuk)</th>
                        <th class="text-right">Pengeluaran (Keluar)</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 3rem 1rem; color: var(--text-muted);">
                                Tidak ada data transaksi yang ditemukan sesuai kriteria filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; foreach ($transactions as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= formatTanggalIndo($row['tanggal']) ?></td>
                                <td><code><?= e($row['no_bukti']) ?></code></td>
                                <td>
                                    <?php if ($row['jenis'] === 'masuk'): ?>
                                        <span class="badge badge-masuk">&darr; Kas Masuk</span>
                                    <?php else: ?>
                                        <span class="badge badge-keluar">&uarr; Kas Keluar</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-category"><?= e($row['kategori']) ?></span></td>
                                <td style="max-width: 280px;" title="<?= e($row['keterangan']) ?>">
                                    <?= e($row['keterangan']) ?>
                                </td>
                                <td class="text-right amount-masuk">
                                    <?= $row['jenis'] === 'masuk' ? formatRupiah($row['nominal']) : '-' ?>
                                </td>
                                <td class="text-right amount-keluar">
                                    <?= $row['jenis'] === 'keluar' ? formatRupiah($row['nominal']) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <div style="display: flex; justify-content: center; gap: 0.35rem;">
                                        <?php if ($row['jenis'] === 'masuk'): ?>
                                            <a href="transaksi_masuk.php?edit=<?= $row['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Transaksi Masuk">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </a>
                                        <?php else: ?>
                                            <a href="transaksi_keluar.php?edit=<?= $row['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Transaksi Keluar">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </a>
                                        <?php endif; ?>

                                        <form method="POST" action="riwayat.php" style="display: inline;" onsubmit="return confirmDelete(<?= e(json_encode('Hapus transaksi ' . $row['no_bukti'] . '?')) ?>);">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus Transaksi">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PAGINASI -->
    <?php if (isset($totalPages) && $totalPages > 1): ?>
        <div class="card-footer">
            <div style="font-size: 0.8rem; color: var(--text-muted);">
                Menampilkan halaman <?= $page ?> dari <?= $totalPages ?>
            </div>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">&laquo; Sebelumnya</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <div class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="page-link"><?= $i ?></a>
                    </div>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">Berikutnya &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

