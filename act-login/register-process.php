<?php
session_start();
require_once 'config.php'; // pastikan koneksi PDO ada di sini ($pdo)

// Pastikan request POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Ambil data dari form
    $fullname = trim($_POST["fullname"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validasi sederhana
    if (empty($fullname) || empty($email) || empty($username) || empty($password)) {
        $_SESSION['error'] = "Semua field wajib diisi!";
        header("Location: register.php");
        exit();
    }

    try {
        // Cek apakah username sudah ada
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);

        if ($stmt->fetch()) {
            $_SESSION['error'] = "Username sudah digunakan!";
            header("Location: register.php");
            exit();
        }

        // Cek apakah email sudah ada
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email sudah digunakan!";
            header("Location: register.php");
            exit();
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert pengguna baru
        $stmt = $pdo->prepare("
            INSERT INTO users (fullname, email, username, password, role)
            VALUES (:fullname, :email, :username, :password, 'client')
        ");

        $stmt->execute([
            'fullname' => $fullname,
            'email' => $email,
            'username' => $username,
            'password' => $hashedPassword
        ]);

        $_SESSION['success'] = "Registrasi berhasil, silakan login!";
        header("Location: login.php");
        exit();

    } catch (PDOException $e) {
        $_SESSION['error'] = "Database Error: " . $e->getMessage();
        header("Location: register.php");
        exit();
    }
}
?>
