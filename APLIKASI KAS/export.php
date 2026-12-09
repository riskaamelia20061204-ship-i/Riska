<?php
/**
 * KasKita - Ekspor Data Transaksi Kas (Excel .xlsx & .csv)
 * File: export.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$user = currentUser();
$userId = $user['id'];

// Cek apakah aksi unduh template diminta
if (isset($_GET['action']) && $_GET['action'] === 'template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=template_kaskita.csv');
    $output = fopen('php://output', 'w');
    // Tulis UTF-8 BOM agar Excel membaca encoding dengan benar
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['tanggal', 'jenis', 'kategori', 'no_bukti', 'nominal', 'keterangan']);
    fputcsv($output, ['2026-10-26', 'masuk', 'Penjualan', 'KM-20261026-0001', '1500000', 'Penerimaan hasil penjualan produk']);
    fputcsv($output, ['2026-10-27', 'keluar', 'ATK', 'KK-20261027-0001', '120000', 'Pembelian kertas printer A4']);
    fclose($output);
    exit;
}

// Cek apakah permintaan ekspor diajukan (format=excel atau format=csv)
$format = $_GET['format'] ?? '';

if (!empty($format)) {
    $search    = trim($_GET['search'] ?? '');
    $jenis     = trim($_GET['jenis'] ?? '');
    $startDate = trim($_GET['start_date'] ?? '');
    $endDate   = trim($_GET['end_date'] ?? '');

    // Susun Query Filter khusus user login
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

    try {
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE " . $whereSql . " ORDER BY tanggal ASC, id ASC");
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();
    } catch (PDOException $e) {
        die("Gagal mengambil data ekspor: " . $e->getMessage());
    }

    $filenameBase = 'Laporan_KasKita_' . date('Ymd_His');

    // ----------------------------------------------------
    // 1. EKSPOR FORMAT XLSX MENGGUNAKAN PHPSPREADSHEET
    // ----------------------------------------------------
    if ($format === 'excel' && class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Transaksi Kas');

        // Judul Laporan
        $sheet->setCellValue('A1', 'KASKITA — LAPORAN PENERIMAAN & PENGELUARAN KAS KECIL');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Informasi Periode & Pembuat
        $periodeText = 'Periode: ' . (!empty($startDate) ? $startDate : 'Awal') . ' s/d ' . (!empty($endDate) ? $endDate : 'Sekarang');
        $sheet->setCellValue('A2', $periodeText . ' | Dibuat oleh: ' . $user['nama_lengkap'] . ' (' . date('d/m/Y H:i') . ')');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Header Kolom Tabel
        $headers = ['No', 'Tanggal', 'No. Bukti', 'Jenis', 'Kategori', 'Keterangan', 'Penerimaan (Rp)', 'Pengeluaran (Rp)'];
        $colLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($headers as $idx => $hText) {
            $sheet->setCellValue($colLetters[$idx] . '4', $hText);
        }

        // Style Header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E40AF']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ]
        ];
        $sheet->getStyle('A4:H4')->applyFromArray($headerStyle);

        // Isi Data
        $rowIdx = 5;
        $no = 1;
        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($transactions as $tx) {
            $sheet->setCellValue('A' . $rowIdx, $no++);
            $sheet->setCellValue('B' . $rowIdx, $tx['tanggal']);
            $sheet->setCellValue('C' . $rowIdx, $tx['no_bukti']);
            $sheet->setCellValue('D' . $rowIdx, ucfirst($tx['jenis']));
            $sheet->setCellValue('E' . $rowIdx, $tx['kategori']);
            $sheet->setCellValue('F' . $rowIdx, $tx['keterangan']);

            $nomInt = (int)$tx['nominal'];
            if ($tx['jenis'] === 'masuk') {
                $sheet->setCellValue('G' . $rowIdx, $nomInt);
                $sheet->setCellValue('H' . $rowIdx, 0);
                $totalMasuk += $nomInt;
            } else {
                $sheet->setCellValue('G' . $rowIdx, 0);
                $sheet->setCellValue('H' . $rowIdx, $nomInt);
                $totalKeluar += $nomInt;
            }

            // Format Angka Nominal
            $sheet->getStyle('G' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('H' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $rowIdx++;
        }

        // Baris Total
        $sheet->setCellValue('A' . $rowIdx, 'TOTAL KESELURUHAN');
        $sheet->mergeCells("A{$rowIdx}:F{$rowIdx}");
        $sheet->setCellValue('G' . $rowIdx, $totalMasuk);
        $sheet->setCellValue('H' . $rowIdx, $totalKeluar);
        $sheet->getStyle("A{$rowIdx}:H{$rowIdx}")->getFont()->setBold(true);
        $sheet->getStyle('G' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('H' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');

        // Baris Saldo Bersih
        $rowIdx++;
        $sheet->setCellValue('A' . $rowIdx, 'SALDO BERSIH (PENERIMAAN - PENGELUARAN)');
        $sheet->mergeCells("A{$rowIdx}:F{$rowIdx}");
        $sheet->setCellValue('G' . $rowIdx, $totalMasuk - $totalKeluar);
        $sheet->mergeCells("G{$rowIdx}:H{$rowIdx}");
        $sheet->getStyle("A{$rowIdx}:H{$rowIdx}")->getFont()->setBold(true);
        $sheet->getStyle('G' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');

        // Auto-width Kolom
        foreach ($colLetters as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Border Tabel
        $styleBorder = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB']
                ]
            ]
        ];
        $sheet->getStyle("A4:H{$rowIdx}")->applyFromArray($styleBorder);

        // Header download berkas
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filenameBase . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // ----------------------------------------------------
    // 2. EKSPOR FORMAT CSV (100% NATIVE, SELALU TERSEDIA)
    // Dibuka langsung rapi di Microsoft Excel & LibreOffice
    // ----------------------------------------------------
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '.csv"');
    header('Cache-Control: max-age=0');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Judul & Periode
    fputcsv($output, ['LAPORAN MUTASI KAS & KAS KECIL — KASKITA']);
    fputcsv($output, ['Pengguna', $user['nama_lengkap'] . ' (@' . $user['username'] . ')']);
    fputcsv($output, ['Waktu Cetak', date('d/m/Y H:i:s')]);
    fputcsv($output, ['Periode Filter', (!empty($startDate) ? $startDate : 'Semua') . ' s/d ' . (!empty($endDate) ? $endDate : 'Semua')]);
    fputcsv($output, []); // Baris kosong pemisah

    // Header Kolom
    fputcsv($output, ['No', 'Tanggal', 'No. Bukti', 'Jenis Transaksi', 'Kategori', 'Keterangan', 'Penerimaan (Rp)', 'Pengeluaran (Rp)']);

    $no = 1;
    $totalMasuk = 0;
    $totalKeluar = 0;

    foreach ($transactions as $tx) {
        $nomInt = (int)$tx['nominal'];
        $masukVal = ($tx['jenis'] === 'masuk') ? $nomInt : 0;
        $keluarVal = ($tx['jenis'] === 'keluar') ? $nomInt : 0;
        $totalMasuk += $masukVal;
        $totalKeluar += $keluarVal;

        fputcsv($output, [
            $no++,
            $tx['tanggal'],
            $tx['no_bukti'],
            strtoupper($tx['jenis']),
            $tx['kategori'],
            $tx['keterangan'],
            $masukVal,
            $keluarVal
        ]);
    }

    fputcsv($output, []);
    fputcsv($output, ['', '', '', '', '', 'TOTAL PENERIMAAN', $totalMasuk, '']);
    fputcsv($output, ['', '', '', '', '', 'TOTAL PENGELUARAN', '', $totalKeluar]);
    fputcsv($output, ['', '', '', '', '', 'SALDO BERSIH', $totalMasuk - $totalKeluar, '']);

    fclose($output);
    exit;
}

// ----------------------------------------------------
// TAMPILAN HALAMAN PUSAT EKSPOR (JIKA DIAKSES BIASA)
// ----------------------------------------------------
$pageTitle = 'Ekspor Data Transaksi';
$pageSubtitle = 'Unduh Laporan Mutasi Kas dalam Format Excel (.xlsx), CSV, atau PDF';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 2rem;">
        <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.25rem;">
            Pusat Ekspor & Laporan KasKita
        </h3>
        <p style="font-size: 0.85rem; color: var(--text-muted);">
            Pilih parameter rentang tanggal dan format file yang diinginkan untuk mengunduh laporan keuangan.
        </p>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title-group">
                <h3>Pengaturan Parameter Ekspor</h3>
                <p>Sesuaikan data yang ingin disertakan dalam berkas laporan</p>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="export.php" target="_blank">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Awal Transaksi</label>
                        <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-01') ?>">
                        <small style="color: var(--text-muted); font-size: 0.75rem;">Default: Awal bulan ini</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Akhir Transaksi</label>
                        <input type="date" name="end_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        <small style="color: var(--text-muted); font-size: 0.75rem;">Default: Hari ini</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jenis Mutasi Kas</label>
                        <select name="jenis" class="form-control">
                            <option value="">Semua (Penerimaan & Pengeluaran)</option>
                            <option value="masuk">Hanya Kas Masuk (Penerimaan)</option>
                            <option value="keluar">Hanya Kas Keluar (Kas Kecil)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pencarian Kata Kunci (Opsional)</label>
                        <input type="text" name="search" class="form-control" placeholder="Contoh: ATK, Penjualan, KM-...">
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="form-label">Pilih Format Berkas:</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 0.5rem;">
                        <button type="submit" name="format" value="excel" class="btn btn-success" style="padding: 1rem; flex-direction: column; gap: 0.4rem;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="8" y1="13" x2="16" y2="13"></line>
                                <line x1="8" y1="17" x2="16" y2="17"></line>
                            </svg>
                            <strong>Unduh File Excel (.xlsx)</strong>
                            <span style="font-size: 0.72rem; opacity: 0.85;">Format spreadsheet resmi dengan gaya tabel</span>
                        </button>

                        <button type="submit" name="format" value="csv" class="btn btn-secondary" style="padding: 1rem; flex-direction: column; gap: 0.4rem;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            <strong>Unduh File CSV (.csv)</strong>
                            <span style="font-size: 0.72rem; opacity: 0.85;">Kompatibel penuh di semua versi Excel & OS</span>
                        </button>

                        <button type="submit" formaction="export_pdf.php" class="btn btn-primary" style="padding: 1rem; flex-direction: column; gap: 0.4rem;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                <rect x="6" y="14" width="12" height="8"></rect>
                            </svg>
                            <strong>Cetak / Ekspor Dokumen PDF</strong>
                            <span style="font-size: 0.72rem; opacity: 0.85;">Format dokumen resmi siap cetak / simpan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

