<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$basePath = '../';
$role = 'admin';
$activePage = 'consultations';
$pageTitle = 'All University Consultations';
// $pageSubtitle = 'Manage student-lecturer consultation bookings';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$statuses = ['Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'];
$statusFilter = $_GET['status'] ?? 'All';
$typeFilter = $_GET['type'] ?? 'All';
if (!in_array($statusFilter, array_merge(['All'], $statuses), true)) {
    $statusFilter = 'All';
}
if (!in_array($typeFilter, ['All', 'Online', 'Face-to-Face'], true)) {
    $typeFilter = 'All';
}

$students = $conn->query('SELECT matric_no, full_name FROM student ORDER BY full_name')->fetch_all(MYSQLI_ASSOC);
$availableSlots = $conn->query(
    "SELECT cs.slot_id, cs.slot_date, cs.start_time, cs.end_time, cs.consultation_type,
            c.course_code, c.course_name, l.full_name AS lecturer_name
     FROM consultation_slot cs
     JOIN course c ON c.course_id = cs.course_id
     JOIN lecturer l ON l.staff_no = cs.staff_no
     WHERE cs.is_available = 1
       AND NOT EXISTS (
           SELECT 1 FROM consultation_booking cb
           WHERE cb.slot_id = cs.slot_id
             AND cb.status NOT IN ('Rejected', 'Cancelled')
       )
     ORDER BY cs.slot_date, cs.start_time"
)->fetch_all(MYSQLI_ASSOC);

$editBookingId = (int) ($_GET['edit_booking'] ?? 0);
$editBooking = null;
if ($editBookingId > 0) {
    $editStmt = $conn->prepare(
        'SELECT booking_id, reason, status, lecturer_remarks
         FROM consultation_booking
         WHERE booking_id = ?'
    );
    $editStmt->bind_param('i', $editBookingId);
    $editStmt->execute();
    $editBooking = $editStmt->get_result()->fetch_assoc();
    $editStmt->close();
}

$sql = "SELECT cb.booking_id AS id, cb.reason, cb.lecturer_remarks, s.full_name AS student_name, s.matric_no,
               l.full_name AS lecturer_name, c.course_code, cs.slot_date AS date,
               cs.start_time, cs.consultation_type AS type, cb.status
        FROM consultation_booking cb
        JOIN student s ON cb.matric_no = s.matric_no
        JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
        JOIN lecturer l ON cs.staff_no = l.staff_no
        JOIN course c ON cs.course_id = c.course_id
        WHERE 1=1";
$params = [];
$types = '';
if ($statusFilter !== 'All') {
    $sql .= ' AND cb.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if ($typeFilter !== 'All') {
    $sql .= ' AND cs.consultation_type = ?';
    $types .= 's';
    $params[] = $typeFilter;
}
$sql .= ' ORDER BY cs.slot_date DESC, cs.start_time DESC';
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$records = [];
while ($row = $result->fetch_assoc()) {
    $row['student'] = $row['student_name'] . ' (' . $row['matric_no'] . ')';
    $row['time'] = date('h:i A', strtotime($row['start_time']));
    $records[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>All Consultations — Admin Portal</title>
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

        <section class="panel admin-section">
          <div class="panel-header">
            <h3>Create Consultation Booking</h3>
          </div>
          <form action="../actions/admin_save_consultation.php" method="POST" class="admin-form-grid">
            <div class="form-group">
              <label for="matric_no">Student <span class="required">*</span></label>
              <select id="matric_no" name="matric_no" required>
                <option value="">Select a student</option>
                <?php foreach ($students as $student): ?>
                  <option value="<?= htmlspecialchars($student['matric_no']) ?>"><?= htmlspecialchars($student['full_name'] . ' (' . $student['matric_no'] . ')') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="slot_id">Available Slot <span class="required">*</span></label>
              <select id="slot_id" name="slot_id" required>
                <option value="">Select a slot</option>
                <?php foreach ($availableSlots as $slot): ?>
                  <option value="<?= (int) $slot['slot_id'] ?>">
                    <?= htmlspecialchars($slot['course_code'] . ' — ' . $slot['lecturer_name'] . ', ' . $slot['slot_date'] . ' ' . date('h:i A', strtotime($slot['start_time'])) . ' (' . $slot['consultation_type'] . ')') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="reason">Reason / Topic <span class="required">*</span></label>
              <input type="text" id="reason" name="reason" minlength="5" maxlength="255" required />
            </div>
            <div class="form-group form-actions">
              <button type="submit" class="btn btn-primary">+ Create Booking</button>
            </div>
          </form>
          <?php if (empty($availableSlots)): ?><p class="text-muted admin-help">No consultation slots are currently available.</p><?php endif; ?>
        </section>

        <?php if ($editBookingId > 0): ?>
          <section class="panel admin-section">
            <div class="panel-header">
              <h3>Edit Consultation #<?= $editBookingId ?></h3>
              <a href="consultations.php?status=<?= urlencode($statusFilter) ?>&amp;type=<?= urlencode($typeFilter) ?>" class="btn btn-ghost btn-sm">Cancel</a>
            </div>
            <?php if ($editBooking): ?>
              <form action="../actions/admin_update_consultation.php" method="POST" class="admin-form-grid">
                <input type="hidden" name="booking_id" value="<?= (int) $editBooking['booking_id'] ?>" />
                <div class="form-group">
                  <label for="edit_status">Status <span class="required">*</span></label>
                  <select id="edit_status" name="status" required>
                    <?php foreach ($statuses as $status): ?>
                      <option value="<?= htmlspecialchars($status) ?>" <?= $editBooking['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="edit_reason">Reason / Topic <span class="required">*</span></label>
                  <input type="text" id="edit_reason" name="reason" minlength="5" maxlength="255" value="<?= htmlspecialchars($editBooking['reason']) ?>" required />
                </div>
                <div class="form-group">
                  <label for="lecturer_remarks">Remarks</label>
                  <input type="text" id="lecturer_remarks" name="lecturer_remarks" maxlength="255" value="<?= htmlspecialchars($editBooking['lecturer_remarks'] ?? '') ?>" />
                </div>
                <div class="form-group form-actions">
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
              </form>
            <?php else: ?>
              <p class="text-muted">The selected booking could not be found.</p>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <form action="consultations.php" method="GET" class="panel admin-section">
          <div class="admin-filter-row">
            <div class="form-group">
              <label for="status">Filter by Status</label>
              <select id="status" name="status">
                <?php foreach (array_merge(['All'], $statuses) as $status): ?>
                  <option value="<?= htmlspecialchars($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= htmlspecialchars($status) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="type">Filter by Type</label>
              <select id="type" name="type">
                <?php foreach (['All', 'Online', 'Face-to-Face'] as $type): ?>
                  <option value="<?= htmlspecialchars($type) ?>" <?= $typeFilter === $type ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group filter-actions">
              <button type="submit" class="btn btn-primary">Apply Filter</button>
              <a href="consultations.php" class="btn btn-ghost">Reset</a>
            </div>
          </div>
        </form>

        <section class="panel">
          <div class="panel-header">
            <h3>Consultation Records (<?= count($records) ?>)</h3>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>ID</th><th>Student</th><th>Lecturer</th><th>Course</th><th>Date &amp; Time</th><th>Type</th><th>Status</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr><td colspan="8" class="text-muted">No consultation bookings found.</td></tr>
                <?php else: ?>
                  <?php foreach ($records as $record): ?>
                    <tr>
                      <td>#<?= (int) $record['id'] ?></td>
                      <td><strong><?= htmlspecialchars($record['student']) ?></strong></td>
                      <td><?= htmlspecialchars($record['lecturer_name']) ?></td>
                      <td><?= htmlspecialchars($record['course_code']) ?></td>
                      <td><?= htmlspecialchars($record['date']) ?> • <?= htmlspecialchars($record['time']) ?></td>
                      <td><span class="type-badge <?= $record['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($record['type']) ?></span></td>
                      <td><span class="status-badge status-<?= strtolower($record['status']) ?>"><?= htmlspecialchars($record['status']) ?></span></td>
                      <td>
                        <div class="admin-actions">
                          <a href="consultations.php?status=<?= urlencode($statusFilter) ?>&amp;type=<?= urlencode($typeFilter) ?>&amp;edit_booking=<?= (int) $record['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                          <form action="../actions/admin_delete_consultation.php" method="POST" onsubmit="return confirm('Delete this consultation booking?');">
                            <input type="hidden" name="booking_id" value="<?= (int) $record['id'] ?>" />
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
      </main>
    </div>
  </div>
  <script src="../js/ui.js"></script>
</body>
</html>
