<?php
// Prevent any output before headers
// ob_start(); // REMOVED - This was causing Excel corruption

require 'vendor/autoload.php';
require_once 'config.php';
require_once 'db.php';

// Set timezone to WIB (Jakarta, Indonesia)
date_default_timezone_set('Asia/Jakarta');

// Start session for user authentication
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;



// Identitas sesuai format dokumen
$nama = 'Naufal Ian Fadillah';
$jabatan = 'Staf Tenaga Pendukung Pengelola Teknologi Informasi';
$unit = 'Pusat Data dan Sistem Informasi';

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$harian = isset($_GET['harian']) ? $_GET['harian'] : '';

// Get month name in Indonesian
$bulanArray = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$bulanTahun = '';
if ($bulan) {
    $tahun = substr($bulan, 0, 4);
    $bulanAngka = substr($bulan, 5, 2);
    $bulanTahun = $bulanArray[$bulanAngka] . ' ' . $tahun;
}

// User biasa hanya dapat export kegiatan sendiri
if ($harian) {
    $data = array_filter(getKegiatan($bulan, $_SESSION['user_id'], false), function($row) use ($harian) {
        return $row['tanggal'] === $harian;
    });
} else {
    $data = getKegiatan($bulan, $_SESSION['user_id'], false);
}

// Validasi data
if (!is_array($data)) {
    $data = [];
}

// Sanitasi data untuk Excel
$sanitizedData = [];
foreach ($data as $row) {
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
    echo 'Error creating spreadsheet: ' . $e->getMessage();
    exit;
}

// Header judul sesuai format dokumen
$sheet->setCellValue('A1', 'LAPORAN PERIODIK');
$sheet->mergeCells('A1:D1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', 'Termin II Tahun Anggaran 2025');
$sheet->mergeCells('A2:D2');
$sheet->getStyle('A2')->getFont()->setSize(12);
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Periode laporan
$sheet->setCellValue('A3', 'Periode: ' . $bulanTahun);
$sheet->mergeCells('A3:D3');
$sheet->getStyle('A3')->getFont()->setSize(11);
$sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Identitas
$sheet->setCellValue('A5', 'Nama');
$sheet->setCellValue('B5', ": $nama");
$sheet->setCellValue('A6', 'Jabatan');
$sheet->setCellValue('B6', ": $jabatan");
$sheet->setCellValue('A7', 'Unit Organisasi');
$sheet->setCellValue('B7', ": $unit");

// Style identitas
$sheet->getStyle('A5:A7')->getFont()->setBold(true);
$sheet->getStyle('B5:B7')->getFont()->setSize(11);

// Header tabel untuk user biasa
$sheet->setCellValue('A9', 'No');
$sheet->setCellValue('B9', 'Tanggal');
$sheet->setCellValue('C9', 'Lokasi');
$sheet->setCellValue('D9', 'Kegiatan');

// Style header tabel
$sheet->getStyle('A9:D9')->getFont()->setBold(true)->setSize(11);
$sheet->getStyle('A9:D9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A9:D9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E3EAFD');

// Data untuk user biasa
$rowNum = 10;
$no = 1;
try {
    foreach ($data as $row) {
        $sheet->setCellValue('A'.$rowNum, $no++);
        
        // Format tanggal dari YYYY-MM-DD menjadi DD/MM/YYYY
        $tanggal = $row['tanggal'];
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $matches)) {
            $formattedTanggal = $matches[3] . '/' . $matches[2] . '/' . $matches[1];
        } else {
            $formattedTanggal = $tanggal; // Fallback jika format tidak sesuai
        }
        
        $sheet->setCellValue('B'.$rowNum, $formattedTanggal);
        $sheet->setCellValue('C'.$rowNum, $row['lokasi']);
        $sheet->setCellValue('D'.$rowNum, $row['kegiatan']);
        $rowNum++;
    }
} catch (Exception $e) {
    error_log('Data processing error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Error processing data: ' . $e->getMessage();
    exit;
}

// Style border dan alignment untuk user biasa
$lastRow = $rowNum - 1;
try {
    $sheet->getStyle("A9:D$lastRow")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getStyle("A9:D$lastRow")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("A10:C$lastRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("D10:D$lastRow")->getAlignment()->setWrapText(true);
    $sheet->getStyle("D10:D$lastRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
} catch (Exception $e) {
    error_log('Styling error: ' . $e->getMessage());
    // Continue without styling if there's an error
}

// Lebar kolom sesuai format dokumen untuk user biasa
$sheet->getColumnDimension('A')->setWidth(6);
$sheet->getColumnDimension('B')->setWidth(15);
$sheet->getColumnDimension('C')->setWidth(25);
$sheet->getColumnDimension('D')->setWidth(50);

// Output dengan nama file sesuai format dokumen
$username = $_SESSION['username'];
$filename = $username . "_Lap_Periodik_" . str_replace('-', '_', $bulan) . "_Isian.xlsx";

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Set headers untuk download Excel
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

try {
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
} catch (Exception $e) {
    // Log error jika terjadi masalah
    error_log('Excel export error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Error generating Excel file: ' . $e->getMessage();
}
exit; 