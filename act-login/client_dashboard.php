<?php
require 'auth.php';
require_role('client');
require 'config.php';

$user_id = $_SESSION['user_id'];

// Filter
$statusFilter = $_GET['status'] ?? 'all';
$search       = trim($_GET['q'] ?? '');

$where  = ['user_id = :uid'];
$params = ['uid' => $user_id];

if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $where[]          = 'status = :status';
    $params['status'] = $statusFilter;
}

if ($search !== '') {
    $where[]          = '(title ILIKE :q OR type ILIKE :q)';
    $params['q'] = '%' . $search . '%';
}

$sql = "
    SELECT * 
    FROM permission_requests
    WHERE " . implode(' AND ', $where) . "
    ORDER BY created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats per user
$statsStmt = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM permission_requests
    WHERE user_id = :uid
    GROUP BY status
");
$statsStmt->execute(['uid' => $user_id]);
$rawStats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
$stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($rawStats as $row) {
    $s = $row['status'];
    if (isset($stats[$s])) {
        $stats[$s] = (int)$row['total'];
    }
}

function status_class($status) {
    return [
        'pending'  => 'badge badge-pending',
        'approved' => 'badge badge-approved',
        'rejected' => 'badge badge-rejected',
    ][$status] ?? 'badge';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Client Dashboard • Pradita ACT</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/theme-pradita-dark.css">
</head>
<body>

<?php include __DIR__ . '/components/navbar.php'; ?>
<?php include __DIR__ . '/components/flash.php'; ?>

<main class="page-wrapper">

    <div class="dashboard-header">
        <div>
            <h2 class="dashboard-title">
                Hi, <?= htmlspecialchars($_SESSION['fullname']); ?>
            </h2>
            <p class="dashboard-subtitle">
                Kelola seluruh pengajuan izin yang pernah kamu ajukan.
            </p>
        </div>
        <div class="dashboard-stats">
            <div class="stat-chip stat-pending">
                Pending: <?= $stats['pending']; ?>
            </div>
            <div class="stat-chip stat-approved">
                Approved: <?= $stats['approved']; ?>
            </div>
            <div class="stat-chip stat-rejected">
                Rejected: <?= $stats['rejected']; ?>
            </div>
            <a href="create_request.php" class="btn btn-small">
                + New Request
            </a>
        </div>
    </div>

    <!-- Filter & search -->
    <form method="GET" class="filter-bar">
        <div class="filter-left">
            <label>Status</label>
            <select name="status">
                <option value="all"      <?= $statusFilter === 'all' ? 'selected' : ''; ?>>All</option>
                <option value="pending"  <?= $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
        </div>

        <div class="filter-right">
            <input 
                type="text" 
                name="q" 
                placeholder="Search by title or type…" 
                value="<?= htmlspecialchars($search); ?>"
            >
            <button type="submit" class="btn btn-small">Filter</button>
        </div>
    </form>

    <div class="table-card">
        <table class="act-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Jenis</th>
                    <th>Judul</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($requests) === 0): ?>
                    <tr>
                        <td colspan="6" class="empty-cell">
                            Belum ada pengajuan izin.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?= htmlspecialchars($req['id']); ?></td>
                        <td><?= htmlspecialchars($req['type']); ?></td>
                        <td><?= htmlspecialchars($req['title']); ?></td>
                       <td>
    <?= htmlspecialchars($req['date_start']); ?>
    <?php if (!empty($req['date_end'])): ?>
        – <?= htmlspecialchars($req['date_end']); ?>
    <?php endif; ?>
</td>

                        <td>
                            <span class="<?= status_class($req['status']); ?>">
                                <?= htmlspecialchars(ucfirst($req['status'])); ?>
                            </span>
                        </td>
                        <td class="action-cell">
                            <a class="link-small" href="request_detail.php?id=<?= $req['id']; ?>">
                                Detail
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</main>

</body>
</html>
