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
    LEFT JOIN consultation_booking AS cb ON cs.slot_id = cb.slot_id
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
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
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
            <?php if(empty($slots) || mysqli_num_rows($slots) === 0): ?>
                <p class="no-data">No open consultation slots found.</p>
            <?php else: ?>
            <table class="data-table">
                <thead>
                <tr><th>No.</th><th>Course Code</th><th>Course Name</th><th>Date</th><th>Start Time</th><th>End Time</th><th>Location / Platform</th><th>Status</th><th>Available</th><th>Type (F2F / Online)</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php $list = 1;  while ($slot = mysqli_fetch_assoc($slots)): ?>
                  <?php $isAvailable = (int) $slot['is_available'] === 1; ?>
                    <tr>
                    <td><?= $list++ ?></td>
                    <td><?= htmlspecialchars($slot['course_code']) ?></td>
                    <td><?= htmlspecialchars($slot['course_name']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/y', strtotime($slot['slot_date']))) ?></td>
                    <td><?= htmlspecialchars(date('h:i A', strtotime($slot['start_time']))) ?></td>
                    <td><?= htmlspecialchars(date('h:i A', strtotime($slot['end_time']))) ?></td>
                    <td>
                      <?php if ($slot['consultation_type'] === 'Online'): ?>
                        <?php if (!empty($slot['meeting_link'])): ?>
                          <a class="link-btn" href="<?= htmlspecialchars($slot['meeting_link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" style="text-decoration: underline;"><?= htmlspecialchars($slot['location'] ?? '') ?></a>
                        <?php endif; ?>
                      <?php else: ?>
                        <?= htmlspecialchars($slot['location'] ?? '') ?>
                      <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($slot['status'])): ?>
                          <span class="status-badge status-<?= htmlspecialchars(strtolower((string) $slot['status']), ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($slot['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                          <span class="text-muted">No booking</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="status-badge status-<?= $isAvailable ? 'available' : 'not-available' ?>"><?= $isAvailable ? 'Available' : 'Booked' ?></span></td>
                    <td><span class="type-badge <?= $slot['consultation_type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($slot['consultation_type']) ?></span></td>
                    <td>
                      <?php if ($isAvailable): ?>
                        <!-- <a href="edit_slot.php?slot_id=<?= urlencode($slot['slot_id']) ?>" class="link-btn">Edit</a>
                        <a href="delete_slot.php?slot_id=<?= urlencode($slot['slot_id']) ?>" class="link-btn link-btn-danger" onclick="return confirm('Are you sure you want to delete this slot?');">Delete</a> -->
                        <?php else: ?>
                        <span class="text-muted">N/A</span>
                      <?php endif; ?>
                    </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            </div>
          <?php endif; ?>
        </article>
      </main>
    </div>
  </div>

  <script src="../js/ui.js"></script>
</body>
</html>