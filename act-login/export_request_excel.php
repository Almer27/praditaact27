<?php
require "auth.php";
require_role("admin");
require "config.php";

// Matikan semua output sebelum header excel
if (ob_get_length()) ob_end_clean();
header_remove("Location");

// Import composer autoload
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Header Kolom
$sheet->fromArray([
    ['ID', 'Title', 'Type', 'Organization', 'Venue', 'Requester', 'Date Start', 'Date End', 'Status', 'Created At']
], NULL, 'A1');

// Ambil data dari database
$stmt = $pdo->prepare("
    SELECT pr.id, pr.title, pr.type, pr.description AS organization,
           pr.description AS venue, u.fullname AS requester,
           pr.date_start, pr.date_end, pr.status, pr.created_at
    FROM permission_requests pr
    LEFT JOIN users u ON pr.user_id = u.id
    ORDER BY pr.id DESC
");
$stmt->execute();

// Isi data mulai row ke-2
$rowNumber = 2;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $sheet->fromArray(array_values($row), NULL, "A{$rowNumber}");
    $rowNumber++;
}

// Nama file excel
$filename = "ACT_Request_Report_" . date("Y-m-d") . ".xlsx";

// Header untuk download file
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

// Generate file Excel
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
