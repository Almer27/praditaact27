<?php
// auth.php — proteksi halaman berdasarkan login & role
session_start();

// Jika belum login → tendang ke login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=" . urlencode("Please login first."));
    exit;
}

// Fungsi untuk cek role
function require_role($role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header("Location: no-access.php");
        exit;
    }
}
?>
