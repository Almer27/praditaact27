<?php
require 'auth.php';
require_role('admin');
require 'config.php';

// =============== 1. BACA FILTER ===============
$today = new DateTime();
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)$today->format('m');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)$today->format('Y');

// Batas tanggal bulan ini
$monthStart = new DateTime("$year-$month-01");
$monthEnd   = clone $monthStart;
$monthEnd->modify('last day of this month');

// Tanggal yang sedang dipilih
$selectedDateParam = $_GET['date'] ?? $today->format('Y-m-d');
$selectedDate = DateTime::createFromFormat('Y-m-d', $selectedDateParam) ?: $today;

// Status filter events
$statusFilter = $_GET['status'] ?? 'all';

// =============== 2. LOAD EVENT UNTUK BULAN INI ===============
$params = [
    'start' => $monthStart->format('Y-m-d'),
    'end'   => $monthEnd->format('Y-m-d'),
];

$where = "date_start BETWEEN :start AND :end";
if (in_array($statusFilter, ['pending','approved','rejected'], true)) {
    $where .= " AND status = :status";
    $params['status'] = $statusFilter;
}

$sql = "
    SELECT 
        pr.id,
        pr.title,
        pr.type,
        pr.date_start,
        pr.date_end,
        pr.time_start,
        pr.time_end,
        pr.organization,
        pr.venue,
        pr.status
    FROM permission_requests pr
    WHERE $where
    ORDER BY pr.date_start, pr.time_start NULLS FIRST
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group event per tanggal
$eventsByDate = [];
foreach ($events as $ev) {
    $dateKey = $ev['date_start'];
    if (!isset($eventsByDate[$dateKey])) {
        $eventsByDate[$dateKey] = [];
    }
    $eventsByDate[$dateKey][] = $ev;
}

function format_date_short($date) {
    return $date ? date('d M Y', strtotime($date)) : '-';
}
function format_time_short($time) {
    return $time ? date('H:i', strtotime($time)) : '';
}
function status_pill_class($status) {
    return [
        'pending'  => 'pill pill-pending',
        'approved' => 'pill pill-approved',
        'rejected' => 'pill pill-rejected',
    ][$status] ?? 'pill';
}

// Data kalender
$firstDayOfMonth = (int)$monthStart->format('N'); // 1 = Mon
$daysInMonth     = (int)$monthStart->format('t');

// Untuk heading tanggal di panel kanan
$selectedDateLabel = $selectedDate->format('l, d M Y');
$selectedDateKey   = $selectedDate->format('Y-m-d');
$selectedDayEvents = $eventsByDate[$selectedDateKey] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Event Calendar • Pradita ACT</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/theme-pradita-dark.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/components/navbar.php'; ?>

<main class="admin-layout act-calendar-layout">

    <!-- SIDEBAR KIRI (SAMA SEPERTI DASHBOARD) -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-inner">
            <div class="sidebar-section sidebar-title">
                <span class="sidebar-label">Admin Panel</span>
                <h2>Pradita ACT</h2>
            </div>

            <nav class="sidebar-menu">
                <a href="admin_dashboard.php" class="sidebar-item">📊 Dashboard</a>
                <a href="admin_calendar.php" class="sidebar-item active">📅 Event Calendar</a>
                <a href="approve_request.php" class="sidebar-item">📑 Request Manager</a>
                <a href="profile.php" class="sidebar-item">👤 Profile</a>
                <a href="logout.php" class="sidebar-item danger">⏏ Sign Out</a>
            </nav>

            <div class="sidebar-footer">
                <p>Logged in as</p>
                <strong><?= htmlspecialchars($_SESSION['fullname']); ?></strong>
                <span class="sidebar-role">Admin</span>
            </div>
        </div>
    </aside>

    <!-- KONTEN KANAN -->
    <section class="admin-main act-calendar-main">

        <!-- HEADER -->
        <header class="act-calendar-header">
            <div>
                <h1 class="admin-page-title">Event Calendar</h1>
                <p class="admin-page-subtitle">
                    Lihat jadwal kegiatan siswa dan peminjaman ruang dalam satu kalender.
                </p>
            </div>
            <div class="act-calendar-month-switcher">
                <?php
                // prev / next month
                $prev = (clone $monthStart)->modify('-1 month');
                $next = (clone $monthStart)->modify('+1 month');
                ?>
                <a class="month-nav-btn"
                   href="?month=<?= $prev->format('m'); ?>&year=<?= $prev->format('Y'); ?>">
                    ‹
                </a>
                <span class="month-label">
                    <?= $monthStart->format('F Y'); ?>
                </span>
                <a class="month-nav-btn"
                   href="?month=<?= $next->format('m'); ?>&year=<?= $next->format('Y'); ?>">
                    ›
                </a>
            </div>
        </header>

        <!-- FILTER BAR ATAS -->
        <section class="act-calendar-filters">
            <form method="GET" class="act-calendar-filter-form">
                <input type="hidden" name="month" value="<?= htmlspecialchars($month); ?>">
                <input type="hidden" name="year"  value="<?= htmlspecialchars($year); ?>">
                <input type="hidden" name="date"  value="<?= htmlspecialchars($selectedDateKey); ?>">

                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="all"      <?= $statusFilter === 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="pending"  <?= $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>

                <button class="btn-primary small">Apply</button>
            </form>
        </section>

        <!-- GRID KALENDER + LIST EVENT -->
        <section class="act-calendar-grid">

            <!-- PANEL KIRI: KALENDER BULAN -->
            <div class="act-calendar-month-card">
                <div class="act-calendar-weekdays">
                    <span>Mon</span><span>Tue</span><span>Wed</span>
                    <span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                </div>

                <div class="act-calendar-dates">
                    <?php
                    // leading empty cells
                    for ($i = 1; $i < $firstDayOfMonth; $i++): ?>
                        <button class="day-cell empty" type="button" disabled></button>
                    <?php endfor; ?>

                    <?php for ($day = 1; $day <= $daysInMonth; $day++):
                        $dateKey = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $isToday   = ($dateKey === $today->format('Y-m-d'));
                        $isSelected= ($dateKey === $selectedDateKey);
                        $hasEvents = !empty($eventsByDate[$dateKey]);
                        ?>
                        <a
                            class="day-cell <?= $isToday ? 'today' : ''; ?> <?= $isSelected ? 'selected' : ''; ?> <?= $hasEvents ? 'has-events' : ''; ?>"
                            href="?month=<?= $month; ?>&year=<?= $year; ?>&date=<?= $dateKey; ?>&status=<?= urlencode($statusFilter); ?>"
                        >
                            <span class="day-number"><?= $day; ?></span>
                            <?php if ($hasEvents): ?>
                                <span class="day-dot"></span>
                            <?php endif; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- PANEL KANAN: LIST EVENT HARI TERPILIH -->
            <div class="act-calendar-day-card">
                <div class="day-card-header">
                    <div>
                        <div class="day-card-label">Events on</div>
                        <h2 class="day-card-title"><?= htmlspecialchars($selectedDateLabel); ?></h2>
                    </div>
                    <div class="day-card-badge">
                        <?= count($selectedDayEvents); ?> events
                    </div>
                </div>

                <?php if (empty($selectedDayEvents)): ?>
                    <div class="day-card-empty">
                        Tidak ada kegiatan pada tanggal ini.
                    </div>
                <?php else: ?>
                    <div class="day-card-list">
                        <?php foreach ($selectedDayEvents as $event): ?>
                            <article class="day-event-item">
                                <div class="day-event-main">
                                    <h3 class="day-event-title">
                                        <?= htmlspecialchars($event['title']); ?>
                                    </h3>
                                    <div class="day-event-meta">
                                        <span><?= htmlspecialchars($event['type'] ?: 'Kegiatan'); ?></span>
                                        <?php if ($event['organization']): ?>
                                            <span><?= htmlspecialchars($event['organization']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($event['venue']): ?>
                                            <span><?= htmlspecialchars($event['venue']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="day-event-side">
                                    <div class="day-event-time">
                                        <?php
                                        $timeStart = format_time_short($event['time_start']);
                                        $timeEnd   = format_time_short($event['time_end']);
                                        if ($timeStart && $timeEnd) {
                                            echo $timeStart . ' – ' . $timeEnd;
                                        } else {
                                            echo 'All day';
                                        }
                                        ?>
                                    </div>
                                    <div class="<?= status_pill_class($event['status']); ?>">
                                        <?= ucfirst($event['status']); ?>
                                    </div>
                                    <a href="request_detail.php?id=<?= $event['id']; ?>" class="link-small">
                                        Detail
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </section>

    </section>
</main>

</body>
</html>
