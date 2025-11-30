<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="flash-container">
        <?php foreach ($_SESSION['flash'] as $msg): ?>
            <div class="flash-message">
                <?= htmlspecialchars($msg); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
