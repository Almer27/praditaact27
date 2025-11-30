<?php
require "auth.php";
require_role("admin");
require "config.php";

/* ==========================================
   1. FILTER INPUT
   ========================================== */
$range      = $_GET['range'] ?? 'all';    // all, 7d, 30d, year
$typeFilter = trim($_GET['type'] ?? '');
$orgFilter  = trim($_GET['org'] ?? '');

$conditions = [];
$params     = [];

// Time range filter -> pakai created_at (bisa diganti date_start kalau mau)
switch ($range) {
    case '7d':
        $conditions[] = "pr.created_at >= NOW() - INTERVAL '7 days'";
        break;
    case '30d':
        $conditions[] = "pr.created_at >= NOW() - INTERVAL '30 days'";
        break;
    case 'year':
        $conditions[] = "date_part('year', pr.created_at) = date_part('year', CURRENT_DATE)";
        break;
    case 'all':
    default:
        // no condition
        break;
}

// Type filter
if ($typeFilter !== '') {
    $conditions[]   = 'pr.type = :type';
    $params['type'] = $typeFilter;
}

// Organization filter (ILIKE agar fleksibel)
if ($orgFilter !== '') {
    $conditions[]      = 'pr.organization ILIKE :org';
    $params['org']     = '%' . $orgFilter . '%';
}

/**
 * Helper untuk build WHERE dengan optional extra condition.
 */
function build_where(array $baseConditions, ?string $extra = null): string {
    $all = $baseConditions;
    if ($extra) {
        $all[] = $extra;
    }
    return $all ? 'WHERE ' . implode(' AND ', $all) : '';
}

$whereSql = build_where($conditions);

/* ==========================================
   2. OVERVIEW SUMMARY
   ========================================== */
$summaryStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN pr.status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN pr.status = 'pending'  THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN pr.status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
        COUNT(DISTINCT pr.organization) FILTER (
            WHERE pr.organization IS NOT NULL AND pr.organization <> ''
        ) AS org_count,
        COUNT(DISTINCT pr.user_id) AS user_count
    FROM permission_requests pr
    $whereSql
");
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [
    'total'     => 0,
    'approved'  => 0,
    'pending'   => 0,
    'rejected'  => 0,
    'org_count' => 0,
    'user_count'=> 0,
];

/* Top Type (jenis kegiatan paling sering) */
$topTypeStmt = $pdo->prepare("
    SELECT pr.type, COUNT(*) AS total
    FROM permission_requests pr
    $whereSql
    GROUP BY pr.type
    HAVING pr.type IS NOT NULL AND pr.type <> ''
    ORDER BY total DESC
    LIMIT 1
");
$topTypeStmt->execute($params);
$topTypeRow  = $topTypeStmt->fetch(PDO::FETCH_ASSOC);
$topTypeName = $topTypeRow['type']  ?? '-';
$topTypeCnt  = $topTypeRow['total'] ?? 0;

/* Busiest month (bulan tersibuk) */
$busiestStmt = $pdo->prepare("
    SELECT 
        date_trunc('month', COALESCE(pr.date_start, pr.created_at)) AS month_date,
        to_char(date_trunc('month', COALESCE(pr.date_start, pr.created_at)), 'Mon YYYY') AS label,
        COUNT(*) AS total
    FROM permission_requests pr
    $whereSql
    GROUP BY month_date, label
    ORDER BY total DESC
    LIMIT 1
");
$busiestStmt->execute($params);
$busiestRow    = $busiestStmt->fetch(PDO::FETCH_ASSOC);
$busiestLabel  = $busiestRow['label'] ?? '-';
$busiestTotal  = $busiestRow['total'] ?? 0;

/* ==========================================
   3. MONTHLY ACTIVITY (untuk chart line / bar)
   ========================================== */
$monthlyStmt = $pdo->prepare("
    SELECT 
        date_trunc('month', COALESCE(pr.date_start, pr.created_at)) AS month_date,
        to_char(date_trunc('month', COALESCE(pr.date_start, pr.created_at)), 'Mon YYYY') AS label,
        COUNT(*) AS total
    FROM permission_requests pr
    $whereSql
    GROUP BY month_date, label
    ORDER BY month_date ASC
");
$monthlyStmt->execute($params);
$monthlyRows = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

$monthlyLabels = [];
$monthlyData   = [];
foreach ($monthlyRows as $row) {
    $monthlyLabels[] = $row['label'];
    $monthlyData[]   = (int)$row['total'];
}

/* ==========================================
   4. TYPE DISTRIBUTION
   ========================================== */
$typeStmt = $pdo->prepare("
    SELECT pr.type, COUNT(*) AS total
    FROM permission_requests pr
    $whereSql
    GROUP BY pr.type
    ORDER BY total DESC
");
$typeStmt->execute($params);
$typeRows = $typeStmt->fetchAll(PDO::FETCH_ASSOC);

$typeLabels = [];
$typeData   = [];
foreach ($typeRows as $row) {
    $typeLabels[] = $row['type'] ?: 'Tidak Diisi';
    $typeData[]   = (int)$row['total'];
}

/* ==========================================
   5. STATUS DISTRIBUTION
   ========================================== */
$statusStmt = $pdo->prepare("
    SELECT pr.status, COUNT(*) AS total
    FROM permission_requests pr
    $whereSql
    GROUP BY pr.status
    ORDER BY pr.status
");
$statusStmt->execute($params);
$statusRows = $statusStmt->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [];
$statusData   = [];
foreach ($statusRows as $row) {
    $statusLabels[] = ucfirst($row['status']);
    $statusData[]   = (int)$row['total'];
}

/* ==========================================
   6. ORGANIZATION LEADERBOARD
   ========================================== */
$whereOrg = build_where($conditions, "pr.organization IS NOT NULL AND pr.organization <> ''");
$orgStmt = $pdo->prepare("
    SELECT pr.organization, COUNT(*) AS total
    FROM permission_requests pr
    $whereOrg
    GROUP BY pr.organization
    ORDER BY total DESC
    LIMIT 5
");
$orgStmt->execute($params);
$orgRows = $orgStmt->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================
   7. USER LEADERBOARD
   ========================================== */
$userStmt = $pdo->prepare("
    SELECT 
        u.fullname,
        COUNT(*) AS total,
        SUM(CASE WHEN pr.status = 'approved' THEN 1 ELSE 0 END) AS approved
    FROM permission_requests pr
    JOIN users u ON pr.user_id = u.id
    $whereSql
    GROUP BY u.fullname
    ORDER BY total DESC
    LIMIT 5
");
$userStmt->execute($params);
$userRows = $userStmt->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================
   8. HEATMAP DATA (hari & jam pengajuan)
   ========================================== */
$heatStmt = $pdo->prepare("
    SELECT 
        EXTRACT(DOW FROM pr.created_at)  AS dow,
        EXTRACT(HOUR FROM pr.created_at) AS hour,
        COUNT(*) AS total
    FROM permission_requests pr
    $whereSql
    GROUP BY dow, hour
");
$heatStmt->execute($params);
$heatRows = $heatStmt->fetchAll(PDO::FETCH_ASSOC);

$heatData = [];
foreach ($heatRows as $row) {
    $dow          = (int)$row['dow'];   // 0=Sun
    $hour         = (int)$row['hour'];  // 0-23
    $heatData[]   = [
        'dow'   => $dow,
        'hour'  => $hour,
        'value' => (int)$row['total'],
    ];
}

/* ==========================================
   9. SMALL HELPERS
   ========================================== */
function safe($v) {
    return htmlspecialchars($v ?? '-', ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analytics • Pradita ACT</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/theme-pradita-dark.css">
    <link rel="stylesheet" href="assets/css/analytics.css">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">

<?php include __DIR__ . "/components/navbar.php"; ?>

<main>
    <section class="analytics-main">

        <!-- HEADER -->
        <div class="analytics-header">
            <div class="analytics-title-block">
                <h1>Analytics Perizinan</h1>
                <p class="analytics-subtitle">
                    Lihat pola pengajuan izin berdasarkan waktu, jenis kegiatan, organisasi, dan aktivitas pemohon.
                </p>
            </div>
        </div>

        <!-- FILTER BAR -->
        <form method="GET" class="analytics-filter-card">
            <div class="analytics-filter-group">
                <label>Range Waktu</label>
                <select name="range">
                    <option value="all"  <?= $range === 'all'  ? 'selected' : '' ?>>All time</option>
                    <option value="7d"   <?= $range === '7d'   ? 'selected' : '' ?>>7 hari terakhir</option>
                    <option value="30d"  <?= $range === '30d'  ? 'selected' : '' ?>>30 hari terakhir</option>
                    <option value="year" <?= $range === 'year' ? 'selected' : '' ?>>Tahun ini</option>
                </select>
            </div>
            <div class="analytics-filter-group">
                <label>Jenis Kegiatan</label>
                <input type="text" name="type" placeholder="Contoh: lomba, rapat..."
                       value="<?= safe($typeFilter) ?>">
            </div>
            <div class="analytics-filter-group">
                <label>Organisasi / Venue</label>
                <input type="text" name="org" placeholder="Nama organisasi / venue..."
                       value="<?= safe($orgFilter) ?>">
            </div>
            <div class="analytics-filter-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn-primary small">Terapkan Filter</button>
            </div>
        </form>

        <!-- TABS -->
        <div class="analytics-tabs">
            <button type="button" class="analytics-tab-btn active" data-tab="overview">Overview</button>
            <button type="button" class="analytics-tab-btn" data-tab="categories">Jenis & Status</button>
            <button type="button" class="analytics-tab-btn" data-tab="organizations">Organisasi</button>
            <button type="button" class="analytics-tab-btn" data-tab="users">Pemohon</button>
            <button type="button" class="analytics-tab-btn" data-tab="heatmap">Heatmap Waktu</button>
        </div>

        <!-- ================== TAB: OVERVIEW ================== -->
        <div class="tab-panel active" id="tab-overview">
            <!-- metric cards -->
            <div class="analytics-grid-4">
                <div class="analytics-card">
                    <h3>Total Requests</h3>
                    <div class="metric-number"><?= (int)$summary['total']; ?></div>
                    <div class="metric-caption">Semua pengajuan dalam range filter.</div>
                </div>
                <div class="analytics-card">
                    <h3>Approved</h3>
                    <div class="metric-number"><?= (int)$summary['approved']; ?></div>
                    <div class="metric-caption">Sudah disetujui.</div>
                </div>
                <div class="analytics-card">
                    <h3>Pending</h3>
                    <div class="metric-number"><?= (int)$summary['pending']; ?></div>
                    <div class="metric-caption">Menunggu keputusan.</div>
                </div>
                <div class="analytics-card">
                    <h3>Rejected</h3>
                    <div class="metric-number"><?= (int)$summary['rejected']; ?></div>
                    <div class="metric-caption">Tidak disetujui.</div>
                </div>
            </div>

            <div class="analytics-grid-2">
                <div class="analytics-card">
                    <h3>Snapshot Sistem</h3>
                    <p class="metric-caption">Gambaran cepat data perizinan.</p>
                    <div style="margin-top:.5rem;">
                        <div class="insight-pill">
                            👥 <?= (int)$summary['user_count']; ?> pemohon unik
                        </div>
                        <div class="insight-pill">
                            🏷️ <?= (int)$summary['org_count']; ?> organisasi / venue
                        </div>
                        <div class="insight-pill">
                            ⭐ Jenis terbanyak: <strong><?= safe($topTypeName); ?></strong>
                            (<?= (int)$topTypeCnt; ?>)
                        </div>
                        <div class="insight-pill">
                            📅 Bulan tersibuk: <strong><?= safe($busiestLabel); ?></strong>
                            (<?= (int)$busiestTotal; ?> pengajuan)
                        </div>
                    </div>
                </div>

                <div class="analytics-card">
                    <h3>Insight Singkat</h3>
                    <p class="metric-caption">
                        Insight ini dibuat pakai aturan sederhana (bukan AI beneran, tapi mirip).
                    </p>
                    <ul style="margin-top:.35rem; font-size:.85rem; line-height:1.4;">
                        <?php if ($summary['total'] == 0): ?>
                            <li>Belum ada data dalam rentang filter. Coba perluas range waktu atau hilangkan filter.</li>
                        <?php else: ?>
                            <?php if ($summary['pending'] > $summary['approved']): ?>
                                <li>Banyak request masih <strong>pending</strong>. Pertimbangkan untuk meninjau dan memberi keputusan lebih cepat.</li>
                            <?php endif; ?>
                            <?php if ($topTypeCnt >= 3): ?>
                                <li>Kegiatan dengan jenis <strong><?= safe($topTypeName); ?></strong> cukup dominan. Bisa jadi kandidat program rutin.</li>
                            <?php endif; ?>
                            <?php if ($busiestTotal >= ($summary['total'] / 3)): ?>
                                <li>Bulan <strong><?= safe($busiestLabel); ?></strong> menyumbang proporsi besar dari total pengajuan. Perlu ekstra persiapan di bulan ini.</li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="analytics-grid-2">
                <div class="chart-wrapper">
                    <h3>Tren Pengajuan per Bulan</h3>
                    <canvas id="chartMonthly"></canvas>
                </div>
                <div class="chart-wrapper">
                    <h3>Distribusi Status</h3>
                    <canvas id="chartStatus"></canvas>
                </div>
            </div>
        </div>

        <!-- ================== TAB: CATEGORIES ================== -->
        <div class="tab-panel" id="tab-categories">
            <div class="analytics-grid-2">
                <div class="chart-wrapper">
                    <h3>Distribusi Jenis Kegiatan</h3>
                    <canvas id="chartTypes"></canvas>
                </div>
                <div class="analytics-card">
                    <h3>Rangkuman Jenis Kegiatan</h3>
                    <p class="metric-caption">Daftar jenis kegiatan berdasarkan jumlah pengajuan.</p>
                    <table class="leaderboard-table" style="margin-top:.6rem;">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($typeRows)): ?>
                            <tr><td colspan="3">Tidak ada data jenis kegiatan.</td></tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($typeRows as $row): ?>
                                <tr>
                                    <td><?= $i++; ?></td>
                                    <td><?= safe($row['type'] ?: 'Tidak diisi'); ?></td>
                                    <td><?= (int)$row['total']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================== TAB: ORGANIZATIONS ================== -->
        <div class="tab-panel" id="tab-organizations">
            <div class="analytics-grid-2">
                <div class="chart-wrapper">
                    <h3>Top Organisasi / Venue</h3>
                    <table class="leaderboard-table">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Organisasi / Venue</th>
                            <th>Jumlah Request</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($orgRows)): ?>
                            <tr><td colspan="3">Belum ada data organisasi/venue dalam filter ini.</td></tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($orgRows as $row): ?>
                                <tr>
                                    <td><?= $i++; ?></td>
                                    <td><?= safe($row['organization']); ?></td>
                                    <td><?= (int)$row['total']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="analytics-card">
                    <h3>Insight Organisasi</h3>
                    <p class="metric-caption">
                        Gunakan data ini untuk melihat organisasi mana yang paling aktif dan perlu pendampingan khusus.
                    </p>
                    <ul style="margin-top:.4rem; font-size:.85rem; line-height:1.4;">
                        <?php if (!empty($orgRows)): ?>
                            <?php $topOrg = $orgRows[0]; ?>
                            <li>
                                Organisasi paling aktif saat ini: 
                                <strong><?= safe($topOrg['organization']); ?></strong>
                                dengan <strong><?= (int)$topOrg['total']; ?></strong> pengajuan.
                            </li>
                            <?php if (count($orgRows) >= 3): ?>
                                <li>Terdapat setidaknya <?= count($orgRows); ?> organisasi aktif dalam periode ini.</li>
                            <?php endif; ?>
                        <?php else: ?>
                            <li>Belum ada data organisasi untuk dianalisis. Coba gunakan range waktu yang lebih lebar.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ================== TAB: USERS ================== -->
        <div class="tab-panel" id="tab-users">
            <div class="analytics-grid-2">
                <div class="chart-wrapper">
                    <h3>Pemohon Paling Aktif</h3>
                    <table class="leaderboard-table">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>Total Request</th>
                            <th>Approved</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($userRows)): ?>
                            <tr><td colspan="4">Belum ada data pemohon dalam filter ini.</td></tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($userRows as $row): ?>
                                <tr>
                                    <td><?= $i++; ?></td>
                                    <td><?= safe($row['fullname']); ?></td>
                                    <td><?= (int)$row['total']; ?></td>
                                    <td><?= (int)$row['approved']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="analytics-card">
                    <h3>Interpretasi Aktivitas User</h3>
                    <p class="metric-caption">
                        Data ini bisa dipakai untuk memantau organisasi atau siswa yang sering mengajukan izin.
                    </p>
                    <ul style="margin-top:.4rem; font-size:.85rem; line-height:1.4;">
                        <?php if (!empty($userRows)): ?>
                            <?php $topUser = $userRows[0]; ?>
                            <li>
                                Pemohon paling aktif: 
                                <strong><?= safe($topUser['fullname']); ?></strong>
                                (<?= (int)$topUser['total']; ?> pengajuan).
                            </li>
                            <li>
                                Gunakan data ini untuk memberikan sosialisasi ekstra atau feedback langsung 
                                terkait kualitas proposal kegiatan.
                            </li>
                        <?php else: ?>
                            <li>Belum ada user yang bisa dianalisis pada range ini.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ================== TAB: HEATMAP ================== -->
        <div class="tab-panel" id="tab-heatmap">
            <div class="analytics-grid-2">
                <div class="analytics-card">
                    <h3>Heatmap Waktu Pengajuan</h3>
                    <p class="metric-caption">
                        Semakin terang warnanya, semakin banyak pengajuan yang dibuat pada hari & jam tersebut.
                    </p>
                    <div style="margin-top:.75rem; overflow-x:auto;">
                        <div class="heatmap-grid" id="heatmapGrid"></div>
                    </div>
                </div>

                <div class="analytics-card">
                    <h3>Cara Membaca Heatmap</h3>
                    <ul style="margin-top:.4rem; font-size:.85rem; line-height:1.5;">
                        <li>Sumbu vertikal = hari (Senin–Minggu).</li>
                        <li>Sumbu horizontal = jam (0–23).</li>
                        <li>Gunakan pola ini untuk:
                            <ul style="margin-top:.2rem; margin-left:1rem;">
                                <li>Menentukan jam ideal untuk memproses pengajuan.</li>
                                <li>Mengetahui kapan siswa paling sering mengajukan izin.</li>
                                <li>Mengatur beban kerja admin agar tidak menumpuk di satu waktu.</li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

    </section>
</main>

<script>
    // ======================= DATA FROM PHP =======================
    const monthlyLabels = <?= json_encode($monthlyLabels); ?>;
    const monthlyData   = <?= json_encode($monthlyData); ?>;

    const statusLabels  = <?= json_encode($statusLabels); ?>;
    const statusData    = <?= json_encode($statusData); ?>;

    const typeLabels    = <?= json_encode($typeLabels); ?>;
    const typeData      = <?= json_encode($typeData); ?>;

    const heatData      = <?= json_encode($heatData); ?>;

    // ======================= HELPER: RANDOM COLOR =======================
    function generateColors(n, baseHue = 40) {
        const colors = [];
        for (let i = 0; i < n; i++) {
            const hue = (baseHue + i * 35) % 360;
            colors.push(`hsl(${hue}, 80%, 55%)`);
        }
        return colors;
    }

    document.addEventListener('DOMContentLoaded', () => {
        // ---------- Global Chart.js Theme ----------
        Chart.defaults.font.family = `system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`;
        Chart.defaults.color = '#9ca3af';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 10;

        // ---------- Tabs ----------
        const tabBtns   = document.querySelectorAll('.analytics-tab-btn');
        const tabPanels = document.querySelectorAll('.tab-panel');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.tab;

                tabBtns.forEach(b => b.classList.remove('active'));
                tabPanels.forEach(p => p.classList.remove('active'));

                btn.classList.add('active');
                const panel = document.getElementById('tab-' + target);
                panel.classList.add('active');
            });
        });

        // ---------- Monthly Chart (line + gradient) ----------
        if (document.getElementById('chartMonthly')) {
            const ctx = document.getElementById('chartMonthly').getContext('2d');

            const gradient = ctx.createLinearGradient(0, 0, 0, 350);
            gradient.addColorStop(0, 'rgba(46, 168, 255, 0.35)');
            gradient.addColorStop(1, 'rgba(46, 168, 255, 0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: monthlyLabels,
                    datasets: [{
                        label: 'Total pengajuan',
                        data: monthlyData,
                        fill: true,
                        backgroundColor: gradient,
                        borderColor: '#2EA8FF',
                        borderWidth: 3,
                        tension: 0.35,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#2EA8FF',
                        pointBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 800,
                        easing: 'easeOutQuart'
                    },
                    scales: {
                        x: {
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: {
                                color: 'rgba(148, 163, 184, 0.25)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,0.95)',
                            borderColor: 'rgba(148,163,184,0.4)',
                            borderWidth: 1,
                            padding: 10,
                        }
                    }
                }
            });
        }

        // ---------- Status Chart (doughnut, color-coded) ----------
        if (document.getElementById('chartStatus')) {
            const ctx = document.getElementById('chartStatus').getContext('2d');

            const statusColorMap = {
                'Approved': '#ffcf32',
                'Pending': '#38bdf8',
                'Rejected': '#f97373'
            };
            const colors = statusLabels.map(lbl => statusColorMap[lbl] || '#6b7280');

            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: colors,
                        hoverOffset: 6,
                        borderWidth: 3,
                        borderColor: '#020617'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    animation: {
                        duration: 700,
                        easing: 'easeOutQuad'
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,0.95)',
                            borderColor: 'rgba(148,163,184,0.4)',
                            borderWidth: 1,
                            padding: 10,
                        }
                    }
                }
            });
        }

        // ---------- Type Chart (horizontal bar) ----------
        if (document.getElementById('chartTypes')) {
            const ctx = document.getElementById('chartTypes').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: typeLabels,
                    datasets: [{
                        label: 'Jumlah',
                        data: typeData,
                        backgroundColor: generateColors(typeLabels.length, 210),
                        borderRadius: 6,
                        borderWidth: 0,
                        barThickness: 26
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    animation: {
                        duration: 700,
                        easing: 'easeOutQuad'
                    },
                    scales: {
                        x: { 
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: {
                                color: 'rgba(148,163,184,0.25)'
                            }
                        },
                        y: {
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,0.95)',
                            borderColor: 'rgba(148,163,184,0.4)',
                            borderWidth: 1,
                            padding: 10,
                        }
                    }
                }
            });
        }

        // ---------- Heatmap Grid ----------
        const heatContainer = document.getElementById('heatmapGrid');
        if (heatContainer) {
            // Build matrix 7 x 24
            const matrix = [];
            for (let d = 0; d < 7; d++) {
                matrix[d] = [];
                for (let h = 0; h < 24; h++) {
                    matrix[d][h] = 0;
                }
            }
            heatData.forEach(item => {
                const dow  = parseInt(item.dow);   // 0=Sun
                const hour = parseInt(item.hour);
                const val  = parseInt(item.value);
                // Kita geser supaya Senin di atas
                const idx = (dow + 6) % 7; // 0=Mon
                if (hour >= 0 && hour < 24) {
                    matrix[idx][hour] = val;
                }
            });

            const dayLabels = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];

            // cari max value untuk scaling warna
            let maxVal = 0;
            matrix.forEach(row => row.forEach(v => { if (v > maxVal) maxVal = v; }));

            // Buat header (kolom jam + label dummy di kiri)
            // Baris pertama = kosong + jam 0..23
            heatContainer.innerHTML = '';

            // Baris jam (kosong dulu)
            heatContainer.appendChild(document.createElement('div')); // pojok kiri kosong
            for (let h = 0; h < 24; h++) {
                const label = document.createElement('div');
                label.className = 'heatmap-hour-label';
                label.textContent = h;
                heatContainer.appendChild(label);
            }

            // Baris hari
            for (let d = 0; d < 7; d++) {
                // label hari
                const dayLabel = document.createElement('div');
                dayLabel.className = 'heatmap-day-label';
                dayLabel.textContent = dayLabels[d];
                heatContainer.appendChild(dayLabel);

                // 24 cell
                for (let h = 0; h < 24; h++) {
                    const cell  = document.createElement('div');
                    cell.className = 'heatmap-cell';
                    const inner = document.createElement('div');
                    inner.className = 'heatmap-cell-inner';

                    const value = matrix[d][h];
                    if (maxVal > 0 && value > 0) {
                        const intensity = 0.25 + 0.75 * (value / maxVal); // 0.25 - 1
                        inner.style.background = `rgba(255, 207, 50, ${intensity})`;
                    } else {
                        inner.style.background = 'rgba(255,255,255,0.04)';
                    }

                    cell.appendChild(inner);
                    heatContainer.appendChild(cell);
                }
            }
        }
    });
</script>

</body>
</html>
