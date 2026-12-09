<?php
/**
 * KasKita - Ekspor Laporan PDF Transaksi Kas
 * File: export_pdf.php
 */
require_once __DIR__ . '/config.php';
requireLogin();

$user = currentUser();
$userId = $user['id'];

$search    = trim($_GET['search'] ?? '');
$jenis     = trim($_GET['jenis'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate   = trim($_GET['end_date'] ?? '');

// Filter data khusus pengguna yang login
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

    // Hitung Akumulasi
    $totalMasuk = 0;
    $totalKeluar = 0;
    foreach ($transactions as $tx) {
        $nomInt = (int)$tx['nominal'];
        if ($tx['jenis'] === 'masuk') {
            $totalMasuk += $nomInt;
        } else {
            $totalKeluar += $nomInt;
        }
    }
    $saldoBersih = $totalMasuk - $totalKeluar;
} catch (PDOException $e) {
    die("Gagal mengambil data laporan: " . $e->getMessage());
}

$periodeJudul = (!empty($startDate) ? formatTanggalIndo($startDate) : 'Awal Pembukuan') . ' s/d ' . (!empty($endDate) ? formatTanggalIndo($endDate) : formatTanggalIndo(date('Y-m-d')));
$tanggalCetak = formatTanggalIndo(date('Y-m-d'), true);

// Bangun HTML Dokumen Laporan Resmi
ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi KasKita</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.5cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1f2937;
            font-size: 11pt;
            line-height: 1.4;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .header-kop {
            text-align: center;
            border-bottom: 3px double #1e3a8a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header-kop h1 {
            font-size: 16pt;
            font-weight: bold;
            color: #1e40af;
            margin: 0 0 4px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-kop h2 {
            font-size: 12pt;
            font-weight: normal;
            color: #4b5563;
            margin: 0 0 4px 0;
        }
        .header-kop .periode {
            font-size: 10pt;
            font-weight: 600;
            color: #2563eb;
            margin-top: 6px;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 15px;
            font-size: 9.5pt;
        }
        .meta-table td {
            padding: 2px 0;
        }
        .summary-box {
            display: table;
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .summary-cell {
            display: table-cell;
            width: 33.33%;
            padding: 10px;
            text-align: center;
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
        }
        .summary-cell .label {
            font-size: 8.5pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #6b7280;
            margin-bottom: 4px;
        }
        .summary-cell .val {
            font-size: 12pt;
            font-weight: bold;
        }
        .val-masuk { color: #059669; }
        .val-keluar { color: #dc2626; }
        .val-saldo { color: #2563eb; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-bottom: 25px;
        }
        .data-table th {
            background-color: #1e40af;
            color: #ffffff;
            font-weight: bold;
            padding: 8px 6px;
            text-align: left;
            border: 1px solid #1e3a8a;
            font-size: 9pt;
        }
        .data-table td {
            padding: 7px 6px;
            border: 1px solid #e5e7eb;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f9fafb;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .total-row td {
            background-color: #e5e7eb !important;
            font-weight: bold;
            border-top: 2px solid #9ca3af;
        }
        .badge-masuk {
            color: #059669;
            font-weight: bold;
        }
        .badge-keluar {
            color: #dc2626;
            font-weight: bold;
        }
        .ttd-container {
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .ttd-box {
            float: right;
            width: 240px;
            text-align: center;
            font-size: 9.5pt;
        }
        .ttd-space {
            height: 60px;
        }
        .print-toolbar {
            background: #1e293b;
            color: #fff;
            padding: 12px 20px;
            text-align: center;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .btn-print {
            background: #2563eb;
            color: #fff;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-print:hover { background: #1d4ed8; }
        @media print {
            .print-toolbar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button onclick="window.print()" class="btn-print">
            &#128424; Cetak Dokumen / Simpan Sebagai PDF
        </button>
        <span style="margin-left: 15px; font-size: 13px; opacity: 0.9;">
            Gunakan pilihan <strong>"Save as PDF"</strong> di dialog print browser untuk menyimpan file PDF.
        </span>
    </div>

    <div class="header-kop">
        <h1>KASKITA — SISTEM KAS & KAS KECIL</h1>
        <h2>Laporan Penerimaan Kas dan Pengeluaran Kas Kecil</h2>
        <div class="periode">Periode: <?= $periodeJudul ?></div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Dibuat Oleh:</strong></td>
            <td style="width: 45%;"><?= e($user['nama_lengkap']) ?> (@<?= e($user['username']) ?>)</td>
            <td style="width: 18%;"><strong>Tanggal Cetak:</strong></td>
            <td style="width: 22%;"><?= $tanggalCetak ?></td>
        </tr>
        <tr>
            <td><strong>Filter Jenis:</strong></td>
            <td><?= !empty($jenis) ? ucfirst($jenis) : 'Semua Transaksi' ?></td>
            <td><strong>Jumlah Data:</strong></td>
            <td><?= count($transactions) ?> Transaksi</td>
        </tr>
    </table>

    <div class="summary-box">
        <div class="summary-cell">
            <div class="label">Total Penerimaan Kas</div>
            <div class="val val-masuk"><?= formatRupiah($totalMasuk) ?></div>
        </div>
        <div class="summary-cell">
            <div class="label">Total Pengeluaran Kas Kecil</div>
            <div class="val val-keluar"><?= formatRupiah($totalKeluar) ?></div>
        </div>
        <div class="summary-cell">
            <div class="label">Saldo Bersih Kas</div>
            <div class="val val-saldo"><?= formatRupiah($saldoBersih) ?></div>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th style="width: 75px;" class="text-center">Tanggal</th>
                <th style="width: 100px;">No. Bukti</th>
                <th style="width: 60px;" class="text-center">Jenis</th>
                <th style="width: 100px;">Kategori</th>
                <th>Keterangan Transaksi</th>
                <th style="width: 95px;" class="text-right">Penerimaan</th>
                <th style="width: 95px;" class="text-right">Pengeluaran</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">
                        Tidak ada transaksi pada periode yang dipilih.
                    </td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($transactions as $tx): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($tx['tanggal'])) ?></td>
                        <td><?= e($tx['no_bukti']) ?></td>
                        <td class="text-center">
                            <span class="<?= $tx['jenis'] === 'masuk' ? 'badge-masuk' : 'badge-keluar' ?>">
                                <?= strtoupper($tx['jenis']) ?>
                            </span>
                        </td>
                        <td><?= e($tx['kategori']) ?></td>
                        <td><?= e($tx['keterangan']) ?></td>
                        <td class="text-right">
                            <?= $tx['jenis'] === 'masuk' ? formatNominalAngka($tx['nominal']) : '-' ?>
                        </td>
                        <td class="text-right">
                            <?= $tx['jenis'] === 'keluar' ? formatNominalAngka($tx['nominal']) : '-' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="6" class="text-right">TOTAL (Rp)</td>
                    <td class="text-right"><?= formatNominalAngka($totalMasuk) ?></td>
                    <td class="text-right"><?= formatNominalAngka($totalKeluar) ?></td>
                </tr>
                <tr class="total-row">
                    <td colspan="6" class="text-right">SALDO BERSIH (PENERIMAAN - PENGELUARAN)</td>
                    <td colspan="2" class="text-right" style="color: #1e40af; font-size: 10pt;">
                        <?= formatRupiah($saldoBersih) ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-box">
            <div>Kota Pengguna, <?= formatTanggalIndo(date('Y-m-d')) ?></div>
            <div style="font-weight: bold; margin-top: 4px;">Dibuat Oleh,</div>
            <div class="ttd-space"></div>
            <div style="font-weight: bold; text-decoration: underline;"><?= e($user['nama_lengkap']) ?></div>
            <div style="font-size: 8.5pt; color: #4b5563; text-transform: uppercase;">
                <?= $user['role'] === 'admin' ? 'Administrator' : 'Staff / Bendahara Kas' ?> (@<?= e($user['username']) ?>)
            </div>
        </div>
        <div style="clear: both;"></div>
    </div>
</body>
</html>
<?php
$htmlContent = ob_get_clean();

// Jika Dompdf terpasang via Composer, kita dapat mengekspor langsung PDF murni
if (class_exists('\Dompdf\Dompdf')) {
    try {
        $dompdf = new \Dompdf\Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => true
        ]);
        $dompdf->loadHtml($htmlContent);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream('Laporan_KasKita_' . date('Ymd_His') . '.pdf', [
            'Attachment' => false // Buka di tab browser atau unduh
        ]);
        exit;
    } catch (Exception $e) {
        // Fallback jika dompdf menghasilkan error
    }
}

// Tampilkan dokumen HTML cetak yang elegan dan langsung siap di-print/disimpan sebagai PDF
echo $htmlContent;

