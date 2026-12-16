<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$months = (int) ($_GET['months'] ?? 6);
if (!in_array($months, [6, 12], true)) {
    $months = 6;
}

$periodStart = new DateTimeImmutable('first day of this month');
$periodStart = $periodStart->modify('-' . ($months - 1) . ' months');
$periodEnd = $periodStart->modify('+' . $months . ' months');
$startDate = $periodStart->format('Y-m-d');
$endDate = $periodEnd->format('Y-m-d');

$monthlySql = "SELECT DATE_FORMAT(booked_at, '%Y-%m') AS month_key, COUNT(*) AS total
               FROM consultation_booking
               WHERE booked_at >= ? AND booked_at < ?
               GROUP BY month_key
               ORDER BY month_key";
$monthlyStmt = $conn->prepare($monthlySql);
$monthlyStmt->bind_param('ss', $startDate, $endDate);
$monthlyStmt->execute();
$monthlyResult = $monthlyStmt->get_result();
$monthlyCounts = [];
while ($row = $monthlyResult->fetch_assoc()) {
    $monthlyCounts[$row['month_key']] = (int) $row['total'];
}
$monthlyStmt->close();

$monthlyBookings = [];
$maxMonthlyBookings = 0;
for ($month = $periodStart; $month < $periodEnd; $month = $month->modify('+1 month')) {
    $key = $month->format('Y-m');
    $count = $monthlyCounts[$key] ?? 0;
    $monthlyBookings[] = [
        'label' => $month->format('M'),
        'count' => $count,
        'height' => 0
    ];
    $maxMonthlyBookings = max($maxMonthlyBookings, $count);
}
foreach ($monthlyBookings as &$monthData) {
    $monthData['height'] = $maxMonthlyBookings > 0
        ? (int) round(($monthData['count'] / $maxMonthlyBookings) * 100)
        : 0;
}
unset($monthData);

$summaryStmt = $conn->prepare(
    "SELECT COUNT(*) AS total,
            COUNT(DISTINCT matric_no) AS students,
            SUM(status = 'Pending') AS pending,
            SUM(status = 'Approved') AS approved,
            SUM(status = 'Rejected') AS rejected
     FROM consultation_booking
     WHERE booked_at >= ? AND booked_at < ?"
);
$summaryStmt->bind_param('ss', $startDate, $endDate);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();
$summaryStmt->close();

$totalBookings = (int) ($summary['total'] ?? 0);
$decidedBookings = (int) ($summary['approved'] ?? 0) + (int) ($summary['rejected'] ?? 0);
$approvalRate = $decidedBookings > 0
    ? (int) round(((int) $summary['approved'] / $decidedBookings) * 100)
    : 0;

$statusLabels = ['Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'];
$statusStmt = $conn->prepare(
    'SELECT status, COUNT(*) AS total
     FROM consultation_booking
     WHERE booked_at >= ? AND booked_at < ?
     GROUP BY status'
);
$statusStmt->bind_param('ss', $startDate, $endDate);
$statusStmt->execute();
$statusResult = $statusStmt->get_result();
$statusCounts = [];
while ($row = $statusResult->fetch_assoc()) {
    $statusCounts[$row['status']] = (int) $row['total'];
}
$statusStmt->close();

$statusBreakdown = [];
foreach ($statusLabels as $label) {
    $count = $statusCounts[$label] ?? 0;
    $statusBreakdown[] = [
        'label' => $label,
        'count' => $count,
        'percent' => $totalBookings > 0 ? (int) round(($count / $totalBookings) * 100) : 0
    ];
}

$courseStmt = $conn->prepare(
    "SELECT c.course_code, c.course_name, c.course_group, COUNT(*) AS total
     FROM consultation_booking cb
     JOIN consultation_slot cs ON cs.slot_id = cb.slot_id
     JOIN course c ON c.course_id = cs.course_id
     WHERE cb.booked_at >= ? AND cb.booked_at < ?
     GROUP BY c.course_id, c.course_code, c.course_name, c.course_group
     ORDER BY total DESC, c.course_code ASC
     LIMIT 6"
);
$courseStmt->bind_param('ss', $startDate, $endDate);
$courseStmt->execute();
$courseResult = $courseStmt->get_result();
$courses = [];
$maxCourseBookings = 0;
while ($row = $courseResult->fetch_assoc()) {
    $row['total'] = (int) $row['total'];
    $maxCourseBookings = max($maxCourseBookings, $row['total']);
    $courses[] = $row;
}
$courseStmt->close();
foreach ($courses as &$course) {
    $course['percent'] = $maxCourseBookings > 0
        ? (int) round(($course['total'] / $maxCourseBookings) * 100)
        : 0;
}
unset($course);

if (($_GET['export'] ?? '') === 'csv') {
    $safeCsvCell = static function ($value): string {
        $value = (string) $value;
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }
        return $value;
    };

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="consultation-analytics-' . $months . '-months.csv"');
    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Unable to create analytics CSV export.');
    }

    fputcsv($output, ['Consultation Analytics', $periodStart->format('M Y') . ' - ' . $periodEnd->modify('-1 month')->format('M Y')]);
    fputcsv($output, []);
    fputcsv($output, ['Monthly booking requests']);
    fputcsv($output, ['Month', 'Requests']);
    foreach ($monthlyBookings as $monthData) {
        fputcsv($output, [$monthData['label'], $monthData['count']]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Most requested courses']);
    fputcsv($output, ['Course code', 'Course name', 'Group', 'Requests']);
    foreach ($courses as $course) {
        fputcsv($output, [
            $safeCsvCell($course['course_code']),
            $safeCsvCell($course['course_name']),
            $safeCsvCell($course['course_group']),
            $course['total']
        ]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Consultation status breakdown']);
    fputcsv($output, ['Status', 'Bookings']);
    foreach ($statusBreakdown as $status) {
        fputcsv($output, [$status['label'], $status['count']]);
    }
    fclose($output);
    exit;
}

$basePath = '../';
$role = 'admin';
$activePage = 'analytics';
$pageTitle = 'Consultation Analytics';
$pageSubtitle = 'Explore booking trends, course demand, and request outcomes';
$currentUser = [
    'name' => $_SESSION['user_name'] ?? 'System Administrator',
    'initials' => 'AD',
    'id_label' => 'Admin ID: ' . ($_SESSION['user_code'] ?? 'ADM001')
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Consultation Analytics — Admin Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/admin.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <section class="analytics-intro">
          <div>
            <h2>Consultation Analytics</h2>
            <p>Booking demand, course interest, and request outcomes for <?= $months ?> months.</p>
          </div>
          <form action="analytics.php" method="GET" class="analytics-controls">
            <label for="months">Reporting period</label>
            <select id="months" name="months">
              <option value="6" <?= $months === 6 ? 'selected' : '' ?>>Last 6 months</option>
              <option value="12" <?= $months === 12 ? 'selected' : '' ?>>Last 12 months</option>
            </select>
            <button type="submit" class="btn btn-primary">Apply</button>
            <a class="btn btn-ghost" href="analytics.php?months=<?= $months ?>&amp;export=csv">Export CSV</a>
          </form>
        </section>

        <section class="analytics-kpis" aria-label="Booking summary">
          <article class="analytics-kpi">
            <span class="kpi-label">Booking requests</span>
            <strong><?= $totalBookings ?></strong>
            <span class="text-muted">In selected period</span>
          </article>
          <article class="analytics-kpi">
            <span class="kpi-label">Students requesting</span>
            <strong><?= (int) ($summary['students'] ?? 0) ?></strong>
            <span class="text-muted">Unique students</span>
          </article>
          <article class="analytics-kpi">
            <span class="kpi-label">Awaiting decision</span>
            <strong><?= (int) ($summary['pending'] ?? 0) ?></strong>
            <span class="text-muted">Pending requests</span>
          </article>
          <article class="analytics-kpi">
            <span class="kpi-label">Approval rate</span>
            <strong><?= $approvalRate ?>%</strong>
            <span class="text-muted">Of approved and rejected requests</span>
          </article>
        </section>

        <section class="analytics-grid">
          <article class="panel analytics-panel">
            <div class="panel-header">
              <div>
                <h3>Monthly Booking Requests</h3>
                <p class="analytics-caption">Requests grouped by the date they were submitted</p>
              </div>
            </div>
            <?php if ($totalBookings > 0): ?>
              <div class="monthly-chart" role="img" aria-label="Monthly booking requests bar chart"
                   style="grid-template-columns: repeat(<?= $months ?>, minmax(0, 1fr));">
                <?php foreach ($monthlyBookings as $monthData): ?>
                  <div class="monthly-column" aria-label="<?= htmlspecialchars($monthData['label']) ?>: <?= $monthData['count'] ?> requests">
                    <span class="monthly-value"><?= $monthData['count'] ?></span>
                    <div class="monthly-track">
                      <span class="monthly-bar" style="height: <?= $monthData['height'] ?>%;"></span>
                    </div>
                    <span class="monthly-label"><?= htmlspecialchars($monthData['label']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="chart-axis-caption">Month</div>
            <?php else: ?>
              <p class="analytics-empty">No booking requests have been recorded in this period.</p>
            <?php endif; ?>
          </article>

          <article class="panel analytics-panel">
            <div class="panel-header">
              <div>
                <h3>Most Requested Courses</h3>
                <p class="analytics-caption">Top courses by booking requests</p>
              </div>
            </div>
            <?php if ($courses): ?>
              <div class="course-chart">
                <?php foreach ($courses as $course): ?>
                  <div class="course-row">
                    <div class="course-row-head">
                      <span>
                        <strong><?= htmlspecialchars($course['course_code']) ?></strong>
                        <span class="course-group">Group <?= htmlspecialchars($course['course_group']) ?></span>
                        <span class="course-name"><?= htmlspecialchars($course['course_name']) ?></span>
                      </span>
                      <strong><?= $course['total'] ?></strong>
                    </div>
                    <div class="course-track" aria-hidden="true">
                      <span style="width: <?= $course['percent'] ?>%;"></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="analytics-empty">Course demand will appear once booking requests are submitted.</p>
            <?php endif; ?>
          </article>

          <article class="panel analytics-panel analytics-status-panel">
            <div class="panel-header">
              <div>
                <h3>Consultation Status Breakdown</h3>
                <p class="analytics-caption">How requests in this period were handled</p>
              </div>
              <a href="consultations.php" class="link-btn">View records &rarr;</a>
            </div>
            <?php if ($totalBookings > 0): ?>
              <div class="breakdown-list">
                <?php foreach ($statusBreakdown as $row): ?>
                  <div class="breakdown-item">
                    <div class="breakdown-head">
                      <span class="status-badge status-<?= strtolower($row['label']) ?>"><?= htmlspecialchars($row['label']) ?></span>
                      <strong><?= $row['count'] ?> <span class="text-muted">(<?= $row['percent'] ?>%)</span></strong>
                    </div>
                    <div class="progress-track">
                      <div class="progress-fill status-bar-<?= strtolower($row['label']) ?>" style="width: <?= $row['percent'] ?>%;"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="analytics-empty">Status statistics will appear once booking requests are submitted.</p>
            <?php endif; ?>
          </article>
        </section>
      </main>
    </div>
  </div>
  <script src="../js/ui.js"></script>
</body>
</html>
