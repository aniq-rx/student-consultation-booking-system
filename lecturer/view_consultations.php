<?php
session_start();
$basePath = '../';
$role = 'lecturer';
$activePage = 'consultations';
$pageTitle = 'Upcoming Consultations';
$pageSubtitle = 'View your scheduled consultations with students';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// TODO: Replace dummy consultations with a MySQL SELECT for this lecturer's upcoming approved bookings.
$consultations = [
  ['student' => 'Aina Sofea (294812)', 'course' => 'STIWK2014', 'date' => '2026-11-26', 'time' => '02:00 PM - 02:30 PM', 'type' => 'Online', 'location' => 'Google Meet', 'meeting_link' => 'https://meet.google.com/uum-se-201', 'topic' => 'D2 Software Design Review'],
  ['student' => 'Nurul Izzah (294990)', 'course' => 'STIWK2014', 'date' => '2026-11-28', 'time' => '10:00 AM - 10:30 AM', 'type' => 'Online', 'location' => 'Google Meet', 'meeting_link' => 'https://meet.google.com/uum-se-301', 'topic' => 'Double Booking Validation Logic'],
  ['student' => 'Faris Haikal (295211)', 'course' => 'STIWK2014', 'date' => '2026-11-29', 'time' => '03:00 PM - 03:30 PM', 'type' => 'Face-to-Face', 'location' => 'SOC Building, Room 4.02', 'meeting_link' => '', 'topic' => 'Test Cases Documentation'],
];
usort($consultations, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Booking Requests — Lecturer Portal</title>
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
                  <span class="consultation-topic"><?= htmlspecialchars($req['topic']) ?></span>
                  <span class="status-badge status-approved">Upcoming</span>
                  <span class="type-badge <?= $req['type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($req['type']) ?></span>
                </div>
                <div class="consultation-meta"><strong>Student:</strong> <?= htmlspecialchars($req['student']) ?> • <?= htmlspecialchars($req['course']) ?></div>
                <div class="consultation-meta"><strong>Schedule:</strong> <?= htmlspecialchars($req['date']) ?> • <?= htmlspecialchars($req['time']) ?> • <?= htmlspecialchars($req['location']) ?></div>
                <?php if ($req['meeting_link'] !== ''): ?>
                  <div class="consultation-meta"><strong>Meeting link:</strong> <a href="<?= htmlspecialchars($req['meeting_link']) ?>" target="_blank" rel="noopener noreferrer">Join consultation</a></div>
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
