<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['matric_no']) || ($_SESSION['role'] ?? '') !== 'student') {
    echo "<script>
        alert('You must be logged in as a student first.');
        window.location.href='../login.php';
    </script>";
    exit();
}

$basePath = '../';
$role = 'student';
$activePage = 'profile';
$pageTitle = 'My Profile';
$pageSubtitle = 'Manage your student details, password, and enrolled courses';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$matricNo = $_SESSION['matric_no'];
$student = null;
$enrolledCourses = [];

// Fetch student details
$stmt = $conn->prepare("SELECT matric_no, full_name, username, email, department FROM student WHERE matric_no = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('s', $matricNo);
    if ($stmt->execute()) {
        $student = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
}

// Fetch enrolled courses with assigned lecturer
$sql = "SELECT c.course_id, c.course_code, c.course_name, c.course_group,
               e.enrollment_date, l.full_name AS lecturer_name
        FROM enrollment e
        INNER JOIN course c ON c.course_id = e.course_id
        INNER JOIN lecturer l ON l.staff_no = c.staff_no
        WHERE e.matric_no = ?
        ORDER BY c.course_code ASC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param('s', $matricNo);
    if ($stmt->execute()) {
        $enrolledCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $flashError = 'Unable to load enrolled courses.';
    }
    $stmt->close();
}

// Sidebar nav pill counts
$availStmt = $conn->prepare("SELECT COUNT(DISTINCT cs.slot_id) AS cnt
                             FROM consultation_slot cs
                             INNER JOIN enrollment e ON e.course_id = cs.course_id
                             WHERE e.matric_no = ? AND cs.is_available = 1");
$availStmt->bind_param('s', $matricNo);
$availStmt->execute();
$navPill1 = (int) ($availStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$availStmt->close();

$pendStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM consultation_booking WHERE matric_no = ? AND status = 'Pending'");
$pendStmt->bind_param('s', $matricNo);
$pendStmt->execute();
$navPill2 = (int) ($pendStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$pendStmt->close();

if (!$student && $flashError === '') {
    $flashError = 'Unable to load your student details.';
}

function esc(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$fullName = $student['full_name'] ?? ($_SESSION['student_name'] ?? 'Student');
$username = $student['username'] ?? '-';
$email = $student['email'] ?? '';
$department = $student['department'] ?? '';

$parts = preg_split('/\s+/', trim($fullName));
$initials = '';
foreach (array_slice($parts, 0, 2) as $p) {
    if ($p !== '') $initials .= strtoupper($p[0]);
}
$initials = $initials ?: 'ST';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile — Student Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/profile.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= esc($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-error"><?= esc($flashError) ?></div>
        <?php endif; ?>

        <div class="profile-layout">
          <!-- Left: Profile Summary Card -->
          <aside class="profile-card">
            <div class="profile-avatar"><?= esc($initials) ?></div>
            <h2 class="profile-name"><?= esc($fullName) ?></h2>
            <div class="profile-id-badge">Matric No: <?= esc($matricNo) ?></div>

            <div class="profile-details">
              <div class="detail-row">
                <span class="detail-label">Username</span>
                <span class="detail-value"><?= esc($username) ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Email</span>
                <span class="detail-value"><?= esc($email ?: 'Not provided') ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Department</span>
                <span class="detail-value"><?= esc($department !== '' ? $department : 'Not set') ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Enrolled Courses</span>
                <span class="detail-value"><?= count($enrolledCourses) ?></span>
              </div>
            </div>
          </aside>

          <!-- Right: Forms & Courses -->
          <div class="profile-main">
            <!-- Edit Profile Details -->
            <section class="panel">
              <div class="panel-header">
                <h3>Personal Information</h3>
              </div>
              <form action="../actions/update_profile.php" method="POST">
                <input type="hidden" name="action_type" value="update_info" />
                <div class="form-grid-2">
                  <div class="form-group">
                    <label for="matric_no">Matric Number</label>
                    <input type="text" id="matric_no" value="<?= esc($matricNo) ?>" disabled />
                  </div>
                  <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?= esc($username) ?>" disabled />
                  </div>
                  <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" value="<?= esc($fullName) ?>" required />
                  </div>
                  <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" value="<?= esc($email) ?>" required />
                  </div>
                  <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="department">Department / Programme</label>
                    <input type="text" id="department" name="department" value="<?= esc($department) ?>" placeholder="e.g. School of Computing / Software Engineering" />
                  </div>
                </div>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
              </form>
            </section>

            <!-- Change Password -->
            <section class="panel">
              <div class="panel-header">
                <h3>Change Password</h3>
              </div>
              <form action="../actions/update_profile.php" method="POST">
                <input type="hidden" name="action_type" value="change_password" />
                <div class="form-grid-2">
                  <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="current_password">Current Password <span class="required">*</span></label>
                    <input type="password" id="current_password" name="current_password" required />
                  </div>
                  <div class="form-group">
                    <label for="new_password">New Password <span class="required">*</span></label>
                    <input type="password" id="new_password" name="new_password" required />
                  </div>
                  <div class="form-group">
                    <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" required />
                  </div>
                </div>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Update Password</button>
                </div>
              </form>
            </section>

            <!-- Enrolled Courses -->
            <section class="panel">
              <div class="panel-header">
                <h3>Enrolled Courses</h3>
                <span class="text-muted" style="font-size: 0.85rem;">
                  <?= count($enrolledCourses) ?> course<?= count($enrolledCourses) === 1 ? '' : 's' ?>
                </span>
              </div>

              <?php if (count($enrolledCourses) > 0): ?>
                <div class="course-grid">
                  <?php foreach ($enrolledCourses as $course): ?>
                    <article class="course-card">
                      <span class="course-code"><?= esc($course['course_code']) ?></span>
                      <h4><?= esc($course['course_name']) ?></h4>
                      <p class="course-meta">
                        Group <?= esc($course['course_group']) ?><br />
                        Lecturer: <?= esc($course['lecturer_name']) ?>
                      </p>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="empty-state">You are not enrolled in any courses yet.</div>
              <?php endif; ?>
            </section>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script src="../js/ui.js"></script>
</body>
</html>