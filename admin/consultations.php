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
$pageSubtitle = 'Audit all student-lecturer consultation bookings across the system';

$statusFilter = $_GET['status'] ?? 'All';
$typeFilter = $_GET['type'] ?? 'All';

$sql = "SELECT cb.booking_id AS id, s.full_name AS student_name, s.matric_no,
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
    $sql .= " AND cb.status = ?";
    $types .= 's';
    $params[] = $statusFilter;
}
if ($typeFilter !== 'All') {
    $sql .= " AND cs.consultation_type = ?";
    $types .= 's';
    $params[] = $typeFilter;
}
$sql .= " ORDER BY cs.slot_date DESC, cs.start_time DESC";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$records = [];
while ($row = $result->fetch_assoc()) {
    $row['student'] = $row['student_name'] . ' (' . $row['matric_no'] . ')';
    $row['lecturer'] = $row['lecturer_name'];
    $row['course'] = $row['course_code'];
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
        <form action="consultations.php" method="GET" class="panel" style="margin-bottom: 20px;">
          <div class="admin-filter-row">
            <div class="form-group">
              <label for="status">Filter by Status</label>
              <select id="status" name="status">
                <?php foreach (['All', 'Pending', 'Approved', 'Completed', 'Rejected'] as $s): ?>
                  <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="type">Filter by Type</label>
              <select id="type" name="type">
                <?php foreach (['All', 'Online', 'Face-to-Face'] as $t): ?>
                  <option value="<?= $t ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group" style="flex-direction: row; gap: 8px; align-items: flex-end;">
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
                <tr><th>ID</th><th>Student</th><th>Lecturer</th><th>Course</th><th>Date & Time</th><th>Type</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($records as $r): ?>
                  <tr>
                    <td>#<?= (int) $r['id'] ?></td>
                    <td><strong><?= htmlspecialchars($r['student']) ?></strong></td>
                    <td><?= htmlspecialchars($r['lecturer']) ?></td>
                    <td><?= htmlspecialchars($r['course']) ?></td>
                    <td><?= htmlspecialchars($r['date']) ?> • <?= htmlspecialchars($r['time']) ?></td>
                    <td><span class="type-badge <?= $r['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($r['type']) ?></span></td>
                    <td><span class="status-badge status-<?= strtolower($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                  </tr>
                <?php endforeach; ?>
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
