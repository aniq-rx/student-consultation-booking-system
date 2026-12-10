<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$basePath = '../';
$role = 'admin';
$activePage = 'courses';
$pageTitle = 'All University Courses';
$pageSubtitle = 'View course ownership and student enrolment across the system';

$courseResult = $conn->query("SELECT c.course_id, c.course_code, c.course_name, c.course_group,
                                     l.full_name AS lecturer_name, l.staff_no,
                                     (SELECT COUNT(*) FROM enrollment e WHERE e.course_id = c.course_id) AS enrolled
                              FROM course c
                              JOIN lecturer l ON c.staff_no = l.staff_no
                              ORDER BY c.course_code, c.course_group");
$courses = $courseResult ? $courseResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>All Courses - Admin Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/admin.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <section class="panel">
          <div class="panel-header">
            <h3>Course Records (<?= count($courses) ?>)</h3>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>Code</th><th>Course Name</th><th>Group</th><th>Lecturer</th><th>Staff ID</th><th>Enrolled</th></tr>
              </thead>
              <tbody>
                <?php if (empty($courses)): ?>
                  <tr><td colspan="6" class="text-muted">No courses found.</td></tr>
                <?php else: ?>
                  <?php foreach ($courses as $course): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($course['course_code']) ?></strong></td>
                      <td><?= htmlspecialchars($course['course_name']) ?></td>
                      <td><?= htmlspecialchars($course['course_group']) ?></td>
                      <td><?= htmlspecialchars($course['lecturer_name']) ?></td>
                      <td><?= htmlspecialchars($course['staff_no']) ?></td>
                      <td><?= (int) $course['enrolled'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  </div>
  <script src="../js/ui.js"></script>
</body>
</html>
