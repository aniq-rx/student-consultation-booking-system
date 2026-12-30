<?php
session_start();
require_once '../config/db.php';
$basePath = '../';
$role = 'student';
$activePage = 'slots';
$pageTitle = 'Available Consultation Slots';
$redirectUrl = $_SESSION['redirect_url'] ?? 'consultations.php?status=Pending';

if (!isset($_SESSION['matric_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

$matric_no = $_SESSION['matric_no'] ?? '';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? 'All';
$dateFilter = $_GET['date'] ?? '';

$timezone = new DateTimeZone('Asia/Kuala_Lumpur');
$now = new DateTimeImmutable('now', $timezone);

$slots = [];

if (isset($conn) && $conn instanceof mysqli) {
    $sql = "
        SELECT 
            cs.slot_id,
            COALESCE(l.full_name, cs.staff_no) AS lecturer_name,
            c.course_name,
            c.course_code,
            c.course_group,
            cs.slot_date,
            cs.start_time,
            cs.end_time,
            cs.consultation_type,
            cs.location,
            cs.is_available,
            MAX(CASE WHEN b.matric_no = ? THEN 1 ELSE 0 END) AS booked_by_student
        FROM consultation_slot AS cs
        INNER JOIN course AS c ON c.course_id = cs.course_id
        INNER JOIN enrollment AS e ON e.course_id = c.course_id
        LEFT JOIN lecturer AS l ON l.staff_no = cs.staff_no
        LEFT JOIN consultation_booking AS b 
            ON b.slot_id = cs.slot_id 
            AND b.matric_no = ?
            AND b.status NOT IN ('Cancelled', 'Rejected')
        WHERE e.matric_no = ?
    ";

    $params = [$matric_no, $matric_no, $matric_no];
    $types = 'sss';

    // Filter slots by course code or lecturer name.
    if ($search !== '') {
        $sql .= " AND (c.course_code LIKE ? OR l.full_name LIKE ?)";
        $likeSearch = '%' . $search . '%';
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $types .= 'ss';
    }

    // Filter slots by the selected consultation type.
    if ($typeFilter !== 'All' && in_array($typeFilter, ['Online', 'Face-to-Face'], true)) {
        $sql .= " AND cs.consultation_type = ?";
        $params[] = $typeFilter;
        $types .= 's';
    }

    // Filter slots by the selected date.
    if ($dateFilter !== '') {
        $sql .= " AND cs.slot_date = ?";
        $params[] = $dateFilter;
        $types .= 's';
    }

    $sql .= " GROUP BY cs.slot_id ORDER BY cs.slot_date ASC, cs.start_time ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $slotStart = new DateTimeImmutable($row['slot_date'] . ' ' . $row['start_time'], $timezone);
        $isAvailable = (bool) $row['is_available'];
        // Expired only if the start time has passed AND no student booked it
        $isExpired = $isAvailable && ($slotStart <= $now);

        $slots[] = [
            'slot_id'           => $row['slot_id'],
            'lecturer'          => $row['lecturer_name'],
            'course_name'       => $row['course_name'],
            'course'            => $row['course_code'],
            'course_group'      => $row['course_group'],
            'date'              => $row['slot_date'],
            'time'              => date('h:i A', strtotime($row['start_time'])) . ' - ' . date('h:i A', strtotime($row['end_time'])),
            'type'              => $row['consultation_type'],
            'location'          => $row['location'],
            'is_available'      => $isAvailable,
            'is_expired'        => $isExpired,
            'booked_by_student' => (bool) $row['booked_by_student'],
        ];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Available Slots — Student Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/slots.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($flashSuccess !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError !== ''): ?><div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

        <form action="slots.php" method="GET" class="panel filter-panel">
          <div class="filter-row">
            <div class="form-group">
              <label for="search">Search Lecturer or Course</label>
              <input type="text" id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="e.g. Dr. Nurul, STIWK2014..." />
            </div>
            <div class="form-group">
              <label for="type">Consultation Type</label>
              <select id="type" name="type">
                <option value="All" <?= $typeFilter === 'All' ? 'selected' : '' ?>>All Types</option>
                <option value="Online" <?= $typeFilter === 'Online' ? 'selected' : '' ?>>Online</option>
                <option value="Face-to-Face" <?= $typeFilter === 'Face-to-Face' ? 'selected' : '' ?>>Face-to-Face</option>
              </select>
            </div>
            <div class="form-group">
              <label for="date">Date</label>
              <input type="date" id="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>" />
            </div>
            <div class="form-group filter-btns">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="slots.php" class="btn btn-ghost">Reset</a>
            </div>
          </div>
        </form>

        <div class="slots-grid">
          <?php if (empty($slots)): ?>
            <p class="text-muted">No consultation slots found for your enrolled courses.</p>
          <?php else: ?>
            <?php foreach ($slots as $slot): ?>
              <article class="slot-card <?= ($slot['is_available'] && !$slot['is_expired']) ? '' : 'is-booked' ?>">
                <div class="slot-top">
                  <div>
                    <div class="slot-lecturer"><?= htmlspecialchars($slot['lecturer']) ?></div>
                    <div class="slot-dept"><?= htmlspecialchars($slot['course']) ?> - <?= htmlspecialchars($slot['course_name']) . " (" . htmlspecialchars($slot['course_group']) . ")" ?></div>
                  </div>
                  <?php if ($slot['is_expired']): ?>
                    <span class="status-badge status-rejected">Expired</span>
                  <?php elseif ($slot['is_available']): ?>
                    <span class="status-badge status-approved">Available</span>
                  <?php else: ?>
                    <span class="status-badge status-rejected">Booked</span>
                  <?php endif; ?>
                </div>
                <div class="slot-details">
                  <span><strong>Date:</strong> <?= htmlspecialchars($slot['date']) ?></span>
                  <span><strong>Time:</strong> <?= htmlspecialchars($slot['time']) ?></span>
                  <span><strong><?= $slot['type'] === 'Online' ? 'Platform' : 'Location' ?>:</strong> <?= htmlspecialchars($slot['location']) ?></span>
                </div>
                <!-- slot modal request (data) -->
                <div class="slot-footer">
                  <span class="type-badge <?= $slot['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($slot['type']) ?></span>
                  <?php if ($slot['is_expired']): ?>
                    <span class="text-muted" style="font-size: 0.8rem;">Expired</span>
                  <?php elseif ($slot['is_available']): ?>
                    <button type="button" id="bookBtn" class="btn btn-primary btn-sm"
                      data-open-booking
                      data-slot-id="<?= (int) $slot['slot_id'] ?>"
                      data-lecturer="<?= htmlspecialchars($slot['lecturer']) ?>"
                      data-course="<?= htmlspecialchars($slot['course']) ?>"
                      data-course-n="<?= htmlspecialchars($slot['course_name']) ?>"
                      data-slot-date="<?= htmlspecialchars(date('d/m/Y', strtotime($slot['date']))) ?>"
                      data-slot-time="<?= htmlspecialchars($slot['time']) ?>"
                      data-type="<?= htmlspecialchars($slot['type']) ?>"
                      data-location="<?= htmlspecialchars($slot['location']) ?>">
                      Book Slot
                    </button>
                  <?php else: ?>
                    <span class="text-muted" style="font-size: 0.8rem;">
                      <?= $slot['booked_by_student'] ? 'You booked this slot' : 'Unavailable' ?>
                    </span>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </main>
    </div>
  </div>

  <div id="bookingModal" class="modal-backdrop hidden" role="dialog" aria-modal="true">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Request Consultation</h3>
        <button type="button" class="icon-btn" data-close-modal="bookingModal">✕</button>
      </div>
      <div id="bookingSlotSummary" class="slot-summary-box"></div>
      <form action="../actions/student_book_slot.php" method="POST">
      <input type="hidden" id="modalSlotId" name="slot_id" value="" />
      <input type="hidden" id="matricNo" name="matric_no" value="<?= htmlspecialchars($_SESSION['matric_no']) ?>" />
      <input type="hidden" id="course_code" name="course_code" disabled/>
        <div class="form-group">
          <label for="notes">Reason/Topic <span class="required">*</span></label>
          <textarea id="notes" name="topic" rows="3" minlength="5" placeholder="e.g. Review ER Diagram" required></textarea>
          <p class="text-muted" style="font-size: 0.8rem; margin: 8px 0 12px;">
              ⚠️Note: Slot cannot be cancelled within 2 hours before slot start.
          </p>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" data-close-modal="bookingModal">Cancel</button>
          <button type="submit" class="btn btn-primary">Submit Request</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../js/ui.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    
  </script>

  <?php if ($flashSuccess !== ''): ?>
  <script>
      Swal.fire({
          icon: 'success',
          title: 'Slot Booked!',
          showConfirmButton: false,
          confirmButtonColor: '#2563eb',
          timer: 1500,
          timerProgressBar: true
      }).then(() => {
          window.location.href = <?= json_encode($redirectUrl) ?>;
      });
  </script>

  <?php elseif ($flashError !== ''): ?>
  <script>
      Swal.fire({
          icon: 'error',
          title: 'Oops! Something went wrong',
          text: <?= json_encode($flashError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
          confirmButtonText: 'Try Again',
          confirmButtonColor: '#dc2626'
      });
  </script>
  <?php endif; ?>
</body>
</html>