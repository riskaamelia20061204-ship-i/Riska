<?php
/**
 * KasKita - Modul Pengeluaran Kas Kecil (Kas Keluar)
 * File: transaksi_keluar.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Pengeluaran Kas Kecil';
$pageSubtitle = 'Pencatatan dan Pengendalian Beban Pengeluaran Kas Kecil (Petty Cash)';

$user = currentUser();
$userId = $user['id'];

// Daftar Kategori Standar Kas Kecil Keluar
$kategoriKeluarOptions = [
    'ATK',
    'Transportasi',
    'Konsumsi',
    'Biaya Telepon & Internet',
    'Listrik & Air',
    'Fotokopi & Percetakan',
    'Kebersihan & Keperluan Kantor',
    'Perbaikan & Pemeliharaan',
    'Biaya Operasional Lainnya'
];

// Inisialisasi variabel formulir
$tanggal = date('Y-m-d');
$noBukti = generateNoBukti($pdo, $userId, 'keluar');
$kategori = 'ATK';
$keterangan = '';
$nominal = '';
$editId = 0;
$editMode = false;
$openModalOnError = false;

// ----------------------------------------------------
// 1. PROSES FORM: TAMBAH, EDIT, & HAPUS
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('danger', 'Validasi keamanan formulir (CSRF) gagal. Silakan coba lagi.');
        header("Location: transaksi_keluar.php");
        exit;
    }

    $action = $_POST['action'] ?? 'store';

    // A. HAPUS TRANSAKSI
    if ($action === 'delete') {
        $deleteId = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id AND jenis = 'keluar'");
            $stmt->execute(['id' => $deleteId, 'user_id' => $userId]);

            if ($stmt->rowCount() > 0) {
                setFlash('success', 'Transaksi pengeluaran kas kecil berhasil dihapus.');
            } else {
                setFlash('warning', 'Transaksi tidak ditemukan atau Anda tidak memiliki akses.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menghapus data: ' . $e->getMessage());
        }
        header("Location: transaksi_keluar.php");
        exit;
    }

    // B. SIMPAN (BARU) ATAU PERBARUI (EDIT)
    if ($action === 'store' || $action === 'update') {
        $tanggal     = trim($_POST['tanggal'] ?? '');
        $noBukti     = trim($_POST['no_bukti'] ?? '');
        $kategori    = trim($_POST['kategori'] ?? '');
        $keterangan  = trim($_POST['keterangan'] ?? '');
        $nominalRaw  = trim($_POST['nominal'] ?? '');
        $nominalClean = cleanNominal($nominalRaw);

        // Validasi Server
        $errors = [];
        if (empty($tanggal) || !strtotime($tanggal)) {
            $errors[] = 'Tanggal transaksi tidak valid.';
        }
        if (empty($noBukti)) {
            $errors[] = 'Nomor bukti transaksi wajib diisi.';
        }
        if (empty($kategori)) {
            $errors[] = 'Kategori transaksi wajib dipilih.';
        }
        if (empty($keterangan)) {
            $errors[] = 'Keterangan transaksi wajib diisi.';
        }
        if ($nominalClean <= 0) {
            $errors[] = 'Nominal uang harus lebih besar dari Rp0 (minimal Rp1).';
        }

        if (!empty($errors)) {
            $nominal = $nominalClean > 0 ? formatNominalAngka($nominalClean) : $nominalRaw;
            if ($action === 'update') {
                $editMode = true;
                $editId = (int)($_POST['id'] ?? 0);
            } else {
                $openModalOnError = true;
            }
            setFlash('danger', implode(' | ', $errors));
        } else {
            try {
                if ($action === 'store') {
                    // Cek duplikasi nomor bukti untuk user ini
                    $stmtCheck = $pdo->prepare("SELECT id FROM transactions WHERE user_id = :user_id AND no_bukti = :no_bukti");
                    $stmtCheck->execute(['user_id' => $userId, 'no_bukti' => $noBukti]);
                    if ($stmtCheck->fetch()) {
                        $noBukti .= '-' . rand(10, 99);
                    }

                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, tanggal, no_bukti, jenis, kategori, keterangan, nominal, created_at) VALUES (:user_id, :tanggal, :no_bukti, 'keluar', :kategori, :keterangan, :nominal, NOW())");
                    $stmt->execute([
                        'user_id'    => $userId,
                        'tanggal'    => $tanggal,
                        'no_bukti'   => $noBukti,
                        'kategori'   => $kategori,
                        'keterangan' => $keterangan,
                        'nominal'    => $nominalClean
                    ]);

                    setFlash('success', 'Transaksi pengeluaran kas kecil berhasil dicatat!');
                } else {
                    $editId = (int)($_POST['id'] ?? 0);
                    $stmt = $pdo->prepare("UPDATE transactions SET tanggal = :tanggal, no_bukti = :no_bukti, kategori = :kategori, keterangan = :keterangan, nominal = :nominal WHERE id = :id AND user_id = :user_id AND jenis = 'keluar'");
                    $stmt->execute([
                        'tanggal'    => $tanggal,
                        'no_bukti'   => $noBukti,
                        'kategori'   => $kategori,
                        'keterangan' => $keterangan,
                        'nominal'    => $nominalClean,
                        'id'         => $editId,
                        'user_id'    => $userId
                    ]);

                    setFlash('success', 'Data transaksi pengeluaran kas kecil berhasil diperbarui!');
                }
                header("Location: transaksi_keluar.php");
                exit;
            } catch (PDOException $e) {
                setFlash('danger', 'Gagal memproses data transaksi: ' . $e->getMessage());
            }
        }
    }
}

// ----------------------------------------------------
// 2. AMBIL DATA UNTUK MODE EDIT
// ----------------------------------------------------
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    try {
        $stmtEdit = $pdo->prepare("SELECT * FROM transactions WHERE id = :id AND user_id = :user_id AND jenis = 'keluar' LIMIT 1");
        $stmtEdit->execute(['id' => $editId, 'user_id' => $userId]);
        $editData = $stmtEdit->fetch();
        if ($editData) {
            $editMode   = true;
            $tanggal    = $editData['tanggal'];
            $noBukti    = $editData['no_bukti'];
            $kategori   = $editData['kategori'];
            $keterangan = $editData['keterangan'];
            $nominal    = formatNominalAngka($editData['nominal']);
        } else {
            setFlash('warning', 'Data transaksi pengeluaran tidak ditemukan.');
        }
    } catch (PDOException $e) {
        setFlash('danger', 'Error: ' . $e->getMessage());
    }
}

// ----------------------------------------------------
// 3. FILTER, PENCARIAN & PAGINASI
// ----------------------------------------------------
$search    = trim($_GET['search'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate   = trim($_GET['end_date'] ?? '');
$catFilter = trim($_GET['kategori'] ?? '');

$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Susun Query Filter
$where = ["user_id = :user_id", "jenis = 'keluar'"];
$params = ['user_id' => $userId];

if (!empty($search)) {
    $where[] = "(no_bukti LIKE :search OR keterangan LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if (!empty($startDate)) {
    $where[] = "tanggal >= :start_date";
    $params['start_date'] = $startDate;
}

if (!empty($endDate)) {
    $where[] = "tanggal <= :end_date";
    $params['end_date'] = $endDate;
}

if (!empty($catFilter)) {
    $where[] = "kategori = :kategori";
    $params['kategori'] = $catFilter;
}

$whereSql = implode(' AND ', $where);

// Hitung Total Data dan Total Nominal Filter
$totalItems = 0;
$totalNominalFilter = 0;
$transactions = [];

if ($dbConnected) {
    try {
        $countQuery = "SELECT COUNT(*) as total_count, COALESCE(SUM(nominal), 0) as total_nominal FROM transactions WHERE " . $whereSql;
        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute($params);
        $stats = $stmtCount->fetch();
        $totalItems = (int)$stats['total_count'];
        $totalNominalFilter = (int)$stats['total_nominal'];

        $totalPages = ceil($totalItems / $limit);

        // Ambil Data Halaman
        $dataQuery = "SELECT * FROM transactions WHERE " . $whereSql . " ORDER BY tanggal DESC, id DESC LIMIT :limit OFFSET :offset";
        $stmtData = $pdo->prepare($dataQuery);
        foreach ($params as $k => $v) {
            $stmtData->bindValue(':' . $k, $v);
        }
        $stmtData->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtData->execute();
        $transactions = $stmtData->fetchAll();
    } catch (PDOException $e) {
        setFlash('danger', 'Gagal memuat daftar transaksi: ' . $e->getMessage());
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h3 style="font-size: 1.35rem; font-weight: 700; color: var(--text-primary);">
            Modul Pengeluaran Kas Kecil (Kas Keluar)
        </h3>
        <p style="font-size: 0.82rem; color: var(--text-muted);">
            Catat beban ATK, konsumsi rapat, ongkos transportasi, dan pengeluaran harian lainnya.
        </p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <button type="button" class="btn btn-danger" onclick="openModal('modalTransaksiKeluar')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            + Catat Pengeluaran Kas
        </button>
    </div>
</div>

<!-- FILTER & PENCARIAN -->
<div class="filter-bar">
    <form method="GET" action="transaksi_keluar.php" class="filter-form">
        <div class="filter-item">
            <label class="filter-label">Pencarian</label>
            <input type="text" name="search" class="form-control" placeholder="No. Bukti / Keterangan..." value="<?= e($search) ?>">
        </div>

        <div class="filter-item">
            <label class="filter-label">Kategori</label>
            <select name="kategori" class="form-control">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriKeluarOptions as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= $catFilter === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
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
            <button type="submit" class="btn btn-primary" title="Terapkan Filter">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                Cari
            </button>
            <a href="transaksi_keluar.php" class="btn btn-secondary" title="Reset Filter">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- INFORMASI TOTAL DARI FILTER -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; font-size: 0.88rem; flex-wrap: wrap; gap: 0.5rem;">
    <div>
        Menampilkan <strong><?= count($transactions) ?></strong> dari total <strong><?= $totalItems ?></strong> transaksi pengeluaran.
    </div>
    <div style="background-color: var(--color-danger-light); color: var(--color-danger-dark); padding: 0.4rem 0.9rem; border-radius: var(--radius-md); font-weight: 700; border: 1px solid rgba(239,68,68,0.2);">
        Total Beban Pengeluaran Terfilter: <?= formatRupiah($totalNominalFilter) ?>
    </div>
</div>

<!-- TABEL PENGELUARAN KAS KECIL -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Tanggal</th>
                        <th>No. Bukti</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th class="text-right">Nominal Uang</th>
                        <th class="text-center" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 3rem 1rem; color: var(--text-muted);">
                                Tidak ada data transaksi pengeluaran kas kecil yang sesuai filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; foreach ($transactions as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= formatTanggalIndo($row['tanggal']) ?></td>
                                <td><code><?= e($row['no_bukti']) ?></code></td>
                                <td><span class="badge badge-keluar"><?= e($row['kategori']) ?></span></td>
                                <td><?= e($row['keterangan']) ?></td>
                                <td class="text-right amount-keluar">
                                    - <?= formatRupiah($row['nominal']) ?>
                                </td>
                                <td class="text-center">
                                    <div style="display: flex; justify-content: center; gap: 0.4rem;">
                                        <a href="transaksi_keluar.php?edit=<?= $row['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Transaksi">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </a>

                                        <form method="POST" action="transaksi_keluar.php" style="display: inline;" onsubmit="return confirmDelete(<?= e(json_encode('Hapus transaksi pengeluaran ' . $row['no_bukti'] . '?')) ?>);">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus Transaksi">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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
                Halaman <?= $page ?> dari <?= $totalPages ?>
            </div>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">&laquo; Prev</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <div class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="page-link"><?= $i ?></a>
                    </div>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL FORM TAMBAH / EDIT TRANSAKSI KELUAR -->
<div class="modal-backdrop <?= ($editMode || $openModalOnError) ? 'show' : '' ?>" id="modalTransaksiKeluar">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">
                <?= $editMode ? 'Edit Pengeluaran Kas Kecil' : 'Catat Pengeluaran Kas Kecil' ?>
            </h3>
            <button type="button" class="modal-close" onclick="<?= $editMode ? "location.href='transaksi_keluar.php'" : "closeModal('modalTransaksiKeluar')" ?>">&times;</button>
        </div>
        <form method="POST" action="transaksi_keluar.php" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="<?= $editMode ? 'update' : 'store' ?>">
            <?php if ($editMode): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>

            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Transaksi <span class="required">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= e($tanggal) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nomor Bukti <span class="required">*</span></label>
                        <input type="text" name="no_bukti" class="form-control" value="<?= e($noBukti) ?>" required placeholder="Contoh: KK-20261028-0001">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori Beban <span class="required">*</span></label>
                        <select name="kategori" class="form-control" required>
                            <?php foreach ($kategoriKeluarOptions as $opt): ?>
                                <option value="<?= e($opt) ?>" <?= $kategori === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nominal Uang (Rp) <span class="required">*</span></label>
                        <div class="input-group">
                            <span class="input-prefix">Rp</span>
                            <input type="text" name="nominal" class="form-control rupiah-input" placeholder="0" value="<?= e($nominal) ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan / Rincian Pengeluaran <span class="required">*</span></label>
                    <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Pembelian kertas HVS A4 2 rim dan tinta printer hitam untuk operasional sekretariat" required><?= e($keterangan) ?></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="<?= $editMode ? "location.href='transaksi_keluar.php'" : "closeModal('modalTransaksiKeluar')" ?>">
                    Batal
                </button>
                <button type="submit" class="btn btn-danger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                    <?= $editMode ? 'Simpan Perubahan' : 'Simpan Pengeluaran Kas' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

