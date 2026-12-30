<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'student';
$activePage = 'consultations';
$pageTitle = 'My Consultations';
// $pageSubtitle = 'Monitor request statuses, join online meetings, or cancel bookings';

if (!isset($_SESSION['matric_no'])) {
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
                lecturer.full_name AS lecturer,
                course.course_code AS course_code,
                course.course_name AS course_name,
                course.course_group AS course_group,
                cs.slot_date AS request_date,
                TIME_FORMAT(cs.start_time, '%h:%i %p') AS start_time,
                TIME_FORMAT(cs.end_time, '%h:%i %p') AS end_time,
                cs.consultation_type AS type,
                cs.location,
                cs.meeting_link,
                cb.reason AS reason,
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
          <?php if (empty($requests)): ?>
            <div class="empty-state">
              <div class="empty-icon">📅</div>
              <h3>No <?= $statusFilter !== 'All' ? htmlspecialchars(strtolower($statusFilter)) : '' ?> consultations found</h3>
              <p>Your scheduled or past consultation requests under this filter will appear here.</p>
            </div>
          <?php else: ?>
            <?php foreach ($requests as $item): 
              $timestamp = strtotime($item['date']);
              $dayNum = date('d', $timestamp);
              $monthShort = strtoupper(date('M', $timestamp));
              $dayName = date('D', $timestamp);
              $statusSlug = strtolower($item['status']);

              // Determine stepper states based on current booking status
              $step1Class = 'is-done'; // Pending is always reached
              $line1Class = '';
              $step2Label = 'Approved';
              $step2Class = '';
              $line2Class = '';
              $step3Class = '';

              if ($item['status'] === 'Pending') {
                  $step1Class = 'is-current is-pending';
              } elseif ($item['status'] === 'Approved') {
                  $line1Class = 'is-done';
                  $step2Label = 'Approved';
                  $step2Class = 'is-current is-approved';
              } elseif ($item['status'] === 'Rejected') {
                  $line1Class = 'is-danger';
                  $step2Label = 'Rejected';
                  $step2Class = 'is-current is-danger';
                  $line2Class = 'is-dashed';
                  $step3Class = 'is-disabled';
              } elseif ($item['status'] === 'Cancelled') {
                  $line1Class = 'is-danger';
                  $step2Label = 'Cancelled';
                  $step2Class = 'is-current is-danger';
                  $line2Class = 'is-dashed';
                  $step3Class = 'is-disabled';
              } elseif ($item['status'] === 'Completed') {
                  $line1Class = 'is-done';
                  $step2Label = 'Approved';
                  $step2Class = 'is-done';
                  $line2Class = 'is-done';
                  $step3Class = 'is-current is-completed';
              }
            ?>
              <article class="consultation-card status-border-<?= $statusSlug ?>">
                <!-- Left: Visual Calendar Badge -->
                <div class="date-badge">
                  <span class="date-month"><?= $monthShort ?></span>
                  <span class="date-day"><?= $dayNum ?></span>
                  <span class="date-weekday"><?= $dayName ?></span>
                </div>

                <!-- Middle: Course, Lecturer, Time & Location -->
                <div class="consultation-main">
                  <div class="consultation-top-row">
                    <span class="course-code-pill"><?= htmlspecialchars($item['course_code']) ?></span>
                    <h3 class="consultation-topic"><?= htmlspecialchars($item['course_name'] . " (" . $item['course_group'] . ")") ?></h3>
                  </div>

                  <div class="consultation-details-grid">
                    <div class="detail-item">
                      <span class="detail-label">Lecturer</span>
                      <span class="detail-value"><?= htmlspecialchars($item['lecturer']) ?></span>
                    </div>
                    <div class="detail-item">
                      <span class="detail-label">Time</span>
                      <span class="detail-value">🕒 <?= htmlspecialchars($item['time']) ?></span>
                    </div>
                    <div class="detail-item">
                      <span class="detail-label"><?= $item['type'] === 'Online' ? 'Platform' : 'Location' ?></span>
                      <span class="detail-value">📍 <?= htmlspecialchars($item['location'] ?? 'Online') ?></span>
                    </div>
                  </div>

                  <?php if (!empty($item['reason'])): ?>
                    <div class="topic-note">
                      <strong>Reason:</strong> <?= htmlspecialchars($item['reason']) ?>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($item['remark'])): ?>
                    <div class="remark-box <?= $statusSlug === 'rejected' ? 'rejected' : '' ?>">
                      <strong>Lecturer Remark:</strong> <?= htmlspecialchars($item['remark']) ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Right: Status Badges & Interactive Actions -->
                <div class="consultation-side">
                  <div class="badge-group">
                    <div class="status-tracker-wrap">
                      <span class="status-badge status-<?= $statusSlug ?>" tabindex="0">
                        <span class="status-dot"></span><?= htmlspecialchars($item['status']) ?>
                      </span>

                      <!-- Hover Popover Timeline -->
                      <div class="status-popover" role="tooltip">
                        <div class="tracker-title">Booking Progress</div>
                        <div class="tracker-flow">
                          <!-- Step 1: Pending -->
                          <div class="tracker-step <?= $step1Class ?>">
                            <span class="tracker-node"></span>
                            <span class="tracker-label">Pending</span>
                          </div>

                          <!-- Line 1 -->
                          <div class="tracker-line <?= $line1Class ?>"></div>

                          <!-- Step 2: Approved / Rejected / Cancelled -->
                          <div class="tracker-step <?= $step2Class ?>">
                            <span class="tracker-node"></span>
                            <span class="tracker-label"><?= htmlspecialchars($step2Label) ?></span>
                          </div>

                          <!-- Line 2 -->
                          <div class="tracker-line <?= $line2Class ?>"></div>

                          <!-- Step 3: Completed -->
                          <div class="tracker-step <?= $step3Class ?>">
                            <span class="tracker-node"></span>
                            <span class="tracker-label">Completed</span>
                          </div>
                        </div>
                      </div>
                    </div>

                    <span class="type-badge <?= $item['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>">
                      <?= $item['type'] === 'Online' ? '💻 Online' : '🏫 Face-to-Face' ?>
                    </span>
                  </div>

                  <div class="consultation-actions">
                    <?php if ($item['status'] === 'Approved' && $item['type'] === 'Online' && !empty($item['meeting_link'])): ?>
                      <a href="<?= htmlspecialchars($item['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                        Join Meeting ↗
                      </a>
                    <?php endif; ?>
                    <?php if (in_array($item['status'], ['Pending', 'Approved'], true)): ?>
                      <button type="button" class="btn btn-danger-outline btn-sm"
                        data-open-cancel
                        data-request-id="<?= (int) $item['booking_id'] ?>"
                        data-summary="<?= htmlspecialchars(date('d/m/Y', strtotime($item['date'])) . ' (' . $item['time'] . ') with ' . $item['lecturer']) ?>">
                        Cancel Booking
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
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
        <div class="form-group">
          <label for="cancellation_reason">Reason for Lecturer<span class="required">*</span></label>
          <textarea id="cancellation_reason" name="reason" rows="3" placeholder="Tell why you cancel this booking."
            <?php foreach ($requests as $item): ?><?php if (in_array($item['status'], ['Approved'], true)): ?> required <?php endif; ?><?php endforeach; ?>></textarea>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" data-close-modal="cancelModal">Keep Booking</button>
          <button type="submit" class="btn btn-danger">Yes, Cancel Booking</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="../js/ui.js"></script>
  <script>
    <?php if ($flashSuccess !== ''): ?>
    Swal.fire({
      icon: 'success',
      title: 'Success!',
      text: <?= json_encode($flashSuccess, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
      showConfirmButton: false,
      confirmButtonColor: '#2563eb',
      timer: 1500,
      timerProgressBar: true
    });
    <?php elseif ($flashError !== ''): ?>
    Swal.fire({
      icon: 'error',
      title: 'Oops! Something went wrong',
      text: <?= json_encode($flashError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
      showConfirmButton: false,
      confirmButtonColor: '#dc2626'
    });
    <?php endif; ?>
  </script>
</body>
</html>