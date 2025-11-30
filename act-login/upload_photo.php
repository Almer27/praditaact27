<?php
require "auth.php";
require "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Kalau bukan POST, lempar balik
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: profile.php");
    exit;
}

/* ===========================
   HANDLE REMOVE PHOTO
   =========================== */
if (isset($_POST['remove'])) {
    // Ambil foto lama
    $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && !empty($row['profile_photo'])) {
        $oldPath = __DIR__ . '/' . $row['profile_photo'];
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    // Set kolom ke NULL
    $pdo->prepare("UPDATE users SET profile_photo = NULL WHERE id = :id")
        ->execute(['id' => $user_id]);

    header("Location: profile.php");
    exit;
}

/* ===========================
   HANDLE UPLOAD PHOTO
   =========================== */
if (!isset($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
    header("Location: profile.php");
    exit;
}

$file = $_FILES['photo'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    header("Location: profile.php");
    exit;
}

// Validasi size (max ±2MB)
$maxSize = 2 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    header("Location: profile.php");
    exit;
}

// Validasi ekstensi
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed, true)) {
    header("Location: profile.php");
    exit;
}

// Pastikan folder uploads ada
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Nama file unik
$filename = 'user_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$targetPath = $uploadDir . '/' . $filename;
$webPath    = 'uploads/' . $filename; // disimpan di DB

// Hapus foto lama kalau ada
$stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $user_id]);
$old = $stmt->fetch(PDO::FETCH_ASSOC);

if ($old && !empty($old['profile_photo'])) {
    $oldFile = __DIR__ . '/' . $old['profile_photo'];
    if (is_file($oldFile)) {
        @unlink($oldFile);
    }
}

// Pindahkan file
if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    header("Location: profile.php");
    exit;
}

// Update DB
$update = $pdo->prepare("UPDATE users SET profile_photo = :p WHERE id = :id");
$update->execute([
    'p'  => $webPath,
    'id' => $user_id
]);

header("Location: profile.php");
exit;
