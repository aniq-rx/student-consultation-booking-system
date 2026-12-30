<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'lecturer';
$activePage = 'consultations';
$pageTitle = 'Upcoming Consultations';
// $pageSubtitle = 'View your scheduled consultations with students';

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
$consultations = [];

if ($staff_no !== '' && isset($conn) && $conn instanceof mysqli) {
    $sql = "SELECT 
              s.full_name AS student,
              s.matric_no,
              c.course_code AS course,
              c.course_name,
              c.course_group,
              cs.slot_id,
              cs.slot_date AS `date`,
              cs.start_time,
              cs.end_time,
              cs.consultation_type AS `type`,
              cs.location,
              cs.meeting_link,
              cb.reason,
              cb.lecturer_remarks
            FROM consultation_booking AS cb
            INNER JOIN consultation_slot AS cs ON cs.slot_id = cb.slot_id
            INNER JOIN student AS s ON s.matric_no = cb.matric_no
            INNER JOIN course AS c ON c.course_id = cs.course_id
            WHERE cs.staff_no = ? 
              AND cb.status = 'Approved'
              AND cs.slot_date >= CURDATE()
            ORDER BY cs.slot_date ASC, cs.start_time ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param('s', $staff_no);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $row['time'] = date('h:i A', strtotime($row['start_time'])) . ' - ' . date('h:i A', strtotime($row['end_time']));
                $row['date'] = date('Y-m-d', strtotime($row['date']));
                $consultations[] = $row;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Upcoming Consultations — Lecturer Portal</title>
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

        <?php if (empty($consultations)): ?>
          <div class="empty-state">
            <div class="empty-icon">📅</div>
            <h3>You have no upcoming consultations.</h3>
            <p>Upcoming approved consultations will appear here.</p>
          </div>
        <?php else: ?>
          <div class="slots-grid">
            <?php foreach ($consultations as $req): ?>
              <article class="slot-card">
                <div class="slot-top">
                  <div>
                    <div class="slot-lecturer">
                      <?= htmlspecialchars($req['student']) ?> (<?= htmlspecialchars($req['matric_no']) ?>)
                    </div>
                    <div class="slot-dept">
                      <?= htmlspecialchars($req['course']) ?> • <?= htmlspecialchars($req['date']) ?> • <?= htmlspecialchars($req['time']) ?>
                    </div>
                  </div>
                  <span class="status-badge status-approved">Upcoming</span>
                </div>

                <div class="slot-details">
                  <span><strong>Type:</strong> <?= htmlspecialchars($req['type']) ?></span>
                  <span>
                    <strong><?= $req['type'] === 'Online' ? 'Platform' : 'Location' ?>:</strong>
                    <?= htmlspecialchars($req['location']) ?>
                  </span>
                  <?php if (!empty($req['reason'])): ?>
                    <span><strong>Reason:</strong> <?= htmlspecialchars($req['reason']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($req['lecturer_remarks'])): ?>
                    <span><strong>Remarks:</strong> <?= htmlspecialchars($req['lecturer_remarks'] ?? 'No remarks') ?></span>
                  <?php endif; ?>
                </div>

                <div class="slot-footer">
                  <span class="type-badge <?= $req['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>">
                    <?= htmlspecialchars($req['type']) ?>
                  </span>

                  <?php if ($req['type'] === 'Online' && !empty($req['meeting_link'])): ?>
                    <a href="<?= htmlspecialchars($req['meeting_link']) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-primary btn-sm">
                      Join Consultation
                    </a>
                  <?php else: ?>
                    <span class="text-muted" style="font-size: 0.8rem;">Face-to-Face</span>
                  <?php endif; ?>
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