<?php
/**
 * KasKita - Import Transaksi (CSV & Excel)
 * File: import.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Import Transaksi';
$pageSubtitle = 'Impor Data Transaksi Kas Massal dari File CSV atau Excel';

$user = currentUser();
$userId = $user['id'];

$importResults = null;

// PROSES UPLOAD & IMPORT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('danger', 'Validasi keamanan formulir gagal. Silakan coba lagi.');
        header("Location: import.php");
        exit;
    }

    if (!isset($_FILES['file_transaksi']) || $_FILES['file_transaksi']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Silakan pilih file CSV atau Excel yang valid untuk diunggah.');
        header("Location: import.php");
        exit;
    }

    $uploadedFile = $_FILES['file_transaksi']['tmp_name'];
    $fileName = $_FILES['file_transaksi']['name'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $successCount = 0;
    $failedCount = 0;
    $errors = [];
    $rowsData = [];

    // 1. Ekstraksi Data Berdasarkan Tipe File
    if ($fileExt === 'csv' || $fileExt === 'txt') {
        // Parsing CSV Native PHP (100% tanpa Composer)
        if (($handle = fopen($uploadedFile, "r")) !== FALSE) {
            // Deteksi UTF-8 BOM
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            // Baca Header
            $rawHeader = fgetcsv($handle, 10000, ",");
            // Coba titik koma (;) jika koma menghasilkan 1 kolom
            if ($rawHeader && count($rawHeader) === 1 && strpos($rawHeader[0], ';') !== false) {
                rewind($handle);
                if ($bom === "\xEF\xBB\xBF") fread($handle, 3);
                $delimiter = ';';
                $rawHeader = fgetcsv($handle, 10000, $delimiter);
            } else {
                $delimiter = ',';
            }

            if (!$rawHeader) {
                $errors[] = "File CSV kosong atau format header tidak terbaca.";
            } else {
                $cleanHeader = array_map(function($h) {
                    return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
                }, $rawHeader);

                // Validasi Kolom Minimal
                $requiredCols = ['tanggal', 'jenis', 'kategori', 'no_bukti', 'nominal', 'keterangan'];
                $colMap = [];
                foreach ($requiredCols as $req) {
                    $idx = array_search($req, $cleanHeader);
                    if ($idx === false) {
                        $errors[] = "Kolom header wajib '{$req}' tidak ditemukan pada file CSV.";
                    } else {
                        $colMap[$req] = $idx;
                    }
                }

                if (empty($errors)) {
                    $rowNum = 1;
                    while (($data = fgetcsv($handle, 10000, $delimiter)) !== FALSE) {
                        $rowNum++;
                        // Abaikan baris kosong
                        if (empty(array_filter($data, function($v) { return $v !== null && trim((string)$v) !== ''; }))) {
                            continue;
                        }

                        $rowEntry = [
                            'row'        => $rowNum,
                            'tanggal'    => trim($data[$colMap['tanggal']] ?? ''),
                            'jenis'      => strtolower(trim($data[$colMap['jenis']] ?? '')),
                            'kategori'   => trim($data[$colMap['kategori']] ?? ''),
                            'no_bukti'   => trim($data[$colMap['no_bukti']] ?? ''),
                            'nominal'    => trim($data[$colMap['nominal']] ?? ''),
                            'keterangan' => trim($data[$colMap['keterangan']] ?? ''),
                        ];
                        $rowsData[] = $rowEntry;
                    }
                }
            }
            fclose($handle);
        } else {
            $errors[] = "Gagal membuka file CSV yang diunggah.";
        }
    } elseif ($fileExt === 'xlsx' || $fileExt === 'xls') {
        // Cek apakah PhpSpreadsheet tersedia via Composer
        if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($uploadedFile);
                $worksheet = $spreadsheet->getActiveSheet();
                $excelRows = $worksheet->toArray(null, true, true, false);

                if (!empty($excelRows)) {
                    $rawHeader = array_shift($excelRows);
                    $cleanHeader = array_map(function($h) {
                        return strtolower(trim((string)$h));
                    }, $rawHeader);

                    $requiredCols = ['tanggal', 'jenis', 'kategori', 'no_bukti', 'nominal', 'keterangan'];
                    $colMap = [];
                    foreach ($requiredCols as $req) {
                        $idx = array_search($req, $cleanHeader);
                        if ($idx === false) {
                            $errors[] = "Kolom header wajib '{$req}' tidak ditemukan pada lembar kerja Excel.";
                        } else {
                            $colMap[$req] = $idx;
                        }
                    }

                    if (empty($errors)) {
                        $rowNum = 1;
                        foreach ($excelRows as $data) {
                            $rowNum++;
                            if (empty(array_filter($data, function($v) { return $v !== null && trim((string)$v) !== ''; }))) continue;

                            $rowsData[] = [
                                'row'        => $rowNum,
                                'tanggal'    => trim((string)($data[$colMap['tanggal']] ?? '')),
                                'jenis'      => strtolower(trim((string)($data[$colMap['jenis']] ?? ''))),
                                'kategori'   => trim((string)($data[$colMap['kategori']] ?? '')),
                                'no_bukti'   => trim((string)($data[$colMap['no_bukti']] ?? '')),
                                'nominal'    => trim((string)($data[$colMap['nominal']] ?? '')),
                                'keterangan' => trim((string)($data[$colMap['keterangan']] ?? '')),
                            ];
                        }
                    }
                } else {
                    $errors[] = "File Excel kosong.";
                }
            } catch (Exception $e) {
                $errors[] = "Gagal membaca file Excel: " . $e->getMessage();
            }
        } else {
            $errors[] = "Library PhpSpreadsheet belum dipasang via Composer untuk membaca format .xlsx. Gunakan format CSV atau pasang dependensi terlebih dahulu.";
        }
    } else {
        $errors[] = "Format file tidak didukung. Harap unggah file berekstensi .csv atau .xlsx.";
    }

    // 2. Validasi Tiap Baris dan Simpan ke Database
    if (empty($errors) && !empty($rowsData)) {
        try {
            $pdo->beginTransaction();

            $insertStmt = $pdo->prepare("INSERT INTO transactions (user_id, tanggal, no_bukti, jenis, kategori, keterangan, nominal, created_at) VALUES (:user_id, :tanggal, :no_bukti, :jenis, :kategori, :keterangan, :nominal, NOW())");

            foreach ($rowsData as $row) {
                $rowErrors = [];

                // Normalisasi dan validasi tanggal
                $tglParsed = date('Y-m-d', strtotime($row['tanggal']));
                if (!$tglParsed || $tglParsed === '1970-01-01') {
                    $rowErrors[] = "Format tanggal tidak valid (gunakan YYYY-MM-DD)";
                }

                // Validasi jenis transaksi
                if (!in_array($row['jenis'], ['masuk', 'keluar'])) {
                    $rowErrors[] = "Jenis transaksi harus 'masuk' atau 'keluar' (ditemukan: '{$row['jenis']}')";
                }

                // Validasi kategori
                if (empty($row['kategori'])) {
                    $rowErrors[] = "Kategori tidak boleh kosong";
                }

                // Validasi nomor bukti
                if (empty($row['no_bukti'])) {
                    $row['no_bukti'] = generateNoBukti($pdo, $userId, $row['jenis'] === 'masuk' ? 'masuk' : 'keluar');
                }

                // Validasi nominal
                $nominalNum = cleanNominal($row['nominal']);
                if ($nominalNum <= 0) {
                    $rowErrors[] = "Nominal harus angka lebih dari 0";
                }

                // Validasi keterangan
                if (empty($row['keterangan'])) {
                    $rowErrors[] = "Keterangan tidak boleh kosong";
                }

                if (!empty($rowErrors)) {
                    $failedCount++;
                    $errors[] = "Baris #{$row['row']}: " . implode(', ', $rowErrors);
                } else {
                    $insertStmt->execute([
                        'user_id'    => $userId,
                        'tanggal'    => $tglParsed,
                        'no_bukti'   => $row['no_bukti'],
                        'jenis'      => $row['jenis'],
                        'kategori'   => $row['kategori'],
                        'keterangan' => $row['keterangan'],
                        'nominal'    => $nominalNum
                    ]);
                    $successCount++;
                }
            }

            $pdo->commit();

            if ($successCount > 0) {
                setFlash('success', "Proses import selesai. Berhasil mengimpor {$successCount} data transaksi.");
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Kesalahan transaksi database: " . $e->getMessage();
        }
    }

    $importResults = [
        'total'   => count($rowsData),
        'success' => $successCount,
        'failed'  => $failedCount,
        'errors'  => $errors
    ];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h3 style="font-size: 1.35rem; font-weight: 700; color: var(--text-primary);">
            Import Data Transaksi Kas
        </h3>
        <p style="font-size: 0.82rem; color: var(--text-muted);">
            Unggah file CSV atau Excel untuk menambahkan banyak transaksi mutasi kas sekaligus.
        </p>
    </div>
    <div>
        <a href="template.csv" download class="btn btn-secondary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            Unduh Template CSV
        </a>
    </div>
</div>

<?php if ($importResults !== null): ?>
    <!-- LAPORAN HASIL IMPORT -->
    <div class="card" style="border-left: 4px solid <?= $importResults['failed'] > 0 ? 'var(--color-warning)' : 'var(--color-success)' ?>;">
        <div class="card-header">
            <div class="card-title-group">
                <h3>Hasil Pemrosesan File Impor</h3>
                <p>Ringkasan validasi baris data transaksi</p>
            </div>
        </div>
        <div class="card-body">
            <div style="display: flex; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
                <div style="flex: 1; min-width: 140px; background: var(--bg-surface-alt); padding: 1rem; border-radius: var(--radius-md); text-align: center;">
                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Total Baris</div>
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);"><?= $importResults['total'] ?></div>
                </div>
                <div style="flex: 1; min-width: 140px; background: var(--color-success-light); padding: 1rem; border-radius: var(--radius-md); text-align: center;">
                    <div style="font-size: 0.75rem; color: var(--color-success-dark); font-weight: 600; text-transform: uppercase;">Berhasil Diimpor</div>
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--color-success);"><?= $importResults['success'] ?></div>
                </div>
                <div style="flex: 1; min-width: 140px; background: var(--color-danger-light); padding: 1rem; border-radius: var(--radius-md); text-align: center;">
                    <div style="font-size: 0.75rem; color: var(--color-danger-dark); font-weight: 600; text-transform: uppercase;">Gagal / Dilewati</div>
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--color-danger);"><?= $importResults['failed'] ?></div>
                </div>
            </div>

            <?php if (!empty($importResults['errors'])): ?>
                <div style="margin-top: 1rem;">
                    <h4 style="font-size: 0.9rem; font-weight: 700; color: var(--color-danger); margin-bottom: 0.5rem;">
                        Catatan Kendala / Baris yang Gagal:
                    </h4>
                    <ul style="background: var(--bg-surface-alt); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.75rem 1.25rem; font-size: 0.82rem; color: var(--text-secondary); max-height: 200px; overflow-y: auto;">
                        <?php foreach ($importResults['errors'] as $err): ?>
                            <li style="margin-bottom: 0.35rem; list-style: disc inside;"><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div style="margin-top: 1.25rem;">
                <a href="riwayat.php" class="btn btn-primary btn-sm">Lihat Transaksi di Riwayat &rarr;</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="import-grid">
    <!-- FORM UPLOAD -->
    <div class="card">
        <div class="card-header">
            <div class="card-title-group">
                <h3>Unggah Berkas Transaksi</h3>
                <p>Pilih berkas format .CSV atau .XLSX sesuai format baku</p>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="import.php" enctype="multipart/form-data">
                <?= csrfField() ?>

                <div class="form-group">
                    <label class="form-label">Pilih Berkas CSV / Excel <span class="required">*</span></label>
                    <input type="file" name="file_transaksi" class="form-control" accept=".csv, .xlsx, .xls, .txt" required>
                    <small style="display: block; margin-top: 0.35rem; color: var(--text-muted); font-size: 0.78rem;">
                        Format yang didukung: <strong>.csv</strong> (direkomendasikan) atau <strong>.xlsx</strong> (membutuhkan PhpSpreadsheet).
                    </small>
                </div>

                <div style="background-color: var(--bg-surface-alt); border-radius: var(--radius-md); padding: 1rem; margin-bottom: 1.5rem; font-size: 0.82rem;">
                    <strong>Aturan Pengisian Data:</strong>
                    <ul style="margin-top: 0.5rem; padding-left: 1.2rem; line-height: 1.6; list-style: circle;">
                        <li><strong>tanggal:</strong> Format YYYY-MM-DD (contoh: <code>2026-10-28</code>)</li>
                        <li><strong>jenis:</strong> Harus berisi kata <code>masuk</code> atau <code>keluar</code></li>
                        <li><strong>kategori:</strong> Nama kategori (contoh: <code>Penjualan</code>, <code>ATK</code>, <code>Konsumsi</code>)</li>
                        <li><strong>no_bukti:</strong> Kode bukti transaksi (contoh: <code>KM-20261028-0001</code>)</li>
                        <li><strong>nominal:</strong> Angka nominal bulat mulai dari 1 (contoh: <code>1</code>, <code>10000</code>, atau <code>1.500.000</code>)</li>
                        <li><strong>keterangan:</strong> Uraian rincian transaksi kas</li>
                    </ul>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    Mulai Proses Import Data
                </button>
            </form>
        </div>
    </div>

    <!-- PETUNJUK & CONTOH DATA -->
    <div class="card">
        <div class="card-header">
            <div class="card-title-group">
                <h3>Contoh Struktur Template</h3>
                <p>Pratinjau header dan baris data</p>
            </div>
        </div>
        <div class="card-body">
            <p style="font-size: 0.82rem; color: var(--text-secondary); margin-bottom: 1rem;">
                Pastikan baris pertama (baris header) dari file CSV atau Excel Anda memiliki nama kolom persis seperti berikut:
            </p>

            <div style="background: #0f172a; color: #38bdf8; padding: 1rem; border-radius: var(--radius-md); font-family: monospace; font-size: 0.78rem; overflow-x: auto; line-height: 1.5; margin-bottom: 1.25rem;">
                tanggal,jenis,kategori,no_bukti,nominal,keterangan<br>
                2026-10-26,masuk,Penjualan,KM-20261026-0001,1500000,Penjualan merchandise modul<br>
                2026-10-27,keluar,ATK,KK-20261027-0001,120000,Beli kertas HVS A4 & pulpen
            </div>

            <div class="alert alert-info" style="margin-bottom: 0;">
                <div class="alert-content" style="font-size: 0.8rem;">
                    <strong>Isolasi Pengguna Aman:</strong><br>
                    Seluruh data transaksi yang diimpor akan secara otomatis ditautkan ke akun Anda saat ini (<code><?= e($user['username']) ?></code>), sehingga tidak akan tercampur dengan pengguna lain.
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

