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


  // Handle POST Action (Delete Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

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

  //  Fetch Student's Enrolled Courses for Dropdown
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

  //  Fetch Student's Submitted Requests (with Filters)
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
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
              <form method="POST" action="../actions/student_request_slot.php" class="req-form" id="requestSlotForm">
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
                      <form method="POST" action="request_slot.php" class="delete-req-form">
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

  <script src="../js/ui.js"></script>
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

    // SweetAlert on Submit Request
    if (form) {
      form.addEventListener('submit', (e) => {
        e.preventDefault();

        if (startTimeInput.value && endTimeInput.value && endTimeInput.value <= startTimeInput.value) {
          Swal.fire({
            icon: 'warning',
            title: 'Invalid Time',
            text: 'End time must be later than start time.',
            confirmButtonColor: '#2563eb'
          });
          return;
        }

        Swal.fire({
          title: 'Submit Consultation Request?',
          text: 'Your request will be sent to the lecturer.',
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Yes, submit',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#2563eb',
          cancelButtonColor: '#6b7280'
        }).then((result) => {
          if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      });
    }

    // SweetAlert for Delete Request forms
    document.querySelectorAll('.delete-req-form').forEach((delForm) => {
      delForm.addEventListener('submit', (e) => {
        e.preventDefault();

        Swal.fire({
          title: 'Delete Request?',
          text: 'This consultation request will be removed.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, delete',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#dc2626',
          cancelButtonColor: '#6b7280'
        }).then((result) => {
          if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(delForm);
          }
        });
      });
    });
  </script>

  <?php if ($flashSuccess !== ''): ?>
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success!',
      text: <?= json_encode($flashSuccess, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
      showConfirmButton: false,
      timer: 2000,
      timerProgressBar: true
    });
  </script>
  <?php elseif ($flashError !== ''): ?>
  <script>
    Swal.fire({
      icon: 'error',
      title: 'Oops! Something went wrong',
      text: <?= json_encode($flashError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
      confirmButtonText: 'OK',
      confirmButtonColor: '#dc2626'
    });
  </script>
  <?php endif; ?>
</body>
</html>