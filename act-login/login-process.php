<?php
session_start();
require 'config.php';

// Ambil input dari form login.php
$identity = trim($_POST['username'] ?? ''); // FIX: name harus 'username'
$password = $_POST['password'] ?? '';

if ($identity === '' || $password === '') {
    header("Location: login.php?error=" . urlencode("Please fill all fields."));
    exit;
}

try {
    // Bisa login pakai email ATAU username
    $stmt = $pdo->prepare("
        SELECT * FROM users 
        WHERE email = :ident OR username = :ident 
        LIMIT 1
    ");
    $stmt->execute(['ident' => $identity]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika user tidak ditemukan
    if (!$user) {
        header("Location: login.php?error=" . urlencode("Invalid credentials."));
        exit;
    }

    // Verifikasi password hash
    if (!password_verify($password, $user['password'])) {
        header("Location: login.php?error=" . urlencode("Invalid credentials."));
        exit;
    }

    // Login success
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['role'] = $user['role'];

    // Redirect sesuai role (ABSOLUTE path → FIX LOOP)
    if ($user['role'] === 'admin') {
        header("Location: /admin_dashboard.php");
    } else {
        header("Location: /client_dashboard.php");
    }
    exit;

} catch (PDOException $e) {
    header("Location: login.php?error=" . urlencode("Server error: " . $e->getMessage()));
    exit;
}
