<?php
session_start();
  require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'lecturer';
$activePage = 'requests';
$pageTitle = 'Student Booking Requests';
// $pageSubtitle = 'Approve or reject incoming requests and mark approved sessions as completed';

if(!isset($_SESSION['staff_no'])) {
        echo "<script>
            alert('You must be logged in first');
            window.location.href='../index.php';
        </script>";
    exit();
    }
    
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$statusFilter = $_GET['status'] ?? 'All';
$tabs = ['All', 'Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'];

$requests = [];
$staffNo = $_SESSION['staff_no'] ?? '';
if ($staffNo === '') {
  $flashError = 'Unable to identify the logged-in lecturer.';
} else {
    $sql = "SELECT cb.booking_id AS booking_id,
       CONCAT(student.full_name, ' (', student.matric_no, ')') AS student,
       course.course_code AS  course_code,
       course.course_name AS course_name,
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
     WHERE lecturer.staff_no = ?
      ORDER BY cs.slot_date DESC, cs.start_time DESC";

  $stmt = $conn->prepare($sql);
  if ($stmt) {
    $stmt->bind_param('s', $staffNo);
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
  <title>Booking Requests — Lecturer Portal</title>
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
            <a href="requests.php?status=<?= urlencode($tab) ?>" class="tab-btn <?= $statusFilter === $tab ? 'active' : '' ?>"><?= htmlspecialchars($tab) ?></a>
          <?php endforeach; ?>
        </div>

        <div class="consultations-list">
          <?php if (empty($requests)): ?>
            <div class="empty-state">
              <div class="empty-icon">📥</div>
              <h3>No <?= $statusFilter !== 'All' ? htmlspecialchars(strtolower($statusFilter)) : '' ?> booking requests</h3>
              <p>Student consultation requests matching this filter will appear here.</p>
            </div>
          <?php else: ?>
            <?php foreach ($requests as $req): 
              $timestamp = strtotime($req['date']);
              $dayNum = date('d', $timestamp);
              $monthShort = strtoupper(date('M', $timestamp));
              $dayName = date('D', $timestamp);
              $statusSlug = strtolower($req['status']);
            ?>
              <article class="consultation-card status-border-<?= $statusSlug ?>">
                <!-- Left: Visual Calendar Badge -->
                <div class="date-badge">
                  <span class="date-month"><?= $monthShort ?></span>
                  <span class="date-day"><?= $dayNum ?></span>
                  <span class="date-weekday"><?= $dayName ?></span>
                </div>

                <!-- Middle: Course, Reason, Student, Time & Location -->
                <div class="consultation-main">
                  <div class="consultation-top-row">
                    <span class="course-code-pill"><?= htmlspecialchars($req['course_code']) ?></span>
                    <h3 class="consultation-topic"><?= htmlspecialchars($req['course_name']) ?></h3>
                  </div>

                  <div class="consultation-details-grid">
                    <div class="detail-item">
                      <span class="detail-label">Student</span>
                      <span class="detail-value">🎓 <?= htmlspecialchars($req['student']) ?></span>
                    </div>
                    <div class="detail-item">
                      <span class="detail-label">Time</span>
                      <span class="detail-value">🕒 <?= htmlspecialchars($req['time']) ?></span>
                    </div>
                    <div class="detail-item">
                      <span class="detail-label"><?= $req['type'] === 'Online' ? 'Platform' : 'Location' ?></span>
                      <span class="detail-value">📍 <?= htmlspecialchars($req['location'] ?? 'N/A') ?></span>
                    </div>
                  </div>

                  <?php if (!empty($req['reason'])): ?>
                    <div class="topic-note">
                      <strong>Reason:</strong> <?= htmlspecialchars($req['reason']) ?>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($req['remark'])): ?>
                    <div class="remark-box <?= $statusSlug === 'rejected' ? 'rejected' : '' ?>">
                      <strong>Your Remark:</strong> <?= htmlspecialchars($req['remark']) ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Right: Status Badges & Lecturer Action Buttons -->
                <div class="consultation-side">
                  <div class="badge-group">
                    <span class="status-badge status-<?= $statusSlug ?>">
                      <span class="status-dot"></span><?= htmlspecialchars($req['status']) ?>
                    </span>
                    <span class="type-badge <?= $req['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>">
                      <?= $req['type'] === 'Online' ? '💻 Online' : '🏫 Face-to-Face' ?>
                    </span>
                  </div>

                  <div class="consultation-actions">
                    <?php if ($req['status'] === 'Pending'): ?>
                      <button type="button" class="btn btn-primary btn-sm"
                        data-open-approve
                        data-request-id="<?= (int) $req['booking_id'] ?>"
                        data-student="<?= htmlspecialchars($req['student']) ?>">
                        Approve
                      </button>
                      <button type="button" class="btn btn-danger btn-sm"
                        data-open-reject
                        data-request-id="<?= (int) $req['booking_id'] ?>"
                        data-student="<?= htmlspecialchars($req['student']) ?>">
                        Reject
                      </button>
                    <?php elseif ($req['status'] === 'Approved'): ?>
                      <?php if ($req['type'] === 'Online' && !empty($req['meeting_link'])): ?>
                        <a href="<?= htmlspecialchars($req['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">
                          Join ↗
                        </a>
                      <?php endif; ?>
                      <form class="mark-completed-form" action="../actions/lecturer_update_request.php" method="POST">
                        <input type="hidden" name="booking_id" value="<?= (int) $req['booking_id'] ?>" />
                        <input type="hidden" name="new_status" value="Completed" />
                        <button type="submit" class="btn btn-primary btn-sm">Mark Completed</button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted" style="font-size: 0.82rem;">No further action</span>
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

  <!-- Approve Request Modal with Remark -->
  <div id="approveModal" class="modal-backdrop hidden" role="dialog" aria-modal="true">
    <div class="modal-card modal-sm">
      <div class="modal-header">
        <h3>Approve Consultation Request</h3>
        <button type="button" class="icon-btn" data-close-modal="approveModal">✕</button>
      </div>
      <p id="approveModalStudent" class="modal-body-text"></p>
      <form action="../actions/lecturer_update_request.php" method="POST">
        <input type="hidden" id="approveRequestId" name="booking_id" value="" />
        <input type="hidden" name="new_status" value="Approved" />
        <div class="form-group">
          <label for="approve_lecturer_remark">Remark / Instructions for Student <span class="required">*</span></label>
          <textarea id="approve_lecturer_remark" name="lecturer_remark" rows="3" placeholder="e.g. Approved. Please bring your project draft or join 5 minutes early." required></textarea>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" data-close-modal="approveModal">Cancel</button>
          <button type="submit" class="btn btn-primary">Confirm Approval</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Reject Request Modal with Remark -->
  <div id="rejectModal" class="modal-backdrop hidden" role="dialog" aria-modal="true">
    <div class="modal-card modal-sm">
      <div class="modal-header">
        <h3>Reject Consultation Request</h3>
        <button type="button" class="icon-btn" data-close-modal="rejectModal">✕</button>
      </div>
      <p id="rejectModalStudent" class="modal-body-text"></p>
      <form action="../actions/lecturer_update_request.php" method="POST">
        <input type="hidden" id="rejectRequestId" name="booking_id" value="" />
        <input type="hidden" name="new_status" value="Rejected" />
        <div class="form-group">
          <label for="lecturer_remark">Reason / Remark for Student <span class="required">*</span></label>
          <textarea id="lecturer_remark" name="lecturer_remark" rows="3" placeholder="e.g. Faculty meeting clash. Please choose another slot."></textarea>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" data-close-modal="rejectModal">Cancel</button>
          <button type="submit" class="btn btn-danger">Confirm Rejection</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="../js/ui.js"></script>
  <script>
    document.querySelectorAll('.mark-completed-form').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();

        Swal.fire({
          title: 'Mark as completed?',
          text: 'This consultation will be marked as completed.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, mark completed',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#2563eb',
          cancelButtonColor: '#6b7280'
        }).then(function (result) {
          if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      });
    });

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
