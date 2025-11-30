<?php
require "auth.php";
require_role("admin");
require "config.php";

/* ===============================
   1. FILTER QUERY
   =============================== */
$statusFilter = $_GET['status'] ?? 'all';
$search       = trim($_GET['q'] ?? '');

$where  = [];
$params = [];

if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $where[]          = 'pr.status = :status';
    $params['status'] = $statusFilter;
}

if ($search !== '') {
    $where[] = '(pr.title ILIKE :q OR pr.type ILIKE :q OR u.fullname ILIKE :q)';
    $params['q'] = '%' . $search . '%';
}

/* ===============================
   2. QUERY DATA REQUEST
   =============================== */
$sql = "
    SELECT 
        pr.id,
        pr.title,
        pr.type,
        pr.organization,
        pr.venue,
        pr.date_start,
        pr.date_end,
        pr.time_start,
        pr.time_end,
        pr.status,
        pr.created_at,
        u.fullname AS requester
    FROM permission_requests pr
    JOIN users u ON pr.user_id = u.id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY pr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   3. ANALYTICS
   =============================== */
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
    FROM permission_requests
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
];

/* ===============================
   4. FORMATTER & SAFE OUTPUTTER
   =============================== */
function safe($value) {
    return htmlspecialchars($value ?? "-", ENT_QUOTES, 'UTF-8');
}
function format_date($date) {
    return $date ? date("d M Y", strtotime($date)) : "-";
}
function format_time($time) {
    return $time ? date("H:i", strtotime($time)) : "-";
}
function status_badge_class($status) {
    return [
        'pending' => 'status-badge badge-pending',
        'approved' => 'status-badge badge-approved',
        'rejected' => 'status-badge badge-rejected',
    ][$status] ?? 'status-badge';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard • Pradita ACT</title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="admin-body">

<?php include __DIR__ . "/components/navbar.php"; ?>

<main class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-inner">
            <div class="sidebar-section sidebar-title">
                <span class="sidebar-label">Admin Panel</span>
                <h2>Pradita ACT</h2>
            </div>

            <nav class="sidebar-menu">
                <a href="admin_calendar.php" class="sidebar-item">📅 Event Calendar</a>
                <a href="admin_dashboard.php" class="sidebar-item active">📊 Dashboard</a>
                <a href="approve_request.php" class="sidebar-item">📑 Request Manager</a>
                <a href="profile.php" class="sidebar-item">👤 Profile</a>
                <a href="logout.php" class="sidebar-item danger">⏏ Sign Out</a>
            </nav>

            <div class="sidebar-footer">
                <p>Logged in as</p>
                <strong><?= safe($_SESSION['fullname']); ?></strong>
                <span class="sidebar-role">Admin</span>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <section class="admin-main">

        <header class="admin-main-header">
            <div>
                <h1 class="admin-page-title">Dashboard Perizinan</h1>
                <p class="admin-page-subtitle">
                    Monitoring seluruh pengajuan izin kegiatan di Pradita Dirgantara.
                </p>
            </div>
        </header>

        <!-- STATISTIC CARD -->
        <section class="admin-analytics">
            <div class="analytics-card total">
                <span class="analytics-label">Total Requests</span>
                <span class="analytics-number"><?= (int)$stats['total']; ?></span>
            </div>
            <div class="analytics-card pending">
                <span class="analytics-label">Pending</span>
                <span class="analytics-number"><?= (int)$stats['pending']; ?></span>
            </div>
            <div class="analytics-card approved">
                <span class="analytics-label">Approved</span>
                <span class="analytics-number"><?= (int)$stats['approved']; ?></span>
            </div>
            <div class="analytics-card rejected">
                <span class="analytics-label">Rejected</span>
                <span class="analytics-number"><?= (int)$stats['rejected']; ?></span>
            </div>
        </section>

        <!-- FILTER BAR -->
        <section class="admin-filter-bar">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>

                <div class="filter-group wide">
                    <label>Cari</label>
                    <input type="text" name="q" value="<?= safe($search); ?>" placeholder="Nama event atau pengaju…">
                    <button class="btn-primary small">Filter</button>
                </div>
            </form>
        </section>

        <!-- TABLE -->
        <section class="admin-table-card">
            <div class="admin-table-header">
                <h2>Daftar Pengajuan Izin</h2>
                <span><?= count($requests); ?> ditemukan</span>
            </div>

            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Judul</th>
                            <th>Jenis</th>
                            <th>Organisasi/Venue</th>
                            <th>Pengaju</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr><td colspan="8" class="empty-cell">Tidak ada data.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td>#<?= safe($req['id']); ?></td>
                                <td><?= safe($req['title']); ?></td>
                                <td><?= safe($req['type']); ?></td>

                                <!-- FIXED NULL BUG -->
                                <td>
                                    <?= safe($req['organization']); ?><br>
                                    <small><?= safe($req['venue']); ?></small>
                                </td>

                                <td><?= safe($req['requester']); ?></td>

                                <!-- Tanggal / Waktu -->
                                <td>
                                    <?= format_date($req['date_start']); ?> –
                                    <?= format_date($req['date_end']); ?><br>
                                    <small><?= format_time($req['time_start']); ?> - <?= format_time($req['time_end']); ?></small>
                                </td>

                                <td>
                                    <span class="<?= status_badge_class($req['status']); ?>">
                                        <?= ucfirst($req['status']); ?>
                                    </span>
                                </td>

                                <td class="action-cell">
                                    <a href="request_detail.php?id=<?= $req['id']; ?>" class="link-small">Detail</a>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <a href="approve_request.php?id=<?= $req['id']; ?>" class="link-small approve">Approve</a>
                                        <a href="reject_request.php?id=<?= $req['id']; ?>" class="link-small reject">Reject</a>
                                    <?php else: ?>
                                        <span class="muted">No action</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </section>
</main>

</body>
</html>
