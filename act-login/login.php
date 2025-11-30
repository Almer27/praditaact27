<?php
// --- SESSION HARUS PALING ATAS, TANPA SPASI ---
session_start();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login | Pradita ACT</title>

    <!-- CSS -->
    <link rel="stylesheet" href="/assets/css/theme-pradita-dark.css">
    <link rel="stylesheet" href="/assets/css/login_new.css">

    <!-- Fix caching -->
    <meta http-equiv="Cache-Control" content="no-store" />
</head>

<body>

    <!-- BACKGROUND -->
    <div class="background"></div>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="nav-left">Pradita <span>ACT</span></div>
        <div class="nav-right">
            <a href="/index.php">Home</a>
            <a href="/about.php">About</a>
            <a href="/register.php" class="signup-btn">Sign Up</a>
        </div>
    </nav>

    <!-- LOGIN CONTAINER -->
    <div class="login-wrapper">
        <div class="login-card">

            <h2 class="title">Welcome Back</h2>
            <p class="subtitle">Masuk untuk melanjutkan</p>

            <!-- FORM -->
            <form action="/login-process.php" method="POST" class="form" autocomplete="off">

                <div class="input-group">
                    <label>Email / Username</label>
                    <input type="text" name="username" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>

                <button type="submit" class="btn-login">Sign In</button>

            </form>

            <p class="bottom-text">
                Belum punya akun? <a href="/register.php">Daftar</a>
            </p>

        </div>
    </div>

</body>
</html>
