<?php
require "auth.php";
require "config.php";

// ===============================
// VALIDASI SESSION
// ===============================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ===============================
// AMBIL DATA USER
// ===============================
$stmt = $pdo->prepare("
    SELECT id, fullname, email, username, role, whatsapp, profile_photo, password
    FROM users 
    WHERE id = :id LIMIT 1
");
$stmt->execute(["id" => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ===============================
// HANDLE USER NOT FOUND
// ===============================
if (!$user || !is_array($user)) {
    session_destroy();
    die("
        <h2 style='text-align:center; margin-top:40px;'>
            ❌ User tidak ditemukan.<br> Silakan login ulang.
        </h2>
        <div style='text-align:center; margin-top:15px;'>
            <a href='login.php' 
               style='padding:10px 20px; background:#003566; color:white; border-radius:8px; text-decoration:none;'>
               Login Again
            </a>
        </div>
    ");
}

$success = "";
$error = "";

// ===============================
// HANDLE FORM UPDATE
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* -------------------------
       UPDATE PROFILE
    --------------------------*/
    if (isset($_POST['update_profile'])) {

        $fullname = trim($_POST["fullname"]);
        $whatsapp = trim($_POST["whatsapp"]);

        $update = $pdo->prepare("
            UPDATE users 
            SET fullname = :fn, whatsapp = :wa
            WHERE id = :id
        ");
        $update->execute([
            "fn" => $fullname,
            "wa" => $whatsapp,
            "id" => $user_id
        ]);

        $_SESSION['fullname'] = $fullname;
        $success = "Profil berhasil diperbarui!";
    }

    /* -------------------------
       UPDATE PASSWORD
    --------------------------*/
    if (isset($_POST['update_password'])) {

        $old = $_POST["oldpass"];
        $new = $_POST["newpass"];
        $confirm = $_POST["confpass"];

        if (!password_verify($old, $user["password"])) {
            $error = "Password lama salah.";
        } elseif ($new !== $confirm) {
            $error = "Konfirmasi password tidak cocok.";
        } else {
            $hashed = password_hash($new, PASSWORD_BCRYPT);

            $pdo->prepare("UPDATE users SET password = :p WHERE id = :id")
                ->execute(["p" => $hashed, "id" => $user_id]);

            $success = "Password berhasil diubah!";
        }
    }
}

// ===============================
// FOTO PROFIL DEFAULT
// ===============================
$photo = $user['profile_photo']
    ? htmlspecialchars($user['profile_photo'])
    : "assets/img/default-avatar.png";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile • Pradita ACT</title>

    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/profile.css">
    <link rel="stylesheet" href="assets/css/theme-pradita-dark.css">
</head>

<body>

<?php include "components/navbar.php"; ?>

<main class="profile-wrapper">

    <!-- SUCCESS / ERROR ALERT -->
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="profile-card">

        <!-- FOTO PROFIL -->
        <div class="profile-header">
            <img src="<?= $photo ?>" 
                 class="profile-photo"
                 id="profilePreview">

            <form action="upload_photo.php" 
                  method="POST" 
                  enctype="multipart/form-data"
                  class="photo-form">

                <label class="upload-btn">
                    Ganti Foto
                    <input type="file" name="photo" accept="image/*" onchange="previewPhoto(event)">
                </label>

                <?php if ($user['profile_photo']): ?>
                    <button type="submit" name="remove" class="remove-btn">
                        Hapus
                    </button>
                <?php endif; ?>
            </form>
        </div>

        <hr>

        <!-- FORM UPDATE PROFILE -->
        <form method="POST" class="profile-form">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="fullname"
                       value="<?= htmlspecialchars($user['fullname']); ?>" required>
            </div>

            <div class="form-group">
                <label>WhatsApp</label>
                <input type="text" name="whatsapp"
                       value="<?= htmlspecialchars($user['whatsapp']); ?>">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="text"
                       value="<?= htmlspecialchars($user['email']); ?>" disabled>
            </div>

            <div class="form-group">
                <label>Role</label>
                <input type="text" value="<?= htmlspecialchars($user['role']); ?>" disabled>
            </div>

            <button name="update_profile" class="btn-primary">Simpan Perubahan</button>
        </form>

        <hr>

        <!-- CHANGE PASSWORD -->
        <div class="section-title">Keamanan Akun</div>

        <form method="POST" class="profile-form">

            <div class="form-group">
                <label>Password Lama</label>
                <input type="password" name="oldpass" required>
            </div>

            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="newpass" required>
            </div>

            <div class="form-group">
                <label>Konfirmasi Password Baru</label>
                <input type="password" name="confpass" required>
            </div>

            <button name="update_password" class="btn-primary">Ubah Password</button>
        </form>

    </div>

</main>

<script src="assets/js/profile.js"></script>

</body>
</html>
