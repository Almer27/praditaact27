<?php
session_start();
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pradita ACT — Register</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/theme-pradita-dark.css">
</head>

<body class="yellow-bg">

<nav class="navbar">
    <div class="nav-left">Pradita ACT</div>
    <div class="nav-right">
        <a href="index.php">Home</a>
        <a href="login.php" class="btn-small">Login</a>
    </div>
</nav>

<div class="auth-container">

    <div class="auth-card">
        <h2>Create Account</h2>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="register-process.php" method="POST">

            <label>Full Name</label>
            <input type="text" name="fullname" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Username</label>
            <input type="text" name="username" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" class="btn-primary">Create Account</button>

        </form>

        <p class="subtext">
            Sudah punya akun? <a href="login.php">Login</a>
        </p>
    </div>

</div>

</body>
</html>
