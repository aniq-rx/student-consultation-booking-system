<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'lecturer';
$activePage = 'view_slots';
$pageTitle = 'View Slots';
// $pageSubtitle = 'View your scheduled slots with students';

if (!isset($_SESSION['staff_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

$staff_no = trim((string) ($_SESSION['staff_no'] ?? ''));

$query = "
    SELECT cs.*, course.course_code, course.course_name, cb.status
    FROM consultation_slot AS cs
    LeFT JOIN consultation_booking AS cb ON cs.slot_id = cb.slot_id
    LEFT JOIN course ON cs.course_id = course.course_id
    WHERE cs.staff_no = ?
    ORDER BY cs.slot_date ASC, cs.start_time ASC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 's', $staff_no);
mysqli_stmt_execute($stmt);
$slots = mysqli_stmt_get_result($stmt);

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Upcoming Consultations — Lecturer Portal</title>
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/slots.css" />
  <link rel="stylesheet" href="../css/consultations.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <article class="panel">
            <div class="panel-header">
            <h3>Open Consultation Slots</h3>
            <a href="requests.php" class="link-btn">Review requests</a>
            </div>
            <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr><th>No.</th><th>Course Code</th><th>Course Name</th><th>Date</th><th>Start Time</th><th>End Time</th><th>Available</th><th>Location / Platform</th><th>Type (F2F / Online)</th></tr>
                </thead>
                <tbody>
                <?php $list = 1;  while ($slot = mysqli_fetch_assoc($slots)): ?>
                  <?php $isAvailable = (int) $slot['is_available'] === 1; ?>
                    <tr>
                    <td><?= $list++ ?></td>
                    <td><?= htmlspecialchars($slot['course_code']) ?></td>
                    <td><?= htmlspecialchars($slot['course_name']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/y', strtotime($slot['slot_date']))) ?></td>
                    <td><?= htmlspecialchars(date('h:i a', strtotime($slot['start_time']))) ?></td>
                    <td><?= htmlspecialchars(date('h:i a', strtotime($slot['end_time']))) ?></td>
                    <td><span class="status-badge status-<?= $isAvailable ? 'available' : 'not-available' ?>"><?= $isAvailable ? 'Available' : 'Booked' ?></span></td>
                    <td>
                      <?php if ($slot['consultation_type'] === 'Online'): ?>
                        <?php if (!empty($slot['meeting_link'])): ?>
                          <a class="link-btn" href="<?= htmlspecialchars($slot['meeting_link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" style="text-decoration: underline;"><?= htmlspecialchars($slot['location'] ?? '') ?></a>
                        <?php endif; ?>
                      <?php else: ?>
                        <?= htmlspecialchars($slot['location'] ?? '') ?>
                      <?php endif; ?>
                    </td>
                    <td><span class="type-badge <?= $slot['consultation_type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($slot['consultation_type']) ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            </div>
        </article>
      </main>
    </div>
  </div>

  <script src="../js/ui.js"></script>
</body>
</html>