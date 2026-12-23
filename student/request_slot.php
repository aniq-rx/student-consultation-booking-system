<?php
session_start();
require_once '../config/db.php'; // Assumes $conn is a mysqli instance

$basePath = '../';
$role = 'student';
$activePage = 'requests';
$pageTitle = 'Request Slot';
$redirectUrl = $_SESSION['redirect_url'] ?? 'request_slot.php';

if (!isset($_SESSION['matric_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

$matric_no = $_SESSION['matric_no'];

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? 'All';
$dateFilter = $_GET['date'] ?? '';

$timezone = new DateTimeZone('Asia/Kuala_Lumpur');
$now = new DateTimeImmutable('now', $timezone);
$todayDate = $now->format('Y-m-d');

/* ---------------------------------------------------------
   Handle POST Actions (Create Request / Delete Request)
--------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_request') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $requestedDate = trim($_POST['requested_date'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $consultationType = $_POST['consultation_type'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        if ($courseId <= 0 || $requestedDate === '' || $startTime === '' || $endTime === '' || $reason === '') {
            $_SESSION['flash_error'] = 'Please fill in all required fields.';
            header('Location: request_slot.php');
            exit();
        }

        if (!in_array($consultationType, ['Face-to-Face', 'Online'], true)) {
            $_SESSION['flash_error'] = 'Invalid consultation type selected.';
            header('Location: request_slot.php');
            exit();
        }

        $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $requestedDate . ' ' . $startTime, $timezone);
        $endDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $requestedDate . ' ' . $endTime, $timezone);

        if (!$startDt || !$endDt) {
            $_SESSION['flash_error'] = 'Invalid date or time format.';
            header('Location: request_slot.php');
            exit();
        }

        if ($startDt <= $now) {
            $_SESSION['flash_error'] = 'Requested date and start time must be in the future.';
            header('Location: request_slot.php');
            exit();
        }

        if ($endDt <= $startDt) {
            $_SESSION['flash_error'] = 'End time must be later than start time.';
            header('Location: request_slot.php');
            exit();
        }

        // Verify student is enrolled in the selected course and get staff_no
        $courseStmt = $conn->prepare("
            SELECT c.course_id, c.course_code, c.staff_no
            FROM enrollment e
            INNER JOIN course c ON e.course_id = c.course_id
            WHERE e.matric_no = ? AND c.course_id = ?
            LIMIT 1
        ");
        $courseStmt->bind_param('si', $matric_no, $courseId);
        $courseStmt->execute();
        $courseRow = $courseStmt->get_result()->fetch_assoc();
        $courseStmt->close();

        if (!$courseRow) {
            $_SESSION['flash_error'] = 'You can only request consultations for courses you are enrolled in.';
            header('Location: request_slot.php');
            exit();
        }

        $startTimeSql = $startDt->format('H:i:s');
        $endTimeSql = $endDt->format('H:i:s');

        // Prevent overlapping requests by the same student
        $overlapStmt = $conn->prepare("
            SELECT request_id
            FROM consultation_request
            WHERE matric_no = ?
              AND requested_date = ?
              AND start_time < ?
              AND end_time > ?
            LIMIT 1
        ");
        $overlapStmt->bind_param('ssss', $matric_no, $requestedDate, $endTimeSql, $startTimeSql);
        $overlapStmt->execute();
        $hasOverlap = $overlapStmt->get_result()->num_rows > 0;
        $overlapStmt->close();

        if ($hasOverlap) {
            $_SESSION['flash_error'] = 'You already have a request that overlaps with this date and time.';
            header('Location: request_slot.php');
            exit();
        }

        $staffNo = $courseRow['staff_no'];

        // Insert consultation request
        $insertStmt = $conn->prepare("
            INSERT INTO consultation_request
                (matric_no, course_id, staff_no, requested_date, start_time, end_time, consultation_type, reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insertStmt->bind_param(
            'sissssss',
            $matric_no,
            $courseId,
            $staffNo,
            $requestedDate,
            $startTimeSql,
            $endTimeSql,
            $consultationType,
            $reason
        );

        if ($insertStmt->execute()) {
            // Notify lecturer
            $formattedDate = $startDt->format('d M Y');
            $formattedTime = $startDt->format('h:i A') . ' - ' . $endDt->format('h:i A');
            $notifMsg = "New consultation slot request from {$matric_no} for {$courseRow['course_code']} on {$formattedDate} ({$formattedTime}).";
            $notifRole = 'lecturer';

            $notifStmt = $conn->prepare("
                INSERT INTO notification (recipient_role, recipient_id, message)
                VALUES (?, ?, ?)
            ");
            $notifStmt->bind_param('sss', $notifRole, $staffNo, $notifMsg);
            $notifStmt->execute();
            $notifStmt->close();

            $_SESSION['flash_success'] = 'Consultation request submitted successfully.';
        } else {
            $_SESSION['flash_error'] = 'Failed to submit request. Please try again.';
        }
        $insertStmt->close();

        header('Location: request_slot.php');
        exit();
    }

    if ($action === 'delete_request') {
        $requestId = (int) ($_POST['request_id'] ?? 0);

        $delStmt = $conn->prepare("
            DELETE FROM consultation_request
            WHERE request_id = ? AND matric_no = ?
        ");
        $delStmt->bind_param('is', $requestId, $matric_no);
        $delStmt->execute();

        if ($delStmt->affected_rows > 0) {
            $_SESSION['flash_success'] = 'Consultation request removed.';
        } else {
            $_SESSION['flash_error'] = 'Unable to remove this request.';
        }
        $delStmt->close();

        header('Location: request_slot.php');
        exit();
    }
}

/* ---------------------------------------------------------
   Fetch Student's Enrolled Courses for Dropdown
--------------------------------------------------------- */
$enrolledCourses = [];
$enrollStmt = $conn->prepare("
    SELECT c.course_id, c.course_code, c.course_name, c.course_group,
           l.full_name AS lecturer_name
    FROM enrollment e
    INNER JOIN course c ON e.course_id = c.course_id
    INNER JOIN lecturer l ON c.staff_no = l.staff_no
    WHERE e.matric_no = ?
    ORDER BY c.course_code ASC
");
$enrollStmt->bind_param('s', $matric_no);
$enrollStmt->execute();
$enrolledCourses = $enrollStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$enrollStmt->close();

/* ---------------------------------------------------------
   Fetch Student's Submitted Requests (with Filters)
--------------------------------------------------------- */
$sql = "
    SELECT r.*, c.course_code, c.course_name, c.course_group, l.full_name AS lecturer_name
    FROM consultation_request r
    INNER JOIN course c ON r.course_id = c.course_id
    INNER JOIN lecturer l ON r.staff_no = l.staff_no
    WHERE r.matric_no = ?
";
$params = [$matric_no];
$types = 's';

if ($search !== '') {
    $sql .= " AND (c.course_code LIKE ? OR c.course_name LIKE ? OR l.full_name LIKE ? OR r.reason LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

if (in_array($typeFilter, ['Face-to-Face', 'Online'], true)) {
    $sql .= " AND r.consultation_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($dateFilter !== '') {
    $sql .= " AND r.requested_date = ?";
    $params[] = $dateFilter;
    $types .= 's';
}

$sql .= " ORDER BY r.created_at DESC";

$reqStmt = $conn->prepare($sql);
$reqStmt->bind_param($types, ...$params);
$reqStmt->execute();
$requests = $reqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$reqStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Request Slots — Student Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/slots.css" />
  <link rel="stylesheet" href="../css/request_slot.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <div class="request-layout">
          <!-- Left: Request Form -->
          <section class="req-card">
            <div class="req-card-header">
              <h2>Request a Custom Consultation</h2>
              <p>Submit your preferred date and time for one of your enrolled courses.</p>
            </div>

            <?php if (empty($enrolledCourses)): ?>
              <div class="req-empty-state">
                <p>You are not enrolled in any courses yet. Please contact your administrator first.</p>
              </div>
            <?php else: ?>
              <form method="POST" action="request_slot.php" class="req-form" id="requestSlotForm">
                <input type="hidden" name="action" value="create_request" />

                <div class="form-group">
                  <label for="course_id">Course & Lecturer</label>
                  <select name="course_id" id="course_id" required>
                    <option value="">-- Select an enrolled course --</option>
                    <?php foreach ($enrolledCourses as $course): ?>
                      <option value="<?= (int) $course['course_id'] ?>">
                        <?= htmlspecialchars($course['course_code'] . ' (' . $course['course_group'] . ') — ' . $course['course_name'] . ' | ' . $course['lecturer_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-row">
                  <div class="form-group">
                    <label for="requested_date">Preferred Date</label>
                    <input
                      type="date"
                      name="requested_date"
                      id="requested_date"
                      min="<?= htmlspecialchars($todayDate) ?>"
                      required
                    />
                  </div>

                  <div class="form-group">
                    <label for="consultation_type">Consultation Mode</label>
                    <select name="consultation_type" id="consultation_type" required>
                      <option value="Face-to-Face">Face-to-Face</option>
                      <option value="Online">Online</option>
                    </select>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group">
                    <label for="start_time">Start Time</label>
                    <input type="time" name="start_time" id="start_time" required />
                  </div>

                  <div class="form-group">
                    <label for="end_time">End Time</label>
                    <input type="time" name="end_time" id="end_time" required />
                  </div>
                </div>

                <div class="form-group">
                  <label for="reason">Topic / Reason for Consultation</label>
                  <textarea
                    name="reason"
                    id="reason"
                    rows="4"
                    maxlength="255"
                    placeholder="Briefly describe what you would like to discuss..."
                    required
                  ></textarea>
                  <small class="char-counter"><span id="charCount">0</span>/255 characters</small>
                </div>

                <button type="submit" class="btn-primary-req">Submit Request</button>
              </form>
            <?php endif; ?>
          </section>

          <!-- Right: My Requests List -->
          <section class="req-card">
            <div class="req-card-header">
              <h2>My Slot Requests</h2>
              <p>View your submitted consultation requests.</p>
            </div>

            <form method="GET" action="request_slot.php" class="req-filter-bar">
              <input
                type="text"
                name="search"
                value="<?= htmlspecialchars($search) ?>"
                placeholder="Search course, lecturer, or topic..."
              />
              <select name="type">
                <option value="All" <?= $typeFilter === 'All' ? 'selected' : '' ?>>All Modes</option>
                <option value="Face-to-Face" <?= $typeFilter === 'Face-to-Face' ? 'selected' : '' ?>>Face-to-Face</option>
                <option value="Online" <?= $typeFilter === 'Online' ? 'selected' : '' ?>>Online</option>
              </select>
              <input
                type="date"
                name="date"
                value="<?= htmlspecialchars($dateFilter) ?>"
              />
              <button type="submit" class="btn-filter">Filter</button>
              <?php if ($search !== '' || $typeFilter !== 'All' || $dateFilter !== ''): ?>
                <a href="request_slot.php" class="btn-reset">Reset</a>
              <?php endif; ?>
            </form>

            <?php if (empty($requests)): ?>
              <div class="req-empty-state">
                <p>No consultation requests found.</p>
              </div>
            <?php else: ?>
              <div class="req-list">
                <?php foreach ($requests as $req): ?>
                  <?php
                    $formattedDate = (new DateTimeImmutable($req['requested_date']))->format('D, d M Y');
                    $formattedStart = (new DateTimeImmutable($req['start_time']))->format('h:i A');
                    $formattedEnd = (new DateTimeImmutable($req['end_time']))->format('h:i A');
                    $submittedAt = (new DateTimeImmutable($req['created_at']))->format('d M Y, h:i A');
                  ?>
                  <article class="req-item">
                    <div class="req-item-top">
                      <div>
                        <span class="req-course-code"><?= htmlspecialchars($req['course_code']) ?> (<?= htmlspecialchars($req['course_group']) ?>)</span>
                        <h3 class="req-course-name"><?= htmlspecialchars($req['course_name']) ?></h3>
                        <p class="req-lecturer">Lecturer: <?= htmlspecialchars($req['lecturer_name']) ?></p>
                      </div>
                      <span class="mode-badge"><?= htmlspecialchars($req['consultation_type']) ?></span>
                    </div>

                    <div class="req-meta">
                      <span><strong>Date:</strong> <?= htmlspecialchars($formattedDate) ?></span>
                      <span><strong>Time:</strong> <?= htmlspecialchars($formattedStart . ' – ' . $formattedEnd) ?></span>
                    </div>

                    <p class="req-reason"><strong>Reason:</strong> <?= htmlspecialchars($req['reason']) ?></p>

                    <div class="req-footer">
                      <small class="req-timestamp">Submitted: <?= htmlspecialchars($submittedAt) ?></small>
                      <form method="POST" action="request_slot.php" onsubmit="return confirm('Delete this consultation request?');">
                        <input type="hidden" name="action" value="delete_request" />
                        <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>" />
                        <button type="submit" class="btn-cancel-req">Delete</button>
                      </form>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
        </div>
      </main>
    </div>
  </div>

  <script>
    const reasonField = document.getElementById('reason');
    const charCount = document.getElementById('charCount');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const form = document.getElementById('requestSlotForm');

    if (reasonField && charCount) {
      reasonField.addEventListener('input', () => {
        charCount.textContent = reasonField.value.length;
      });
    }

    if (form) {
      form.addEventListener('submit', (e) => {
        if (startTimeInput.value && endTimeInput.value && endTimeInput.value <= startTimeInput.value) {
          e.preventDefault();
          alert('End time must be later than start time.');
        }
      });
    }
  </script>
</body>
</html>