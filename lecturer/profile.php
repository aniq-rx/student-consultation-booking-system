<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['staff_no']) || ($_SESSION['role'] ?? '') !== 'lecturer') {
    echo "<script>
        alert('You must be logged in as a lecturer first.');
        window.location.href='../login.php';
    </script>";
    exit();
}

$basePath = '../';
$role = 'lecturer';
$activePage = 'profile';
$pageTitle = 'My Profile';
$pageSubtitle = 'Manage your lecturer details, office location, and assigned courses';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$staffNo = $_SESSION['staff_no'];
$lecturer = null;
$assignedCourses = [];

// Fetch lecturer details
$stmt = $conn->prepare("SELECT staff_no, full_name, username, email, department, office_location FROM lecturer WHERE staff_no = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('s', $staffNo);
    if ($stmt->execute()) {
        $lecturer = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
}

// Fetch assigned courses with student count and open slot count
$sql = "SELECT c.course_id, c.course_code, c.course_name, c.course_group,
               (SELECT COUNT(*) FROM enrollment e WHERE e.course_id = c.course_id) AS student_count,
               (SELECT COUNT(*) FROM consultation_slot cs WHERE cs.course_id = c.course_id AND cs.staff_no = c.staff_no AND cs.is_available = 1) AS open_slots
        FROM course c
        WHERE c.staff_no = ?
        ORDER BY c.course_code ASC, c.course_group ASC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param('s', $staffNo);
    if ($stmt->execute()) {
        $assignedCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $flashError = 'Unable to load assigned courses.';
    }
    $stmt->close();
}

// Sidebar nav pill counts
$s1 = $conn->prepare("SELECT COUNT(*) AS cnt FROM consultation_slot WHERE staff_no = ? AND is_available = 1");
$s1->bind_param('s', $staffNo);
$s1->execute();
$navPill1 = (int) ($s1->get_result()->fetch_assoc()['cnt'] ?? 0);
$s1->close();

$s2 = $conn->prepare("SELECT COUNT(*) AS cnt
                      FROM consultation_booking cb
                      INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
                      WHERE cs.staff_no = ? AND cb.status = 'Pending'");
$s2->bind_param('s', $staffNo);
$s2->execute();
$navPill2 = (int) ($s2->get_result()->fetch_assoc()['cnt'] ?? 0);
$s2->close();

$s3 = $conn->prepare("SELECT COUNT(*) AS cnt
                      FROM consultation_booking cb
                      INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
                      WHERE cs.staff_no = ? AND cb.status = 'Approved'");
$s3->bind_param('s', $staffNo);
$s3->execute();
$navPill3 = (int) ($s3->get_result()->fetch_assoc()['cnt'] ?? 0);
$s3->close();

if (!$lecturer && $flashError === '') {
    $flashError = 'Unable to load your lecturer details.';
}

function esc(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$fullName = $lecturer['full_name'] ?? ($_SESSION['lecturer_name'] ?? 'Lecturer');
$username = $lecturer['username'] ?? '-';
$email = $lecturer['email'] ?? '';
$department = $lecturer['department'] ?? '';
$officeLocation = $lecturer['office_location'] ?? '';

$cleaned = preg_replace('/\b(Assoc\.|Prof\.|Dr\.|Ts\.|Ir\.|Mr\.|Ms\.|Mrs\.)\s*/i', '', trim($fullName));
$parts = preg_split('/\s+/', trim($cleaned));
$initials = '';
foreach (array_slice($parts, 0, 2) as $p) {
    if ($p !== '') $initials .= strtoupper($p[0]);
}
$initials = $initials ?: 'LC';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile — Lecturer Portal</title>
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
          <!-- Left: Lecturer Summary Card -->
          <aside class="profile-card">
            <div class="profile-avatar lecturer"><?= esc($initials) ?></div>
            <h2 class="profile-name"><?= esc($fullName) ?></h2>
            <div class="profile-id-badge">Staff ID: <?= esc($staffNo) ?></div>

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
                <span class="detail-value"><?= esc($department ?: 'Not set') ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Office</span>
                <span class="detail-value"><?= esc($officeLocation ?: 'Not set') ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Courses Taught</span>
                <span class="detail-value"><?= count($assignedCourses) ?></span>
              </div>
            </div>
          </aside>

          <!-- Right: Forms & Assigned Courses -->
          <div class="profile-main">
            <!-- Edit Profile Details -->
            <section class="panel">
              <div class="panel-header">
                <h3>Lecturer Information</h3>
              </div>
              <form action="../actions/update_profile.php" method="POST">
                <input type="hidden" name="action_type" value="update_info" />
                <div class="form-grid-2">
                  <div class="form-group">
                    <label for="staff_no">Staff ID</label>
                    <input type="text" id="staff_no" value="<?= esc($staffNo) ?>" disabled />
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
                  <div class="form-group">
                    <label for="department">Department <span class="required">*</span></label>
                    <input type="text" id="department" name="department" value="<?= esc($department) ?>" required />
                  </div>
                  <div class="form-group">
                    <label for="office_location">Office Location <span class="required">*</span></label>
                    <input type="text" id="office_location" name="office_location" value="<?= esc($officeLocation) ?>" placeholder="e.g. SOC Building, Room 4.02" required />
                  </div>
                </div>
                <div class="form-actions">
                  <button type="submit" class="btn btn-teal">Save Changes</button>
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
                  <button type="submit" class="btn btn-teal">Update Password</button>
                </div>
              </form>
            </section>

            <!-- Assigned Courses -->
            <section class="panel">
              <div class="panel-header">
                <h3>Assigned Courses</h3>
                <span class="text-muted" style="font-size: 0.85rem;">
                  <?= count($assignedCourses) ?> course<?= count($assignedCourses) === 1 ? '' : 's' ?>
                </span>
              </div>

              <?php if (count($assignedCourses) > 0): ?>
                <div class="course-grid">
                  <?php foreach ($assignedCourses as $course): ?>
                    <article class="course-card">
                      <span class="course-code lecturer"><?= esc($course['course_code']) ?></span>
                      <h4><?= esc($course['course_name']) ?></h4>
                      <p class="course-meta">
                        Group <?= esc($course['course_group']) ?><br />
                        <?= (int) $course['student_count'] ?> enrolled student<?= ((int) $course['student_count'] === 1) ? '' : 's' ?> •
                        <?= (int) $course['open_slots'] ?> open slot<?= ((int) $course['open_slots'] === 1) ? '' : 's' ?>
                      </p>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="empty-state">No courses are currently assigned to your account.</div>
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