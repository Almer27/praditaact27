<?php
require "auth.php";
require_role("admin");
require "config.php";

// ---- CSV Header for Download ----
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=requests_export.csv');

$output = fopen("php://output", "w");

// ---- Header Columns ----
fputcsv($output, [
    'ID',
    'Requester',
    'Type',
    'Title',
    'Date Start',
    'Date End',
    'Status',
    'Created At'
]);

// ---- Pull Data From Database ----
$stmt = $pdo->query("
    SELECT pr.id, u.fullname AS requester,
           pr.type, pr.title,
           pr.date_start, pr.date_end,
           pr.status, pr.created_at
    FROM permission_requests pr
    JOIN users u ON pr.user_id = u.id
    ORDER BY pr.created_at DESC
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['requester'],
        $row['type'],
        $row['title'],
        $row['date_start'],
        $row['date_end'],
        $row['status'],
        $row['created_at']
    ]);
}

fclose($output);
exit;
