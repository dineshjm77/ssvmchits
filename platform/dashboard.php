<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../includes/database.php";
require_once "includes/platform-auth.php";

platform_login_check();

$pageTitle = 'Super Admin Dashboard';
$pageHeading = 'Dashboard';

function db_scalar(PDO $pdo, string $sql, array $params = [], $default = 0)
{
    try {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $value = $statement->fetchColumn();

        return $value !== false && $value !== null ? $value : $default;
    } catch (Throwable $exception) {
        return $default;
    }
}

function db_rows(PDO $pdo, string $sql, array $params = []): array
{
    try {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $exception) {
        return [];
    }
}

function indian_number($number, int $decimals = 0): string
{
    $number = (float)$number;
    $negative = $number < 0 ? '-' : '';
    $number = abs($number);

    $formatted = number_format($number, $decimals, '.', '');
    [$integer, $decimal] = array_pad(explode('.', $formatted, 2), 2, '');

    if (strlen($integer) > 3) {
        $lastThree = substr($integer, -3);
        $remaining = substr($integer, 0, -3);
        $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
        $integer = $remaining . ',' . $lastThree;
    }

    return $negative . $integer . ($decimals > 0 ? '.' . $decimal : '');
}

$totalBusinesses = (int)db_scalar($pdo, "SELECT COUNT(*) FROM businesses");
$activeBusinesses = (int)db_scalar($pdo, "SELECT COUNT(*) FROM businesses WHERE status = 'Active'");
$totalBranches = (int)db_scalar($pdo, "SELECT COUNT(*) FROM branches");
$totalUsers = (int)db_scalar($pdo, "SELECT COUNT(*) FROM users");
$totalCustomers = (int)db_scalar($pdo, "SELECT COUNT(*) FROM customers");

$activeSubscriptions = (int)db_scalar(
    $pdo,
    "SELECT COUNT(*)
       FROM businesses
      WHERE status = 'Active'
        AND (subscription_end_date IS NULL OR subscription_end_date >= CURDATE())"
);

$expiringSoon = (int)db_scalar(
    $pdo,
    "SELECT COUNT(*)
       FROM businesses
      WHERE status = 'Active'
        AND subscription_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)"
);

$recentBusinesses = db_rows(
    $pdo,
    "SELECT id, business_code, business_name, owner_name, subscription_plan,
            subscription_end_date, status, created_at
       FROM businesses
      ORDER BY id DESC
      LIMIT 5"
);

$recentActivities = db_rows(
    $pdo,
    "SELECT module, activity_type, description, employee_name, created_at
       FROM activity_logs
      ORDER BY id DESC
      LIMIT 5"
);

$businessGrowthRows = db_rows(
    $pdo,
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key,
            DATE_FORMAT(created_at, '%b') AS month_label,
            COUNT(*) AS total
       FROM businesses
      WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
      GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b')
      ORDER BY month_key"
);

$planRows = db_rows(
    $pdo,
    "SELECT COALESCE(NULLIF(subscription_plan, ''), 'Unassigned') AS plan_name,
            COUNT(*) AS total
       FROM businesses
      GROUP BY COALESCE(NULLIF(subscription_plan, ''), 'Unassigned')
      ORDER BY total DESC
      LIMIT 4"
);

$growthLabels = [];
$growthValues = [];
$monthCursor = new DateTime('first day of -5 months');

for ($index = 0; $index < 6; $index++) {
    $monthKey = $monthCursor->format('Y-m');
    $growthLabels[$monthKey] = $monthCursor->format('M');
    $growthValues[$monthKey] = 0;
    $monthCursor->modify('+1 month');
}

foreach ($businessGrowthRows as $growthRow) {
    $monthKey = $growthRow['month_key'] ?? '';
    if (isset($growthValues[$monthKey])) {
        $growthValues[$monthKey] = (int)$growthRow['total'];
    }
}

$planLabels = [];
$planValues = [];

foreach ($planRows as $planRow) {
    $planLabels[] = (string)$planRow['plan_name'];
    $planValues[] = (int)$planRow['total'];
}

if (!$planLabels) {
    $planLabels = ['No plan data'];
    $planValues = [1];
}

$today = new DateTime();
$calendarMonth = $today->format('F Y');
$firstDay = new DateTime($today->format('Y-m-01'));
$daysInMonth = (int)$today->format('t');
$leadingBlankDays = (int)$firstDay->format('w');

include "includes/platform-header.php";
include "includes/platform-sidebar.php";
?>

<div class="main-shell">
    <?php include "includes/platform-topbar.php"; ?>

    <main class="page-content">
        <section class="welcome-row">
            <div>
                <h1>Welcome back, <?= htmlspecialchars($_SESSION['platform_admin_name'] ?? 'Super Admin') ?>! <span>👋</span></h1>
                <p>Here is what is happening across your chit management platform today.</p>
            </div>

            <div class="date-chip">
                <i class="bi bi-calendar3"></i>
                <?= date('d F Y') ?>
            </div>
        </section>

        <section class="stats-grid">
            <article class="stat-card">
                <div class="stat-icon blue">
                    <i class="bi bi-buildings-fill"></i>
                </div>
                <div class="stat-copy">
                    <span>Total Businesses</span>
                    <strong><?= indian_number($totalBusinesses) ?></strong>
                    <small class="positive">
                        <i class="bi bi-arrow-up"></i>
                        <?= indian_number($activeBusinesses) ?> active businesses
                    </small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon green">
                    <i class="bi bi-credit-card-2-front-fill"></i>
                </div>
                <div class="stat-copy">
                    <span>Active Subscriptions</span>
                    <strong><?= indian_number($activeSubscriptions) ?></strong>
                    <small class="positive">
                        <i class="bi bi-check-circle"></i>
                        <?= indian_number($expiringSoon) ?> expiring in 30 days
                    </small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon orange">
                    <i class="bi bi-diagram-3-fill"></i>
                </div>
                <div class="stat-copy">
                    <span>Total Branches</span>
                    <strong><?= indian_number($totalBranches) ?></strong>
                    <small class="positive">
                        <i class="bi bi-geo-alt"></i>
                        Across all businesses
                    </small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon purple">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="stat-copy">
                    <span>Platform Users</span>
                    <strong><?= indian_number($totalUsers) ?></strong>
                    <small class="<?= $totalCustomers > 0 ? 'positive' : 'neutral' ?>">
                        <i class="bi bi-person-check"></i>
                        <?= indian_number($totalCustomers) ?> customers managed
                    </small>
                </div>
            </article>
        </section>

        <section class="dashboard-grid dashboard-grid-top">
            <article class="section-card plan-overview-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Subscription Overview</h2>
                    <span class="badge-soft badge-primary">Live data</span>
                </div>

                <div class="section-card-body chart-card-body">
                    <div class="donut-wrap">
                        <canvas id="planChart"></canvas>
                        <div class="donut-center">
                            <strong><?= indian_number($totalBusinesses) ?></strong>
                            <span>Businesses</span>
                        </div>
                    </div>

                    <div class="plan-legend">
                        <?php
                        $legendClasses = ['blue-dot', 'green-dot', 'orange-dot', 'purple-dot'];
                        foreach ($planLabels as $index => $planLabel):
                        ?>
                            <div class="legend-row">
                                <div>
                                    <i class="<?= $legendClasses[$index % count($legendClasses)] ?>"></i>
                                    <span><?= htmlspecialchars($planLabel) ?></span>
                                </div>
                                <strong><?= indian_number($planValues[$index] ?? 0) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="section-card-footer">
                    <a class="card-link" href="<?= htmlspecialchars($platformBase) ?>/subscriptions/">
                        <i class="bi bi-file-earmark-bar-graph"></i>
                        View subscription report
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </article>

            <article class="section-card growth-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Business Growth</h2>
                    <span class="period-pill">Last 6 months <i class="bi bi-chevron-down"></i></span>
                </div>

                <div class="section-card-body line-chart-body">
                    <canvas id="growthChart"></canvas>
                </div>

                <div class="section-card-footer">
                    <a class="card-link" href="<?= htmlspecialchars($platformBase) ?>/reports/">
                        View detailed analytics
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </article>

            <article class="section-card activities-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Recent Activities</h2>
                </div>

                <div class="activities-list">
                    <?php if ($recentActivities): ?>
                        <?php
                        $activityIcons = [
                            ['bi-buildings-fill', 'green'],
                            ['bi-person-plus-fill', 'blue'],
                            ['bi-credit-card-fill', 'orange'],
                            ['bi-box-arrow-in-right', 'purple'],
                            ['bi-pencil-square', 'red'],
                        ];
                        foreach ($recentActivities as $index => $activity):
                            [$activityIcon, $activityColor] = $activityIcons[$index % count($activityIcons)];
                            $activityTitle = $activity['activity_type']
                                ?: ($activity['module'] ?: 'Platform activity');
                        ?>
                            <div class="activity-row">
                                <div class="activity-icon <?= $activityColor ?>">
                                    <i class="bi <?= $activityIcon ?>"></i>
                                </div>
                                <div class="activity-copy">
                                    <strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $activityTitle))) ?></strong>
                                    <span><?= htmlspecialchars($activity['description'] ?: 'Activity recorded') ?></span>
                                </div>
                                <time><?= !empty($activity['created_at']) ? date('h:i A', strtotime($activity['created_at'])) : '' ?></time>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="activity-row">
                            <div class="activity-icon green"><i class="bi bi-buildings-fill"></i></div>
                            <div class="activity-copy">
                                <strong>Platform ready</strong>
                                <span>Business management is ready to use</span>
                            </div>
                            <time><?= date('h:i A') ?></time>
                        </div>

                        <div class="activity-row">
                            <div class="activity-icon blue"><i class="bi bi-shield-check"></i></div>
                            <div class="activity-copy">
                                <strong>Super admin login</strong>
                                <span><?= htmlspecialchars($_SESSION['platform_admin_name'] ?? 'Super Admin') ?> logged in</span>
                            </div>
                            <time><?= date('h:i A') ?></time>
                        </div>

                        <div class="activity-row">
                            <div class="activity-icon orange"><i class="bi bi-database-check"></i></div>
                            <div class="activity-copy">
                                <strong>Database connected</strong>
                                <span>Platform database connection is active</span>
                            </div>
                            <time><?= date('h:i A') ?></time>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="section-card-footer">
                    <a class="card-link card-link-spread" href="<?= htmlspecialchars($platformBase) ?>/activity-logs/">
                        <span>View all activities</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </article>
        </section>

        <section class="dashboard-grid dashboard-grid-bottom">
            <article class="section-card recent-table-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Recent Businesses</h2>
                    <a class="btn-soft" href="<?= htmlspecialchars($platformBase) ?>/businesses/">View All</a>
                </div>

                <div class="table-wrap">
                    <table class="business-table">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Business Name</th>
                            <th>Owner</th>
                            <th>Plan</th>
                            <th>Expiry</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($recentBusinesses): ?>
                            <?php foreach ($recentBusinesses as $index => $business): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <div class="business-name-cell">
                                            <div class="table-avatar">
                                                <?= htmlspecialchars(strtoupper(substr($business['business_name'] ?: 'B', 0, 1))) ?>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($business['business_name'] ?: 'Unnamed Business') ?></strong>
                                                <span><?= htmlspecialchars($business['business_code'] ?: 'No business code') ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($business['owner_name'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($business['subscription_plan'] ?: 'Unassigned') ?></td>
                                    <td>
                                        <?= !empty($business['subscription_end_date'])
                                            ? date('d M Y', strtotime($business['subscription_end_date']))
                                            : '—' ?>
                                    </td>
                                    <td>
                                        <?php $isActive = ($business['status'] ?? '') === 'Active'; ?>
                                        <span class="badge-soft <?= $isActive ? 'badge-success' : 'badge-danger' ?>">
                                            <?= htmlspecialchars($business['status'] ?: 'Unknown') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-buildings"></i>
                                        No businesses have been created yet.
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="section-card-footer">
                    <a class="card-link" href="<?= htmlspecialchars($platformBase) ?>/businesses/">
                        View all businesses
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </article>

            <article class="section-card quick-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Quick Shortcuts</h2>
                </div>

                <div class="quick-grid">
                    <a href="<?= htmlspecialchars($platformBase) ?>/businesses/add.php" class="quick-item">
                        <span class="quick-icon blue"><i class="bi bi-building-add"></i></span>
                        <strong>Add Business</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/branches/add.php" class="quick-item">
                        <span class="quick-icon green"><i class="bi bi-diagram-3-fill"></i></span>
                        <strong>Add Branch</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/subscriptions/" class="quick-item">
                        <span class="quick-icon orange"><i class="bi bi-receipt-cutoff"></i></span>
                        <strong>Subscriptions</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/reports/" class="quick-item">
                        <span class="quick-icon purple"><i class="bi bi-bar-chart-line-fill"></i></span>
                        <strong>Reports</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/users/" class="quick-item">
                        <span class="quick-icon red"><i class="bi bi-people-fill"></i></span>
                        <strong>Users</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/activity-logs/" class="quick-item">
                        <span class="quick-icon cyan"><i class="bi bi-clock-history"></i></span>
                        <strong>Activity Logs</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/backup/" class="quick-item">
                        <span class="quick-icon teal"><i class="bi bi-cloud-arrow-up-fill"></i></span>
                        <strong>Backup</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/settings/" class="quick-item">
                        <span class="quick-icon slate"><i class="bi bi-gear-fill"></i></span>
                        <strong>Settings</strong>
                    </a>

                    <a href="<?= htmlspecialchars($platformBase) ?>/reports/" class="quick-item">
                        <span class="quick-icon brown"><i class="bi bi-file-earmark-text-fill"></i></span>
                        <strong>Audit Report</strong>
                    </a>
                </div>
            </article>

            <article class="section-card calendar-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Calendar</h2>
                </div>

                <div class="calendar-body">
                    <div class="calendar-toolbar">
                        <button type="button"><i class="bi bi-chevron-left"></i></button>
                        <strong><?= htmlspecialchars($calendarMonth) ?></strong>
                        <button type="button"><i class="bi bi-chevron-right"></i></button>
                    </div>

                    <div class="calendar-grid calendar-days">
                        <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName): ?>
                            <span><?= $dayName ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="calendar-grid calendar-dates">
                        <?php for ($blank = 0; $blank < $leadingBlankDays; $blank++): ?>
                            <span class="outside"></span>
                        <?php endfor; ?>

                        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                            <span class="<?= $day === (int)$today->format('j') ? 'today' : '' ?>"><?= $day ?></span>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="section-card-footer">
                    <a class="card-link" href="<?= htmlspecialchars($platformBase) ?>/reports/">
                        View full calendar
                    </a>
                </div>
            </article>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        const planCanvas = document.getElementById('planChart');
        const growthCanvas = document.getElementById('growthChart');

        if (planCanvas && window.Chart) {
            new Chart(planCanvas, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($planLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                    datasets: [{
                        data: <?= json_encode($planValues, JSON_NUMERIC_CHECK) ?>,
                        backgroundColor: ['#2f6df6', '#16b978', '#ffad1f', '#7a4df5'],
                        borderWidth: 0,
                        hoverOffset: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '67%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#10213d',
                            padding: 10,
                            displayColors: true
                        }
                    }
                }
            });
        }

        if (growthCanvas && window.Chart) {
            const growthContext = growthCanvas.getContext('2d');
            const growthGradient = growthContext.createLinearGradient(0, 0, 0, 245);
            growthGradient.addColorStop(0, 'rgba(23, 105, 246, .23)');
            growthGradient.addColorStop(1, 'rgba(23, 105, 246, 0)');

            new Chart(growthCanvas, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_values($growthLabels), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                    datasets: [{
                        data: <?= json_encode(array_values($growthValues), JSON_NUMERIC_CHECK) ?>,
                        borderColor: '#1769f6',
                        backgroundColor: growthGradient,
                        fill: true,
                        borderWidth: 2.2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#1769f6',
                        pointBorderWidth: 2,
                        tension: .38
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#10213d',
                            padding: 10,
                            callbacks: {
                                label: function (context) {
                                    return context.parsed.y + ' businesses';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: '#7f8ba0',
                                font: { size: 10 }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grace: '20%',
                            border: { display: false },
                            grid: {
                                color: '#edf1f7',
                                drawTicks: false
                            },
                            ticks: {
                                precision: 0,
                                color: '#7f8ba0',
                                padding: 8,
                                font: { size: 10 }
                            }
                        }
                    }
                }
            });
        }
    </script>

    <style>
        .welcome-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }

        .welcome-row h1 {
            margin: 0;
            color: var(--heading);
            font-size: 21px;
            font-weight: 750;
            letter-spacing: -.02em;
        }

        .welcome-row h1 span {
            font-size: 19px;
        }

        .welcome-row p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 12px;
        }

        .date-chip {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 10px 14px;
            color: #4d5e78;
            background: #fff;
            border: 1px solid #e2e8f1;
            border-radius: 9px;
            box-shadow: 0 5px 14px rgba(16, 33, 61, .04);
            white-space: nowrap;
            font-size: 11px;
            font-weight: 600;
        }

        .date-chip i {
            color: #566985;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 20px;
        }

        .stat-card {
            min-height: 122px;
            display: flex;
            align-items: center;
            gap: 17px;
            padding: 19px;
            background: #fff;
            border: 1px solid rgba(229, 234, 242, .9);
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .stat-icon {
            flex: 0 0 48px;
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .18), 0 9px 18px rgba(16, 33, 61, .11);
            font-size: 21px;
        }

        .stat-icon.blue,
        .quick-icon.blue {
            background: linear-gradient(145deg, #236ff7, #074fe0);
        }

        .stat-icon.green,
        .quick-icon.green {
            background: linear-gradient(145deg, #22c983, #08a760);
        }

        .stat-icon.orange,
        .quick-icon.orange {
            background: linear-gradient(145deg, #ffb62c, #f79009);
        }

        .stat-icon.purple,
        .quick-icon.purple {
            background: linear-gradient(145deg, #885df7, #6935e8);
        }

        .quick-icon.red {
            color: #f04438;
            background: #fff0ef;
        }

        .quick-icon.cyan {
            color: #0b8fb6;
            background: #e9faff;
        }

        .quick-icon.teal {
            color: #0f9d91;
            background: #e5fbf8;
        }

        .quick-icon.slate {
            color: #52647c;
            background: #eef2f7;
        }

        .quick-icon.brown {
            color: #a85e2b;
            background: #fff1e6;
        }

        .stat-copy {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .stat-copy > span {
            color: #62708a;
            font-size: 11px;
            font-weight: 500;
        }

        .stat-copy > strong {
            margin-top: 7px;
            color: var(--heading);
            font-size: 22px;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .stat-copy small {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 11px;
            font-size: 9px;
            font-weight: 550;
        }

        .stat-copy small.positive {
            color: #12a765;
        }

        .stat-copy small.neutral {
            color: var(--muted);
        }

        .dashboard-grid {
            display: grid;
            gap: 18px;
            margin-bottom: 20px;
        }

        .dashboard-grid-top {
            grid-template-columns: 1.05fr 1.28fr .95fr;
        }

        .dashboard-grid-bottom {
            grid-template-columns: 1.55fr .86fr .85fr;
        }

        .chart-card-body {
            min-height: 276px;
            display: grid;
            grid-template-columns: 1.1fr .95fr;
            align-items: center;
            gap: 16px;
        }

        .donut-wrap {
            position: relative;
            height: 208px;
        }

        .donut-center {
            position: absolute;
            inset: 50% auto auto 50%;
            display: flex;
            transform: translate(-50%, -50%);
            flex-direction: column;
            align-items: center;
            pointer-events: none;
        }

        .donut-center strong {
            color: var(--heading);
            font-size: 18px;
            font-weight: 800;
        }

        .donut-center span {
            margin-top: 3px;
            color: var(--muted);
            font-size: 9px;
        }

        .plan-legend {
            display: flex;
            flex-direction: column;
            gap: 17px;
        }

        .legend-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .legend-row > div {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #63718a;
            font-size: 10px;
        }

        .legend-row i {
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        .blue-dot {
            background: #2f6df6;
        }

        .green-dot {
            background: #16b978;
        }

        .orange-dot {
            background: #ffad1f;
        }

        .purple-dot {
            background: #7a4df5;
        }

        .legend-row strong {
            color: var(--heading);
            font-size: 11px;
        }

        .period-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 10px;
            color: #596a83;
            background: #fff;
            border: 1px solid #e1e7f0;
            border-radius: 8px;
            font-size: 9px;
            font-weight: 600;
        }

        .period-pill i {
            font-size: 8px;
        }

        .line-chart-body {
            height: 276px;
            padding-bottom: 14px;
        }

        .activities-list {
            min-height: 276px;
            padding: 8px 15px;
        }

        .activity-row {
            min-height: 52px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #edf1f6;
        }

        .activity-row:last-child {
            border-bottom: 0;
        }

        .activity-icon {
            flex: 0 0 30px;
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            font-size: 12px;
        }

        .activity-icon.green {
            background: #20bd76;
        }

        .activity-icon.blue {
            background: #4f8cf6;
        }

        .activity-icon.orange {
            background: #ffad1f;
        }

        .activity-icon.purple {
            background: #7a4df5;
        }

        .activity-icon.red {
            background: #f04460;
        }

        .activity-copy {
            min-width: 0;
            display: flex;
            flex: 1;
            flex-direction: column;
        }

        .activity-copy strong {
            overflow: hidden;
            color: #25334d;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 10px;
        }

        .activity-copy span {
            margin-top: 4px;
            overflow: hidden;
            color: var(--muted);
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 8px;
        }

        .activity-row time {
            flex: 0 0 auto;
            color: #7d8ba0;
            font-size: 8px;
        }

        .card-link-spread {
            justify-content: space-between;
        }

        .table-wrap {
            min-height: 281px;
            overflow-x: auto;
        }

        .business-table {
            width: 100%;
            border-collapse: collapse;
        }

        .business-table th,
        .business-table td {
            padding: 11px 12px;
            text-align: left;
            white-space: nowrap;
            border-bottom: 1px solid #edf1f6;
            font-size: 9px;
        }

        .business-table th {
            color: #66748c;
            background: #fbfcfe;
            font-weight: 700;
        }

        .business-table td {
            color: #506078;
        }

        .business-table tbody tr:hover {
            background: #fbfdff;
        }

        .business-name-cell {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .table-avatar {
            flex: 0 0 30px;
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            color: #1769f6;
            background: #eaf2ff;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
        }

        .business-name-cell > div:last-child {
            display: flex;
            flex-direction: column;
        }

        .business-name-cell strong {
            color: #23324c;
            font-size: 9px;
        }

        .business-name-cell span {
            margin-top: 3px;
            color: #8c98aa;
            font-size: 8px;
        }

        .quick-grid {
            min-height: 339px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            padding: 14px;
        }

        .quick-item {
            min-height: 92px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 9px 6px;
            color: var(--text);
            background: #fff;
            border: 1px solid #e7ebf2;
            border-radius: 9px;
            text-decoration: none;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .quick-item:hover {
            transform: translateY(-2px);
            border-color: #cfe0fb;
            box-shadow: 0 8px 18px rgba(16, 33, 61, .08);
        }

        .quick-icon {
            width: 35px;
            height: 35px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 9px;
            font-size: 16px;
        }

        .quick-item strong {
            margin-top: 8px;
            color: #536178;
            text-align: center;
            font-size: 8px;
            font-weight: 650;
        }

        .calendar-body {
            min-height: 339px;
            padding: 16px 15px 10px;
        }

        .calendar-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .calendar-toolbar button {
            width: 27px;
            height: 27px;
            display: grid;
            place-items: center;
            color: #536681;
            background: transparent;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            font-size: 10px;
        }

        .calendar-toolbar button:hover {
            color: var(--primary);
            background: #f1f6ff;
        }

        .calendar-toolbar strong {
            color: #26354d;
            font-size: 10px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
        }

        .calendar-days {
            margin-bottom: 7px;
        }

        .calendar-days span {
            color: #7f8ba0;
            font-size: 8px;
            font-weight: 600;
        }

        .calendar-dates {
            row-gap: 8px;
        }

        .calendar-dates span {
            width: 27px;
            height: 27px;
            display: grid;
            place-items: center;
            justify-self: center;
            color: #34445c;
            border-radius: 50%;
            font-size: 8px;
            font-weight: 550;
        }

        .calendar-dates span.today {
            color: #fff;
            background: var(--primary);
            box-shadow: 0 7px 14px rgba(23, 105, 246, .25);
        }

        .calendar-dates span.outside {
            color: #c1c8d3;
        }

        @media (max-width: 1280px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dashboard-grid-top,
            .dashboard-grid-bottom {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .activities-card,
            .calendar-card {
                grid-column: span 2;
            }

            .calendar-card {
                max-width: 100%;
            }
        }

        @media (max-width: 760px) {
            .welcome-row {
                align-items: stretch;
                flex-direction: column;
            }

            .date-chip {
                align-self: flex-start;
            }

            .stats-grid,
            .dashboard-grid-top,
            .dashboard-grid-bottom {
                grid-template-columns: 1fr;
            }

            .activities-card,
            .calendar-card {
                grid-column: auto;
            }

            .chart-card-body {
                grid-template-columns: 1fr;
            }

            .plan-legend {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
            }

            .quick-grid {
                min-height: auto;
            }
        }

        @media (max-width: 460px) {
            .stats-grid {
                gap: 12px;
            }

            .stat-card {
                min-height: 110px;
            }

            .quick-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .plan-legend {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <?php include "includes/platform-footer.php"; ?>
