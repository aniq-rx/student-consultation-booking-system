<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'lecturer';
$activePage = 'request_slots';
$pageTitle = 'Student Slot Requests';
// $pageSubtitle = 'View custom consultation requests submitted by your students';

if (!isset($_SESSION['staff_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$staff_no = trim((string) ($_SESSION['staff_no'] ?? ''));
$typeFilter = $_GET['type'] ?? 'All';
$courseFilter = (int) ($_GET['course_id'] ?? 0);

$currentPage = basename($_SERVER['PHP_SELF']);

/* ---------------------------------------------------------
   Handle POST Action (Delete Request)
--------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_request') {
    $requestId = (int) ($_POST['request_id'] ?? 0);

    if ($requestId > 0) {
        $delStmt = $conn->prepare("
            DELETE FROM consultation_request
            WHERE request_id = ? AND staff_no = ?
        ");
        $delStmt->bind_param('is', $requestId, $staff_no);
        $delStmt->execute();

        if ($delStmt->affected_rows > 0) {
            $_SESSION['flash_success'] = 'Consultation request deleted successfully.';
        } else {
            $_SESSION['flash_error'] = 'Unable to delete this request.';
        }
        $delStmt->close();
    } else {
        $_SESSION['flash_error'] = 'Invalid request ID.';
    }

    header('Location: ' . $currentPage);
    exit();
}

/* ---------------------------------------------------------
   Fetch Lecturer's Courses (for Filter Tabs)
--------------------------------------------------------- */
$courseStmt = $conn->prepare("
    SELECT course_id, course_code, course_group
    FROM course
    WHERE staff_no = ?
    ORDER BY course_code ASC, course_group ASC
");
$courseStmt->bind_param('s', $staff_no);
$courseStmt->execute();
$courses = $courseStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$courseStmt->close();

/* ---------------------------------------------------------
   Fetch Student Consultation Requests
--------------------------------------------------------- */
$sql = "
    SELECT r.*,
           s.full_name AS student_name,
           s.email AS student_email,
           c.course_code,
           c.course_name,
           c.course_group
    FROM consultation_request r
    INNER JOIN student s ON r.matric_no = s.matric_no
    INNER JOIN course c ON r.course_id = c.course_id
    WHERE r.staff_no = ?
";
$params = [$staff_no];
$types = 's';

if (in_array($typeFilter, ['Face-to-Face', 'Online'], true)) {
    $sql .= " AND r.consultation_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($courseFilter > 0) {
    $sql .= " AND r.course_id = ?";
    $params[] = $courseFilter;
    $types .= 'i';
}

$sql .= " ORDER BY r.requested_date ASC, r.start_time ASC";

$reqStmt = $conn->prepare($sql);
$reqStmt->bind_param($types, ...$params);
$reqStmt->execute();
$requests = $reqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$reqStmt->close();

function buildFilterUrl(string $page, string $type, int $courseId): string {
    $query = [];
    if ($type !== 'All') {
        $query['type'] = $type;
    }
    if ($courseId > 0) {
        $query['course_id'] = $courseId;
    }
    return $page . (empty($query) ? '' : '?' . http_build_query($query));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Student Slot Requests — Lecturer Portal</title>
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
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <!-- Mode & Course Filter Tabs -->
        <div class="tabs-bar">
          <?php foreach (['All', 'Face-to-Face', 'Online'] as $mode): ?>
            <a
              href="<?= htmlspecialchars(buildFilterUrl($currentPage, $mode, $courseFilter)) ?>"
              class="tab-btn <?= $typeFilter === $mode ? 'active' : '' ?>"
            >
              <?= htmlspecialchars($mode === 'All' ? 'All Requests' : $mode) ?>
            </a>
          <?php endforeach; ?>

          <?php if (count($courses) > 1): ?>
            <?php foreach ($courses as $course): ?>
              <?php
                $cid = (int) $course['course_id'];
                $nextCourse = ($courseFilter === $cid) ? 0 : $cid;
              ?>
              <a
                href="<?= htmlspecialchars(buildFilterUrl($currentPage, $typeFilter, $nextCourse)) ?>"
                class="tab-btn <?= $courseFilter === $cid ? 'active' : '' ?>"
              >
                <?= htmlspecialchars($course['course_code'] . ' (' . $course['course_group'] . ')') ?>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Requests List -->
        <?php if (empty($requests)): ?>
          <div class="empty-state">
            <div class="empty-icon">📅</div>
            <h3>No student requests found</h3>
            <p>Custom consultation requests submitted by your students will appear here.</p>
          </div>
        <?php else: ?>
          <div class="consultations-list">
            <?php foreach ($requests as $req): ?>
              <?php
                $dateObj = new DateTimeImmutable($req['requested_date']);
                $month = strtoupper($dateObj->format('M'));
                $day = $dateObj->format('d');
                $weekday = $dateObj->format('D');
                $startTime = (new DateTimeImmutable($req['start_time']))->format('h:i A');
                $endTime = (new DateTimeImmutable($req['end_time']))->format('h:i A');
                $submittedAt = (new DateTimeImmutable($req['created_at']))->format('d M Y, h:i A');
                $borderClass = $req['consultation_type'] === 'Online'
                  ? 'status-border-completed'
                  : 'status-border-approved';
              ?>
              <article class="consultation-card <?= $borderClass ?>">
                <!-- Left Calendar Date Block -->
                <div class="date-badge">
                  <span class="date-month"><?= htmlspecialchars($month) ?></span>
                  <span class="date-day"><?= htmlspecialchars($day) ?></span>
                  <span class="date-weekday"><?= htmlspecialchars($weekday) ?></span>
                </div>

                <!-- Center Main Info -->
                <div class="consultation-main">
                  <div class="consultation-top-row">
                    <span class="course-code-pill">
                      <?= htmlspecialchars($req['course_code'] . ' (' . $req['course_group'] . ')') ?>
                    </span>
                    <span class="consultation-topic"><?= htmlspecialchars($req['course_name']) ?></span>
                  </div>

                  <div class="consultation-details-grid">
                    <div class="detail-item">
                      <span class="detail-label">Student</span>
                      <span class="detail-value">
                        <?= htmlspecialchars($req['student_name']) ?> (<?= htmlspecialchars($req['matric_no']) ?>)
                      </span>
                    </div>

                    <div class="detail-item">
                      <span class="detail-label">Time</span>
                      <span class="detail-value"><?= htmlspecialchars($startTime . ' – ' . $endTime) ?></span>
                    </div>

                    <!-- <div class="detail-item">
                      <span class="detail-label">Mode</span>
                      <span class="detail-value"><?= htmlspecialchars($req['consultation_type']) ?></span>
                    </div> -->

                    <!-- <div class="detail-item">
                      <span class="detail-label">Email</span>
                      <span class="detail-value">
                        <a href="mailto:<?= htmlspecialchars($req['student_email']) ?>">
                          <?= htmlspecialchars($req['student_email']) ?>
                        </a>
                      </span>
                    </div> -->
                  </div>

                  <p class="topic-note">
                    <strong>Reason:</strong> <?= htmlspecialchars($req['reason']) ?>
                  </p>
                </div>

                <!-- Right Side: Badge, Timestamp & Delete Action -->
                <!-- Right Side: Badge, Timestamp & Delete Action -->
                <div class="consultation-side">
                  <div class="badge-group">
                    <span class="course-code-pill"><?= htmlspecialchars($req['consultation_type']) ?></span>
                  </div>

                  <div class="consultation-actions">
                    <span class="topic-note">Requested <?= htmlspecialchars($submittedAt) ?></span>
                    <form method="POST" action="<?= htmlspecialchars($currentPage) ?>" onsubmit="return confirm('Are you sure you want to delete this request?');">
                      <input type="hidden" name="action" value="delete_request" />
                      <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>" />
                      <button type="submit" class="btn btn-danger-outline">Delete</button>
                    </form>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </div>

  <script src="../js/ui.js"></script>
</body>
</html>