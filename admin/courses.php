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
// $pageSubtitle = 'Manage courses and student enrolments';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$lecturers = $conn->query('SELECT staff_no, full_name FROM lecturer ORDER BY full_name')->fetch_all(MYSQLI_ASSOC);
$students = $conn->query('SELECT matric_no, full_name FROM student ORDER BY full_name')->fetch_all(MYSQLI_ASSOC);

$editCourseId = (int) ($_GET['edit_course'] ?? 0);
$editCourse = null;
if ($editCourseId > 0) {
    $editStmt = $conn->prepare('SELECT course_id, staff_no, course_code, course_name, course_group FROM course WHERE course_id = ?');
    $editStmt->bind_param('i', $editCourseId);
    $editStmt->execute();
    $editCourse = $editStmt->get_result()->fetch_assoc();
    $editStmt->close();
}

$editEnrollmentId = (int) ($_GET['edit_enrollment'] ?? 0);
$editEnrollment = null;
if ($editEnrollmentId > 0) {
    $editStmt = $conn->prepare('SELECT enrollment_id, matric_no, course_id, enrollment_date FROM enrollment WHERE enrollment_id = ?');
    $editStmt->bind_param('i', $editEnrollmentId);
    $editStmt->execute();
    $editEnrollment = $editStmt->get_result()->fetch_assoc();
    $editStmt->close();
}

$courseResult = $conn->query(
    "SELECT c.course_id, c.course_code, c.course_name, c.course_group,
            l.full_name AS lecturer_name, l.staff_no,
            (SELECT COUNT(*) FROM enrollment e WHERE e.course_id = c.course_id) AS enrolled
     FROM course c
     JOIN lecturer l ON c.staff_no = l.staff_no
     ORDER BY c.course_code, c.course_group"
);
$courses = $courseResult->fetch_all(MYSQLI_ASSOC);

$enrollmentResult = $conn->query(
    "SELECT e.enrollment_id, e.enrollment_date, s.matric_no, s.full_name AS student_name,
            c.course_id, c.course_code, c.course_name, c.course_group
     FROM enrollment e
     JOIN student s ON e.matric_no = s.matric_no
     JOIN course c ON e.course_id = c.course_id
     ORDER BY c.course_code, c.course_group, s.full_name"
);
$enrollments = $enrollmentResult->fetch_all(MYSQLI_ASSOC);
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
        <?php if ($flashSuccess !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError !== ''): ?><div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

        <section class="panel admin-section" id="courses">
          <div class="panel-header">
            <h3><?= $editCourse ? 'Edit Course' : 'Add Course' ?></h3>
            <?php if ($editCourseId > 0): ?><a href="courses.php#courses" class="btn btn-ghost btn-sm">Cancel</a><?php endif; ?>
          </div>
          <?php if ($editCourseId > 0 && !$editCourse): ?>
            <p class="text-muted">The selected course could not be found.</p>
          <?php else: ?>
            <form action="../actions/admin_save_course.php" method="POST" class="admin-form-grid">
              <input type="hidden" name="course_id" value="<?= (int) ($editCourse['course_id'] ?? 0) ?>" />
              <div class="form-group">
                <label for="course_code">Course Code <span class="required">*</span></label>
                <input type="text" id="course_code" name="course_code" value="<?= htmlspecialchars($editCourse['course_code'] ?? '') ?>" required />
              </div>
              <div class="form-group">
                <label for="course_name">Course Name <span class="required">*</span></label>
                <input type="text" id="course_name" name="course_name" value="<?= htmlspecialchars($editCourse['course_name'] ?? '') ?>" required />
              </div>
              <div class="form-group">
                <label for="course_group">Group <span class="required">*</span></label>
                <input type="text" id="course_group" name="course_group" value="<?= htmlspecialchars($editCourse['course_group'] ?? '') ?>" required />
              </div>
              <div class="form-group">
                <label for="staff_no">Lecturer <span class="required">*</span></label>
                <select id="staff_no" name="staff_no" required>
                  <option value="">Select a lecturer</option>
                  <?php foreach ($lecturers as $lecturer): ?>
                    <option value="<?= htmlspecialchars($lecturer['staff_no']) ?>" <?= ($editCourse['staff_no'] ?? '') === $lecturer['staff_no'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($lecturer['full_name'] . ' (' . $lecturer['staff_no'] . ')') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group form-actions">
                <button type="submit" class="btn btn-primary"><?= $editCourse ? 'Save Course' : '+ Add Course' ?></button>
              </div>
            </form>
          <?php endif; ?>
        </section>

        <section class="panel admin-section">
          <div class="panel-header">
            <h3>Course Records (<?= count($courses) ?>)</h3>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>Code</th><th>Course Name</th><th>Group</th><th>Lecturer</th><th>Staff ID</th><th>Enrolled</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php if (empty($courses)): ?>
                  <tr><td colspan="7" class="text-muted">No courses found.</td></tr>
                <?php else: ?>
                  <?php foreach ($courses as $course): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($course['course_code']) ?></strong></td>
                      <td><?= htmlspecialchars($course['course_name']) ?></td>
                      <td><?= htmlspecialchars($course['course_group']) ?></td>
                      <td><?= htmlspecialchars($course['lecturer_name']) ?></td>
                      <td><?= htmlspecialchars($course['staff_no']) ?></td>
                      <td><?= (int) $course['enrolled'] ?></td>
                      <td>
                        <div class="admin-actions">
                          <a href="courses.php?edit_course=<?= (int) $course['course_id'] ?>#courses" class="btn btn-ghost btn-sm">Edit</a>
                          <form action="../actions/admin_delete_course.php" method="POST" onsubmit="return confirm('Delete this course? Courses with consultation slots cannot be deleted.');">
                            <input type="hidden" name="course_id" value="<?= (int) $course['course_id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="panel admin-section" id="enrollments">
          <div class="panel-header">
            <h3><?= $editEnrollment ? 'Edit Enrollment' : 'Enroll Student in Course' ?></h3>
            <?php if ($editEnrollmentId > 0): ?><a href="courses.php#enrollments" class="btn btn-ghost btn-sm">Cancel</a><?php endif; ?>
          </div>
          <?php if ($editEnrollmentId > 0 && !$editEnrollment): ?>
            <p class="text-muted">The selected enrollment could not be found.</p>
          <?php else: ?>
            <form action="../actions/admin_save_enrollment.php" method="POST" class="admin-form-grid">
              <input type="hidden" name="enrollment_id" value="<?= (int) ($editEnrollment['enrollment_id'] ?? 0) ?>" />
              <div class="form-group">
                <label for="matric_no">Student <span class="required">*</span></label>
                <select id="matric_no" name="matric_no" required>
                  <option value="">Select a student</option>
                  <?php foreach ($students as $student): ?>
                    <option value="<?= htmlspecialchars($student['matric_no']) ?>" <?= ($editEnrollment['matric_no'] ?? '') === $student['matric_no'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($student['full_name'] . ' (' . $student['matric_no'] . ')') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="enrollment_course_id">Course <span class="required">*</span></label>
                <select id="enrollment_course_id" name="course_id" required>
                  <option value="">Select a course</option>
                  <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['course_id'] ?>" <?= (int) ($editEnrollment['course_id'] ?? 0) === (int) $course['course_id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($course['course_code'] . ' — ' . $course['course_name'] . ' (' . $course['course_group'] . ')') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="enrollment_date">Enrollment Date <span class="required">*</span></label>
                <input type="date" id="enrollment_date" name="enrollment_date" value="<?= htmlspecialchars($editEnrollment['enrollment_date'] ?? date('Y-m-d')) ?>" required />
              </div>
              <div class="form-group form-actions">
                <button type="submit" class="btn btn-primary"><?= $editEnrollment ? 'Save Enrollment' : '+ Enroll Student' ?></button>
              </div>
            </form>
          <?php endif; ?>
        </section>

        <section class="panel admin-section">
          <div class="panel-header">
            <h3>Student Enrollments (<?= count($enrollments) ?>)</h3>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>Student</th><th>Course</th><th>Group</th><th>Enrollment Date</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php if (empty($enrollments)): ?>
                  <tr><td colspan="5" class="text-muted">No student enrollments found.</td></tr>
                <?php else: ?>
                  <?php foreach ($enrollments as $enrollment): ?>
                    <tr>
                      <td><?= htmlspecialchars($enrollment['student_name'] . ' (' . $enrollment['matric_no'] . ')') ?></td>
                      <td><strong><?= htmlspecialchars($enrollment['course_code']) ?></strong> — <?= htmlspecialchars($enrollment['course_name']) ?></td>
                      <td><?= htmlspecialchars($enrollment['course_group']) ?></td>
                      <td><?= htmlspecialchars($enrollment['enrollment_date']) ?></td>
                      <td>
                        <div class="admin-actions">
                          <a href="courses.php?edit_enrollment=<?= (int) $enrollment['enrollment_id'] ?>#enrollments" class="btn btn-ghost btn-sm">Edit</a>
                          <form action="../actions/admin_delete_enrollment.php" method="POST" onsubmit="return confirm('Remove this student enrollment?');">
                            <input type="hidden" name="enrollment_id" value="<?= (int) $enrollment['enrollment_id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                          </form>
                        </div>
                      </td>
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
