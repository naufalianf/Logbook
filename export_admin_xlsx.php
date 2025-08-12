<?php
// Prevent any output before headers
// ob_start(); // REMOVED - This was causing Excel corruption

require 'vendor/autoload.php';
require_once 'config.php';
require_once 'db.php';

// Set timezone to WIB (Jakarta, Indonesia)
date_default_timezone_set('Asia/Jakarta');

// Start session for user authentication
try {
    session_start();
} catch (Exception $e) {
    error_log('Session start error: ' . $e->getMessage());
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

// Get filter parameters
$filterUser = isset($_GET['filter_user']) ? $_GET['filter_user'] : '';
$filterMonth = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';

// Get all activities with user information and apply filters
$activities = getKegiatan($filterMonth, null, true); // Admin can see all activities

// Apply user filter if specified
if (!empty($filterUser)) {
    $activities = array_filter($activities, function($activity) use ($filterUser) {
        return $activity['username'] === $filterUser;
    });
}

// Validasi data
if (!is_array($activities)) {
    $activities = [];
}

// Sanitasi data untuk Excel
$sanitizedData = [];
foreach ($activities as $row) {
    $sanitizedData[] = [
        'tanggal' => htmlspecialchars($row['tanggal'] ?? ''),
        'lokasi' => htmlspecialchars($row['lokasi'] ?? ''),
        'kegiatan' => htmlspecialchars($row['kegiatan'] ?? ''),
        'username' => htmlspecialchars($row['username'] ?? '')
    ];
}
$data = $sanitizedData;

try {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
} catch (Exception $e) {
    error_log('Spreadsheet creation error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    exit;
}

// Identitas sesuai format dokumen
$nama = 'Naufal Ian Fadillah';
$jabatan = 'Staf Tenaga Pendukung Pengelola Teknologi Informasi';
$unit = 'Pusat Data dan Sistem Informasi';

// Get month name in Indonesian
$bulanArray = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$bulanTahun = '';
if ($filterMonth) {
    $tahun = substr($filterMonth, 0, 4);
    $bulanAngka = substr($filterMonth, 5, 2);
    $bulanTahun = $bulanArray[$bulanAngka] . ' ' . $tahun;
} else {
    $bulanTahun = date('F Y');
}

// Set document properties
$spreadsheet->getProperties()
    ->setCreator('Pusat Data dan Sistem Informasi BGN')
    ->setLastModifiedBy('Admin Panel')
    ->setTitle('Laporan Kegiatan Harian - Admin')
    ->setSubject('Laporan Kegiatan Harian')
    ->setDescription('Laporan kegiatan harian untuk admin');

// Set default font
$spreadsheet->getDefaultStyle()->getFont()->setName('Arial');
$spreadsheet->getDefaultStyle()->getFont()->setSize(11);

// Header styling
$headerStyle = [
    'font' => [
        'bold' => true,
        'size' => 12,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '1E40AF']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];

// Content styling
$contentStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_TOP,
        'wrapText' => true
    ]
];

// Title styling
$titleStyle = [
    'font' => [
        'bold' => true,
        'size' => 14
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
];

// Subtitle styling
$subtitleStyle = [
    'font' => [
        'bold' => true,
        'size' => 12
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
];

// Set column widths
$sheet->getColumnDimension('A')->setWidth(5);
$sheet->getColumnDimension('B')->setWidth(15);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(50);

// Header content
$sheet->setCellValue('A1', 'PUSAT DATA DAN SISTEM INFORMASI BGN');
$sheet->mergeCells('A1:D1');
$sheet->getStyle('A1')->applyFromArray($titleStyle);

$sheet->setCellValue('A2', 'BADAN GIZI NASIONAL');
$sheet->mergeCells('A2:D2');
$sheet->getStyle('A2')->applyFromArray($subtitleStyle);

$sheet->setCellValue('A4', 'LAPORAN KEGIATAN HARIAN');
$sheet->mergeCells('A4:D4');
$sheet->getStyle('A4')->applyFromArray($titleStyle);

$sheet->setCellValue('A6', 'Nama:');
$sheet->setCellValue('B6', $nama);
$sheet->getStyle('A6')->getFont()->setBold(true);

$sheet->setCellValue('A7', 'Jabatan:');
$sheet->setCellValue('B7', $jabatan);
$sheet->getStyle('A7')->getFont()->setBold(true);

$sheet->setCellValue('A8', 'Unit:');
$sheet->setCellValue('B8', $unit);
$sheet->getStyle('A8')->getFont()->setBold(true);

$sheet->setCellValue('A9', 'Periode:');
$sheet->setCellValue('B9', $bulanTahun);
$sheet->getStyle('A9')->getFont()->setBold(true);

// Filter info if any
$filterInfo = '';
if (!empty($filterUser)) {
    $filterInfo .= 'User: ' . $filterUser . ' ';
}
if (!empty($filterMonth)) {
    $filterInfo .= 'Bulan: ' . $filterMonth;
}
if (!empty($filterInfo)) {
    $sheet->setCellValue('A10', 'Filter:');
    $sheet->setCellValue('B10', $filterInfo);
    $sheet->getStyle('A10')->getFont()->setBold(true);
}

// Header tabel
$sheet->setCellValue('A12', 'No');
$sheet->setCellValue('B12', 'Tanggal');
$sheet->setCellValue('C12', 'Lokasi');
$sheet->setCellValue('D12', 'Kegiatan');

// Apply header styling
$sheet->getStyle('A12:D12')->applyFromArray($headerStyle);

// Populate data
$row = 13;
$no = 1;
foreach ($data as $item) {
    $sheet->setCellValue('A' . $row, $no++);
    
    // Format tanggal dari YYYY-MM-DD menjadi DD/MM/YYYY
    $tanggal = $item['tanggal'];
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $matches)) {
        $formattedTanggal = $matches[3] . '/' . $matches[2] . '/' . $matches[1];
    } else {
        $formattedTanggal = $tanggal;
    }
    $sheet->setCellValue('B' . $row, $formattedTanggal);
    
    $sheet->setCellValue('C' . $row, $item['lokasi']);
    $sheet->setCellValue('D' . $row, $item['kegiatan']);
    
    // Apply content styling
    $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray($contentStyle);
    
    $row++;
}

// If no data, add a message
if (empty($data)) {
    $sheet->setCellValue('A13', 'Tidak ada data untuk periode ini.');
    $sheet->mergeCells('A13:D13');
    $sheet->getStyle('A13')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// Set row heights
$sheet->getRowDimension(1)->setRowHeight(25);
$sheet->getRowDimension(2)->setRowHeight(20);
$sheet->getRowDimension(4)->setRowHeight(25);
$sheet->getRowDimension(12)->setRowHeight(20);

// Generate filename
$filename = 'Laporan_Kegiatan_Admin_' . date('Y-m-d_H-i-s');
if (!empty($filterUser)) {
    $filename .= '_' . $filterUser;
}
if (!empty($filterMonth)) {
    $filename .= '_' . $filterMonth;
}
$filename .= '.xlsx';

// Clear any output buffers
if (ob_get_level()) {
    ob_end_clean();
}

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

// Create Excel file
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

// Clean up
$spreadsheet->disconnectWorksheets();
unset($spreadsheet);
exit;
?> 