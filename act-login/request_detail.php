<?php
require "auth.php";
require_role("admin");
require "config.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT pr.*, u.fullname AS requester_name, u.email
    FROM permission_requests pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$req = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$req) {
    die("Request not found.");
}

function status_label(string $status): string {
    switch ($status) {
        case 'approved': return 'Approved';
        case 'rejected': return 'Rejected';
        default:         return 'Pending';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Detail • Pradita ACT</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/theme-pradita-dark.css">
</head>
<body>

<?php include "components/navbar.php"; ?>

<main class="admin-shell">

    <a href="admin_dashboard.php" class="btn-inline outline" style="margin-bottom: 16px; text-decoration:none;">
        ← Back to Admin Panel
    </a>

    <article class="request-card">
        <div class="request-main-row">
            <div class="request-title-block">
                <h2 class="request-title"><?= htmlspecialchars($req['title']); ?></h2>
                <span class="request-code">#REQ<?= (int)$req['id']; ?></span>
            </div>
            <div class="request-meta">
                <span class="meta-item">
                    📅 <?= htmlspecialchars($req['date_start'] ?? 'TBA'); ?>
                    <?php if (!empty($req['date_end']) && $req['date_end'] !== $req['date_start']): ?>
                        – <?= htmlspecialchars($req['date_end']); ?>
                    <?php endif; ?>
                </span>
                <?php if (!empty($req['venue'])): ?>
                    <span class="meta-item">📍 <?= htmlspecialchars($req['venue']); ?></span>
                <?php endif; ?>
                <span class="meta-item requester">
                    👤 <?= htmlspecialchars($req['requester_name']); ?> (<?= htmlspecialchars($req['email']); ?>)
                </span>
            </div>
        </div>

        <div class="request-actions-row">
            <div class="status-badge-wrapper">
                <span class="badge badge-<?= htmlspecialchars($req['status']); ?>">
                    <?= status_label($req['status']); ?>
                </span>
            </div>
            <div class="action-buttons">
                <?php if ($req['status'] === 'pending'): ?>
                    <a href="approve_request.php?id=<?= $req['id']; ?>" class="btn-inline success">Approve</a>
                    <a href="reject_request.php?id=<?= $req['id']; ?>" class="btn-inline danger">Reject</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="request-detail open" style="margin-top: 16px;">
            <div class="detail-columns">
                <div class="detail-col">
                    <h3>Event Details</h3>
                    <dl>
                        <dt>Organization / Class</dt>
                        <dd><?= htmlspecialchars($req['organization'] ?? '-'); ?></dd>

                        <dt>Venue</dt>
                        <dd><?= htmlspecialchars($req['venue'] ?? '-'); ?></dd>

                        <dt>Type</dt>
                        <dd><?= htmlspecialchars($req['type'] ?? '-'); ?></dd>

                        <dt>Tags</dt>
                        <dd><?= htmlspecialchars($req['tags'] ?? '-'); ?></dd>

                        <dt>Created At</dt>
                        <dd><?= htmlspecialchars($req['created_at']); ?></dd>
                    </dl>
                </div>
                <div class="detail-col">
                    <h3>Description</h3>
                    <p class="desc">
                        <?= nl2br(htmlspecialchars($req['description'] ?? '— No description —')); ?>
                    </p>
                </div>
            </div>
        </div>
    </article>

</main>

</body>
</html>
