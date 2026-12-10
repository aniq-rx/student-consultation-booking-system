<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'student';
$activePage = 'consultations';
$pageTitle = 'My Consultations';
// $pageSubtitle = 'Monitor request statuses, join online meetings, or cancel bookings';

if(!isset($_SESSION['matric_no'])) {
        echo "<script>
            alert('You must be logged in first');
            window.location.href='../index.php';
        </script>";
    exit();
    }

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// 1. Validate the status filter from URL (default to 'All')
$tabs = ['All', 'Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'];
$statusFilter = $_GET['status'] ?? 'All';
if (!in_array($statusFilter, $tabs, true)) {
    $statusFilter = 'All';
}

$requests = [];
$matric_no = $_SESSION['matric_no'] ?? '';

if ($matric_no === '') {
    $flashError = 'Unable to identify the logged-in student.';
} else {
    $sql = "SELECT 
                cb.booking_id AS booking_id,
                CONCAT(lecturer.full_name, ' (', lecturer.staff_no, ')') AS lecturer, -- Display lecturer name with staff number
                course.course_code AS course,
                cs.slot_date AS request_date,
                TIME_FORMAT(cs.start_time, '%h:%i %p') AS start_time,
                TIME_FORMAT(cs.end_time, '%h:%i %p') AS end_time,
                cs.consultation_type AS type,
                cs.location,
                cs.meeting_link,
                cb.reason AS topic,
                cb.status,
                cb.lecturer_remarks AS remark
            FROM consultation_booking cb
            INNER JOIN student ON student.matric_no = cb.matric_no
            INNER JOIN consultation_slot cs ON cs.slot_id = cb.slot_id
            INNER JOIN lecturer ON lecturer.staff_no = cs.staff_no
            INNER JOIN course ON course.course_id = cs.course_id
            INNER JOIN enrollment e ON e.course_id = course.course_id AND e.matric_no = student.matric_no
            WHERE student.matric_no = ?
            ORDER BY cs.slot_date DESC, cs.start_time DESC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('s', $matric_no);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $row['date'] = $row['request_date'];
                $row['time'] = $row['start_time'] . ' - ' . $row['end_time'];
                if ($statusFilter === 'All' || $row['status'] === $statusFilter) {
                    $requests[] = $row;
                }
            }
        } else {
            $flashError = 'Unable to load booking requests.';
        }
        $stmt->close();
    } else {
        $flashError = 'Unable to load booking requests.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Consultations — Student Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/consultations.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($flashSuccess !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError !== ''): ?><div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

        <div class="tabs-bar">
          <?php foreach ($tabs as $tab): ?>
            <a href="consultations.php?status=<?= urlencode($tab) ?>" class="tab-btn <?= $statusFilter === $tab ? 'active' : '' ?>"><?= htmlspecialchars($tab) ?></a>
          <?php endforeach; ?>
        </div>

        <div class="consultations-list">
          <?php foreach ($requests as $item): ?>
            <article class="consultation-card">
              <div class="consultation-main">
                <div class="consultation-header">
                  <span class="consultation-topic"><?= htmlspecialchars($item['topic']) ?></span>
                  <span class="status-badge status-<?= strtolower($item['status']) ?>"><?= htmlspecialchars($item['status']) ?></span>
                  <span class="type-badge <?= $item['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($item['type']) ?></span>
                </div>
                <div class="consultation-meta"><strong><?= htmlspecialchars($item['lecturer']) ?></strong> (<?= htmlspecialchars($item['course']) ?>) • <?= htmlspecialchars($item['date']) ?> • <?= htmlspecialchars($item['time']) ?></div>
                <div class="consultation-meta"><?= $item['type'] === 'Online' ? 'Platform' : 'Location' ?>: <strong><?= htmlspecialchars($item['location'] ?? 'N/A') ?></strong></div>
                <?php if (!empty($item['remark'])): ?>
                  <div class="remark-box <?= $item['status'] === 'Rejected' ? 'rejected' : '' ?>"><strong>Lecturer Remark:</strong> <?= htmlspecialchars($item['remark']) ?></div>
                <?php endif; ?>
              </div>
              <div class="consultation-actions">
                <?php if ($item['status'] === 'Approved' && $item['type'] === 'Online' && !empty($item['meeting_link'])): ?>
                  <a href="<?= htmlspecialchars($item['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Join Meeting</a>
                <?php endif; ?>
                <?php if (in_array($item['status'], ['Pending', 'Approved'], true)): ?>
                  <button type="button" class="btn btn-ghost btn-sm"
                    data-open-cancel
                    data-request-id="<?= (int) $item['booking_id'] ?>"
                    data-summary="<?= htmlspecialchars($item['date'] . ' (' . $item['time'] . ') with ' . $item['lecturer']) ?>">
                    Cancel Booking
                  </button>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </main>
    </div>
  </div>

  <div id="cancelModal" class="modal-backdrop hidden" role="dialog" aria-modal="true">
    <div class="modal-card modal-sm">
      <div class="modal-header">
        <h3>Cancel Consultation?</h3>
        <button type="button" class="icon-btn" data-close-modal="cancelModal">✕</button>
      </div>
      <p id="cancelModalMessage" class="modal-body-text"></p>
      <form action="../actions/student_cancel_booking.php" method="POST">
        <input type="hidden" id="cancelRequestId" name="request_id" value="" />
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" data-close-modal="cancelModal">Keep Booking</button>
          <button type="submit" class="btn btn-danger">Yes, Cancel Booking</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../js/ui.js"></script>
</body>
</html>
