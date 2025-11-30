<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config.php";

$isLoggedIn = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? null;

$fullname = $_SESSION['fullname'] ?? "";
$initial = $fullname ? strtoupper($fullname[0]) : "U";
$role = $_SESSION['role'] ?? 'guest';

// Ambil foto profil jika ada
$photo = null;
if ($isLoggedIn && $user_id) {
    $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(["id" => $user_id]);
    $photo = $stmt->fetchColumn();

    if ($photo) {
        $photo = htmlspecialchars($photo);
    }
}
?>
<header class="navbar navbar-heavy-shadow">
    <div class="navbar-inner">

        <!-- Brand -->
        <a href="index.php" class="brand">
            <span class="brand-mark">ACT</span>
            <span class="brand-text">Pradita ACT</span>
        </a>

        <!-- Links -->
      <nav class="nav-links">
    <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">Home</a>
    <a href="about.php" class="<?= basename($_SERVER['PHP_SELF']) === 'about.php' ? 'active' : '' ?>">About</a>

    <?php if ($role === 'client'): ?>
        <a href="create_request.php" class="<?= basename($_SERVER['PHP_SELF']) === 'create_request.php' ? 'active' : '' ?>">New Request</a>
        <a href="client_dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'client_dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
        <a href="admin_dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'admin_dashboard.php' ? 'active' : '' ?>">Admin Panel</a>
    <a href="admin_calendar.php" class="<?= basename($_SERVER['PHP_SELF']) === 'admin_calendar.php' ? 'active' : '' ?>">Calendar</a>
    <a href="admin_analytics.php" class="<?= basename($_SERVER['PHP_SELF']) === 'admin_analytics.php' ? 'active' : '' ?>">Analytics</a>
        <?php endif; ?>
</nav>

        <!-- Profile -->
        <div class="profile-area">
            <?php if ($isLoggedIn): ?>
            <div class="profile-menu">
                <button class="profile-button" type="button">
                    <?php if ($photo): ?>
                        <img src="<?= $photo ?>" class="avatar-img">
                    <?php else: ?>
                        <div class="avatar-circle"><?= $initial ?></div>
                    <?php endif; ?>
                </button>

                <div class="profile-dropdown">
                    <div class="profile-info">
                        <strong><?= htmlspecialchars($fullname) ?></strong>
                        <span class="profile-role"><?= ucfirst($role) ?></span>
                    </div>

                    <a href="profile.php">Profile</a>

                    <?php if ($role === 'admin'): ?>
                        <a href="admin_dashboard.php">Admin Dashboard</a>
                    <?php else: ?>
                        <a href="client_dashboard.php">Client Dashboard</a>
                    <?php endif; ?>

                    <a href="logout.php" class="logout-link">Sign out</a>
                </div>
            </div>

            <?php else: ?>
                <a href="login.php" class="btn-small">Login</a>
            <?php endif; ?>
        </div>

    </div>
</header>
