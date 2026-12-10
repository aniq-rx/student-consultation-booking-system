<?php
session_start();
require_once __DIR__ . '/../config/db.php';
// TODO: Enforce lecturer session & include ../config/db.php
// if (($_SESSION['role'] ?? '') !== 'lecturer') { header("Location: ../login.php"); exit; }

$basePath = '../';
$role = 'lecturer';
$activePage = 'dashboard';
$pageTitle = 'Lecturer Dashboard';
// $pageSubtitle = 'Manage your consultation slots, review student requests, and view upcoming sessions';

if(!isset($_SESSION['staff_no'])) {
        echo "<script>
            alert('You must be logged in first');
            window.location.href='../index.php';
        </script>";
    exit();
    }
    
$topbarCta = ['label' => 'Create Slot', 'href' => 'slots.php'];

$name = $_SESSION['lecturer_name'] ?? 'Null';
$staff_no = $_SESSION['staff_no'] ?? 'Null';

$stmt = $conn->prepare("SELECT COUNT(*) AS pending_requests
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cs.staff_no = ? AND cb.status = 'Pending'");
$stmt->bind_param('s', $staff_no);
$stmt->execute();
$result = $stmt->get_result();
$pendingRequests = (int) ($result->fetch_assoc()['pending_requests'] ?? 0);
$stmt->close();

$stmt2 = $conn->prepare("SELECT COUNT(*) AS open_slots
            FROM consultation_slot cs
            WHERE cs.staff_no = ? AND cs.is_available = '1'");
$stmt2->bind_param('s', $staff_no);
$stmt2->execute();
$result = $stmt2->get_result();
$openSlots = (int) ($result->fetch_assoc()['open_slots'] ?? 0);
$stmt2->close();

$stmt3 = $conn->prepare("SELECT COUNT(*) AS completed
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cs.staff_no = ? AND cb.status = 'Completed'");
$stmt3->bind_param('s', $staff_no);
$stmt3->execute();
$result = $stmt3->get_result();
$completed = (int) ($result->fetch_assoc()['completed'] ?? 0);
$stmt3->close();

$stmt4 = $conn->prepare("SELECT COUNT(*) AS rejected
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cs.staff_no = ? AND cb.status = 'Rejected'");
$stmt4->bind_param('s', $staff_no);
$stmt4->execute();
$result = $stmt4->get_result();
$rejected = (int) ($result->fetch_assoc()['rejected'] ?? 0);
$stmt4->close();

$stmt5 = $conn->prepare("SELECT COUNT(*) AS approved
  FROM consultation_booking cb
  INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
  WHERE cs.staff_no = ? AND cb.status = 'Approved'");
$stmt5->bind_param('s', $staff_no);
$stmt5->execute();
$result = $stmt5->get_result();
$approved = (int) ($result->fetch_assoc()['approved'] ?? 0);
$stmt5->close();

$kpis = [
  'pending_requests' => $pendingRequests,
    'approved_requests' => $approved,
    'open_slots' => $openSlots,
    'completed' => $completed,
    'rejected' => $rejected
];
$navPill1 = $kpis['open_slots'];
$navPill2 = $kpis['pending_requests'];
$navPill3 = $kpis['approved_requests'];
$navPill4 = $kpis['completed'];
$navPill5 = $kpis['rejected'];

$upcomingStmt = $conn->prepare("SELECT cb.*, cs.*, s.full_name
  FROM consultation_booking cb
  INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
  INNER JOIN student s ON cb.matric_no = s.matric_no
  WHERE cs.staff_no = ? AND cb.status = 'Approved'
  ORDER BY cs.slot_date ASC, cs.start_time ASC
  LIMIT 2");
$upcomingStmt->bind_param('s', $staff_no);
$upcomingStmt->execute();
$upcomingSessions = $upcomingStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$upcomingStmt->close();

// $pendingPreview = [
//     ['request_id' => 301, 'student' => 'Nurul Izzah (294990)', 'course' => 'STIWK2014', 'date' => '2026-11-28', 'time' => '10:00 AM - 10:30 AM', 'type' => 'Online', 'topic' => 'Double Booking Validation Logic'],
//     ['request_id' => 302, 'student' => 'Faris Haikal (295211)', 'course' => 'STIWK2014', 'date' => '2026-11-29', 'time' => '03:00 PM - 03:30 PM', 'type' => 'Face-to-Face', 'topic' => 'Test Cases Documentation']
// ];

$pendingStmt = $conn->prepare("SELECT cb.*, cs.*, c.*, s.full_name
  FROM consultation_booking cb
  INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
  Inner JOIN course c ON cs.course_id = c.course_id
  INNER JOIN student s ON cb.matric_no = s.matric_no
  WHERE cs.staff_no = ? AND cb.status = 'Pending'
  ORDER BY cs.slot_date ASC, cs.start_time ASC
  LIMIT 2");
$pendingStmt->bind_param('s', $staff_no);
$pendingStmt->execute();
$pendingPreview = $pendingStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pendingStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Lecturer Dashboard — ConsultBook</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/dashboard.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <div class="welcome-banner banner-lecturer">
          <div>
            <span class="banner-tag">School of Computing • Lecturer Portal</span>
            <h2>Welcome, <?= htmlspecialchars($name ?? 'Null') ?></h2>
            <!-- <p>Publish new Face-to-Face or Online consultation slots, approve student requests, and mark completed sessions.</p> -->
           <p><?= "Staff No: " . htmlspecialchars($staffId ?? 'Null') ?></p>
          </div>
          <div class="banner-actions">
            <a href="slots.php" class="btn btn-light">Create New Slot</a>
            <a href="requests.php" class="btn btn-outline-light">Review Pending (<?= (int) $kpis['pending_requests'] ?>)</a>
          </div>
        </div>

        <div class="kpi-grid">
          <article class="kpi-card">
            <span class="kpi-label">Open Slots</span>
            <strong class="kpi-value"><?= (int) $kpis['open_slots'] ?></strong>
            <span class="kpi-foot text-primary">Available to students</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Pending Requests</span>
            <strong class="kpi-value"><?= (int) $kpis['pending_requests'] ?></strong>
            <span class="kpi-foot text-warning">Action required</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Approved Requests</span>
            <strong class="kpi-value"><?= (int) $kpis['approved_requests'] ?></strong>
            <span class="kpi-foot text-muted">Confirmed sessions</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Completed Sessions</span>
            <strong class="kpi-value"><?= (int) $kpis['completed'] ?></strong>
            <span class="kpi-foot text-success">This semester</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Rejected Requests</span>
            <strong class="kpi-value"><?= (int) $kpis['rejected'] ?></strong>
            <span class="kpi-foot text-alert">This semester</span>
          </article>
        </div>

        <div class="dashboard-grid">
          <!-- Upcoming Approved Consultations -->
          <article class="panel">
            <div class="panel-header">
              <h3>Upcoming Approved Consultations</h3>
              <!-- <button type="submit" class="btn btn-primary btn-sm">Approve</button>
              <a href="view_consultations.php?status=Approved" class="link-btn">Review All→</a> -->
              <form action="requests.php?status=Approved" method="POST">
                <input type="hidden" name="new_status" value="Approved" />
                <button type="submit" class="btn btn-primary btn-sm">Review All</button>
              </form>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
              <?php if (empty($upcomingSessions)): ?>
                <p class="text-muted">No upcoming approved consultations.</p>
              <?php else: ?>
                <?php foreach ($upcomingSessions as $consult): ?>
                  <!-- <?php
                    // $studentName = $consult['full_name'] ?? $consult['student'] ?? 'Student';
                    // $sessionType = $consult['type'] ?? $consult['consultation_type'] ?? 'Face-to-Face';
                    // $sessionDate = $consult['date'] ?? $consult['slot_date'] ?? 'Date unavailable';
                    // $sessionTime = $consult['time'] ?? $consult['slot_time'] ?? 'Time unavailable';
                    // $sessionTopic = $consult['topic'] ?? 'No topic provided';
                    // $sessionLocation = $consult['location'] ?? $consult['room'] ?? 'Location unavailable';
                  ?> -->
                  <div class="spotlight-box">
                    <div class="spotlight-header">
                      <span class="spotlight-lecturer"><?= htmlspecialchars($consult['full_name']) ?> (<?= htmlspecialchars($consult['matric_no']) ?>)</span>
                      <span class="type-badge <?= htmlspecialchars($consult['consultation_type']) === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($consult['consultation_type']) ?></span>
                    </div>
                    <div class="spotlight-meta">
                      <span><strong>Schedule:</strong> <?= htmlspecialchars($consult['slot_date']) ?> • <?= htmlspecialchars($consult['start_time']) ?></span>
                      <span><strong>Topic:</strong> <?= htmlspecialchars($consult['reason']) ?></span>
                      <span><strong><?= htmlspecialchars($consult['consultation_type']) === 'Online' ? 'Platform' : 'Location' ?>:</strong> <?= htmlspecialchars($consult['location']) ?></span>
                    </div>
                    <?php if (htmlspecialchars($consult['consultation_type']) === 'Online' && !empty($consult['meeting_link'])): ?>
                      <div class="spotlight-actions">
                        <a href="<?= htmlspecialchars($consult['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Start Meeting</a>
                        <button type="button" class="btn btn-ghost btn-sm" data-copy-link="<?= htmlspecialchars($consult['meeting_link']) ?>">Copy Link</button>                      
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </article>

          <!-- Pending Student Requests Queue -->
          <article class="panel">
            <div class="panel-header">
              <h3>Pending Student Requests</h3>
              <!-- <a href="requests.php?status=Pending" class="link-btn">Review all →</a> -->
               <form action="requests.php?status=Pending" method="POST">
                <input type="hidden" name="new_status" value="Approved" />
                <button type="submit" class="btn btn-primary btn-sm">Review All</button>
              </form>
            </div>
            <div class="table-wrap">
              <?php if (empty($pendingPreview)): ?>
                    <p class="text-muted">No pending student requests.</p>
                  <?php else: ?>
              <table class="data-table">
                <thead>
                  <tr><th>Student</th><th>Schedule</th><th>Type</th><th>Reason</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingPreview as $req): ?>
                      <tr>
                        <td><strong><?= htmlspecialchars($req['full_name']) ?> (<?= htmlspecialchars($req['matric_no']) ?>)</strong><br /><small class="text-muted"><?= htmlspecialchars($req['course_code']) ?> - <?= htmlspecialchars($req['course_name']) ?></small></td>
                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($req['slot_date']))) ?><br /><small class="text-muted"><?= htmlspecialchars(date('h:i A', strtotime($req['start_time']))) ?> - <?= htmlspecialchars(date('h:i A', strtotime($req['end_time']))) ?></small></td>
                        <td><span class="type-badge <?= $req['consultation_type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($req['consultation_type']) ?></span></td>
                        <td><?= htmlspecialchars($req['reason']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                </tbody>
              </table>
              <?php endif; ?>
            </div>
          </article>
        </div>
      </main>
    </div>
  </div>
  <script src="../js/ui.js"></script>
</body>
</html>
