<?php
require 'auth.php';
require_role('admin');
require 'config.php';

if (!isset($_GET['id'])) {
    die("Invalid request ID");
}

$id = (int) $_GET['id'];

$stmt = $pdo->prepare("UPDATE permission_requests SET status = 'rejected' WHERE id = :id");
$stmt->execute(['id' => $id]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['flash'][] = "Request #$id has been rejected.";

header("Location: admin_dashboard.php");
exit;
