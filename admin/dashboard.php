<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$basePath = '../';
$role = 'admin';
$activePage = 'dashboard';
$pageTitle = 'Admin System Overview';
// $pageSubtitle = 'Monitor university users, consultation activity, and booking status breakdown';
$topbarCta = ['label' => '+ Add User', 'href' => 'users.php'];

$currentUser = [
    'name' => $_SESSION['user_name'] ?? 'System Administrator',
    'initials' => 'AD',
    'id_label' => 'Admin ID: ' . ($_SESSION['user_code'] ?? 'ADM001')
];

$countQueries = [
    'total_students' => "SELECT COUNT(*) AS count FROM student",
    'total_lecturers' => "SELECT COUNT(*) AS count FROM lecturer",
    'active_slots' => "SELECT COUNT(*) AS count FROM consultation_slot WHERE is_available = 1",
    'total_bookings' => "SELECT COUNT(*) AS count FROM consultation_booking"
];
$stats = [];
foreach ($countQueries as $key => $sql) {
    $row = $conn->query($sql)->fetch_assoc();
    $stats[$key] = (int) ($row['count'] ?? 0);
}

$statusBreakdown = [];
$statusConfig = [
    'Approved' => 'bar-success',
    'Pending' => 'bar-warning',
    'Completed' => 'bar-info',
    'Rejected' => 'bar-danger'
];
foreach ($statusConfig as $label => $class) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM consultation_booking WHERE status = ?");
    $stmt->bind_param('s', $label);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['count'] ?? 0);
    $stmt->close();
    $percent = $stats['total_bookings'] > 0 ? (int) round(($count / $stats['total_bookings']) * 100) : 0;
    $statusBreakdown[] = ['label' => $label, 'count' => $count, 'percent' => $percent, 'class' => $class];
}

$activitySql = "SELECT cb.booking_id, cb.status, cb.booked_at, s.full_name AS student_name,
                       l.full_name AS lecturer_name, c.course_code
                FROM consultation_booking cb
                JOIN student s ON cb.matric_no = s.matric_no
                JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
                JOIN lecturer l ON cs.staff_no = l.staff_no
                JOIN course c ON cs.course_id = c.course_id
                ORDER BY cb.booked_at DESC
                LIMIT 5";
$recentActivity = [];
$activityResult = $conn->query($activitySql);
if ($activityResult) {
    while ($row = $activityResult->fetch_assoc()) {
        $recentActivity[] = [
            'actor' => $row['student_name'] . ' (Student)',
            'action' => "Requested {$row['course_code']} with {$row['lecturer_name']} — {$row['status']}",
            'time' => date('M d, Y H:i', strtotime($row['booked_at']))
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard — ConsultBook</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/dashboard.css" />
  <link rel="stylesheet" href="../css/admin.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <div class="welcome-banner banner-admin">
          <div>
            <span class="banner-tag">STIWK2014 • Administrator Control Center</span>
            <h2>System Administration Dashboard</h2>
            <p>Manage student and lecturer accounts, audit consultation bookings, and monitor overall system utilization.</p>
          </div>
          <div class="banner-actions">
            <a href="analytics.php" class="btn btn-light">View Analytics</a>
            <a href="users.php" class="btn btn-light">Manage Users</a>
            <a href="consultations.php" class="btn btn-outline-light">Audit All Bookings</a>
          </div>
        </div>

        <div class="kpi-grid">
          <article class="kpi-card">
            <span class="kpi-label">Registered Students</span>
            <strong class="kpi-value"><?= (int) $stats['total_students'] ?></strong>
            <span class="kpi-foot text-primary">Active accounts</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Registered Lecturers</span>
            <strong class="kpi-value"><?= (int) $stats['total_lecturers'] ?></strong>
            <span class="kpi-foot text-success">Across 4 departments</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Open Slots</span>
            <strong class="kpi-value"><?= (int) $stats['active_slots'] ?></strong>
            <span class="kpi-foot text-warning">Available this week</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Total Bookings</span>
            <strong class="kpi-value"><?= (int) $stats['total_bookings'] ?></strong>
            <span class="kpi-foot text-muted">Semester A261</span>
          </article>
        </div>

        <div class="dashboard-grid">
          <!-- Booking Status Breakdown -->
          <article class="panel">
            <div class="panel-header">
              <h3>Consultation Status Breakdown</h3>
              <a href="consultations.php" class="link-btn">View records →</a>
            </div>
            <div class="breakdown-list">
              <?php foreach ($statusBreakdown as $row): ?>
                <div class="breakdown-item">
                  <div class="breakdown-head">
                    <span><?= htmlspecialchars($row['label']) ?></span>
                    <strong><?= (int) $row['count'] ?> (<?= (int) $row['percent'] ?>%)</strong>
                  </div>
                  <div class="progress-track">
                    <div class="progress-fill <?= $row['class'] ?>" style="width: <?= (int) $row['percent'] ?>%;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </article>

          <!-- Recent System Activity -->
          <article class="panel">
            <div class="panel-header">
              <h3>Recent System Activity</h3>
            </div>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr><th>User</th><th>Activity</th><th>Time</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($recentActivity as $act): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($act['actor']) ?></strong></td>
                      <td><?= htmlspecialchars($act['action']) ?></td>
                      <td class="text-muted"><?= htmlspecialchars($act['time']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </article>
        </div>
      </main>
    </div>
  </div>
  <script src="../js/ui.js"></script>
</body>
</html>
