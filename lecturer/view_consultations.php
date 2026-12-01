<?php
  session_start();
  require_once __DIR__ . '/../config/db.php';
  $basePath = '../';
  $role = 'lecturer';
  $activePage = 'consultations';
  $pageTitle = 'Upcoming Consultations';
  $pageSubtitle = 'View your scheduled consultations with students';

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
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/consultations.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($flashSuccess !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError !== ''): ?><div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

        <div class="consultations-list">
          <?php if (empty($consultations)): ?>
            <p class="text-muted">You have no upcoming consultations.</p>
          <?php endif; ?>
          <?php foreach ($consultations as $req): ?>
            <article class="consultation-card">
              <div class="consultation-main">
                <div class="consultation-header">
                  <span class="consultation-topic"><?= htmlspecialchars(($req['course'] ?? '') . ' - ' . ($req['course_name'] ?? '')) ?></span>
                  <span class="status-badge status-approved">Upcoming</span>
                  <span class="type-badge <?= ($req['type'] ?? '') === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($req['type'] ?? '') ?></span>
                </div>
                <div class="consultation-meta"><strong>Student Name:</strong> <?= htmlspecialchars($req['student'] ?? '') ?></div>
                <div class="consultation-meta"><strong>Matric No:</strong> <?= htmlspecialchars($req['matric_no'] ?? '') ?></div>
                <div class="consultation-meta"><strong>Course:</strong> <?= htmlspecialchars($req['course'] ?? '') ?></div>
                <div class="consultation-meta"><strong>Date:</strong> <?= htmlspecialchars($req['date'] ?? '') ?></div>
                <div class="consultation-meta"><strong>Time:</strong> <?= htmlspecialchars($req['time'] ?? '') ?></div>
                <?php if (!empty($req['location'])): ?>
                  <div class="consultation-meta"><strong>Location:</strong> <?= htmlspecialchars($req['location']) ?></div>
                <?php endif; ?>
                <?php if (!empty($req['reason'])): ?>
                  <div class="consultation-meta"><strong>Student Reason:</strong> <?= htmlspecialchars($req['reason']) ?></div>
                <?php endif; ?>
                <?php if (!empty($req['lecturer_remarks'])): ?>
                  <div class="consultation-remark"><strong>Your Remark:</strong> <?= htmlspecialchars($req['lecturer_remarks']) ?></div>
                <?php endif; ?>
                <?php if (!empty($req['meeting_link'])): ?>
                  <div style="display: flex; justify-content: flex-end; margin-top: 12px;">
                    <a href="<?= htmlspecialchars($req['meeting_link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" role="button" style="display: inline-block; padding: 10px 18px; border-radius: 6px; background-color: #2563eb; color: #fff; font-weight: 600; text-decoration: none;">Join Consultation</a>
                  </div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </main>
    </div>
  </div>

  <script src="../js/ui.js"></script>
</body>
</html>