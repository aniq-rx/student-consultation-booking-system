<?php
session_start();

$basePath = '../';
$role = 'student';
$activePage = 'dashboard';
$pageTitle = 'Student Dashboard';
// $pageSubtitle = 'Track your consultation requests and upcoming academic sessions';
$topbarCta = ['label' => '+ Book Consultation', 'href' => 'slots.php'];

include '../config/db.php';

if(!isset($_SESSION['matric_no'])) {
        echo "<script>
            alert('You must be logged in first');
            window.location.href='../index.php';
        </script>";
    exit();
    }

// Store retrieved data into variables
$name = $_SESSION['student_name'] ?? 'Null';
$matricNo = $_SESSION['matric_no'] ?? 'Null';

// TODO: Replace dummy KPIs & lists with MySQL queries
$availablestmt = $conn->prepare("SELECT COUNT(DISTINCT cs.slot_id) AS available_slots
            FROM consultation_slot cs
            INNER JOIN enrollment e ON e.course_id = cs.course_id
            WHERE e.matric_no = ? AND cs.is_available = '1'");
$availablestmt->bind_param ('s', $matricNo);
$availablestmt->execute();
$result = $availablestmt->get_result();
$availableSlots = (int) ($result->fetch_assoc()['available_slots'] ?? 0);
$availablestmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS pending_requests
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cb.matric_no = ? AND cb.status = 'Pending'");
$stmt->bind_param('s', $matricNo);
$stmt->execute();
$result = $stmt->get_result();
$pendingRequests = (int) ($result->fetch_assoc()['pending_requests'] ?? 0);
$stmt->close();

$approvedstmt = $conn->prepare("SELECT COUNT(*) AS approved_requests
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cb.matric_no = ? AND cb.status = 'Approved'");
$approvedstmt->bind_param('s', $matricNo);
$approvedstmt->execute();
$result = $approvedstmt->get_result();
$approvedRequests = (int) ($result->fetch_assoc()['approved_requests'] ?? 0);
$approvedstmt->close();

$completedstmt = $conn->prepare("SELECT COUNT(*) AS completed_requests
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cb.matric_no = ? AND cb.status = 'Completed'");
$completedstmt->bind_param('s', $matricNo);
$completedstmt->execute();
$result = $completedstmt->get_result();
$completedRequests = (int) ($result->fetch_assoc()['completed_requests'] ?? 0);
$completedstmt->close();

$rejectedstmt = $conn->prepare("SELECT COUNT(*) AS rejected_requests
            FROM consultation_booking cb
            INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
            WHERE cb.matric_no = ? AND cb.status = 'Rejected'");
$rejectedstmt->bind_param('s', $matricNo);
$rejectedstmt->execute();
$result = $rejectedstmt->get_result();
$rejectedRequests = (int) ($result->fetch_assoc()['rejected_requests'] ?? 0);
$rejectedstmt->close();

$kpis = [
  'available' => $availableSlots,
  'pending' => $pendingRequests, 
  'approved' => $approvedRequests, 
  'completed' => $completedRequests,
  'rejected' => $rejectedRequests
  ];
$navPill1 = $kpis['available'];
$navPill2 = $kpis['pending'];
$navPill3 = $kpis['approved'];
$navPill4 = $kpis['completed'];
$navPill5 = $kpis['rejected'];

// $upcomingConsultation = [
//     'lecturer' => 'Dr. Nurul Huda',
//     'course' => 'STIWK2014',
//     'date' => '2026-11-26',
//     'time' => '02:00 PM - 02:30 PM',
//     'type' => 'Online',
//     'location' => 'Google Meet',
//     'meeting_link' => 'https://meet.google.com/uum-se-201',
//     'topic' => 'D2 Software Design Review (Use Case & ER Diagram)',
//     'status' => 'Approved'
// ];

$upcomingStmt = $conn->prepare("SELECT cb.*, cs.*, c.*, l.full_name
  FROM consultation_booking cb
  INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
  INNER JOIN lecturer l ON cs.staff_no = l.staff_no
  INNER JOIN course c ON cs.course_id = c.course_id
  WHERE cb.matric_no = ? AND cb.status = 'Approved'
  ORDER BY cs.slot_date ASC, cs.start_time ASC
  LIMIT 2");
$upcomingStmt->bind_param('s', $matricNo);
$upcomingStmt->execute();
$upcomingConsultation = $upcomingStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$upcomingStmt->close();

// $recentRequests = [
//     ['lecturer' => 'Dr. Nurul Huda', 'course' => 'STIWK2014', 'date' => '2026-11-26', 'time' => '02:00 PM - 02:30 PM', 'type' => 'Online', 'status' => 'Approved'],
//     ['lecturer' => 'Assoc. Prof. Dr. Hafizuddin', 'course' => 'STID3014', 'date' => '2026-11-28', 'time' => '04:00 PM - 04:30 PM', 'type' => 'Face-to-Face', 'status' => 'Pending'],
//     ['lecturer' => 'Dr. Syafiqah Roslan', 'course' => 'STIW2044', 'date' => '2026-11-20', 'time' => '11:00 AM - 11:30 AM', 'type' => 'Face-to-Face', 'status' => 'Completed'],
//     ['lecturer' => 'Dr. Amirul Hakim', 'course' => 'STIW3084', 'date' => '2026-11-22', 'time' => '10:00 AM - 10:30 AM', 'type' => 'Online', 'status' => 'Rejected']
// ];
$requestSlotStmt = $conn->prepare("SELECT cb.*, cs.*, c.*, l.full_name
  FROM consultation_booking cb
  INNER JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
  Inner JOIN course c ON cs.course_id = c.course_id
  INNER JOIN lecturer l ON cs.staff_no = l.staff_no
  WHERE cb.matric_no = ?
  ORDER BY cs.slot_date ASC, cs.start_time ASC LIMIT 4");
$requestSlotStmt->bind_param('s', $matricNo);
$requestSlotStmt->execute();
$bookingPreview = $requestSlotStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$requestSlotStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Student Dashboard — ConsultBook</title>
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
        <div class="welcome-banner banner-student">
          <div>
            <span class="banner-tag">Semester A261 • Student Portal</span>
            <h2>Welcome back, <?= htmlspecialchars($name) ?></h2>
            <!-- <p>Browse lecturer consultation slots, request online or face-to-face sessions, and track approval statuses in one place.</p> -->
            <p><?= "Matric: " . htmlspecialchars($matricNo ?? 'Null') ?></p>
          </div>
          <div class="banner-actions">
            <a href="slots.php" class="btn btn-light">Browse Open Slots</a>
            <a href="consultations.php" class="btn btn-outline-light">My Requests</a>
          </div>
        </div>

        <div class="kpi-grid">
          <article class="kpi-card">
            <span class="kpi-label">Available Slots</span>
            <strong class="kpi-value"><?= (int) $kpis['available'] ?></strong>
            <span class="kpi-foot text-primary">Open for booking</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Pending Approvals</span>
            <strong class="kpi-value"><?= (int) $kpis['pending'] ?></strong>
            <span class="kpi-foot text-warning">Awaiting lecturer review</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Approved Requests</span>
            <strong class="kpi-value"><?= (int) $kpis['approved'] ?></strong>
            <span class="kpi-foot text-success">Confirmed sessions</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Completed Sessions</span>
            <strong class="kpi-value"><?= (int) $kpis['completed'] ?></strong>
            <span class="kpi-foot text-muted">This semester</span>
          </article>
          <article class="kpi-card">
            <span class="kpi-label">Rejected Requests</span>
            <strong class="kpi-value"><?= (int) $kpis['rejected'] ?></strong>
            <span class="kpi-foot text-alert">This semester</span>
          </article>
        </div>

        <div class="dashboard-grid">
          <article class="panel">
            <div class="panel-header">
              <h3>Next Upcoming Consultation</h3>
              <span class="status-badge status-approved">Approved</span>
            </div>
            <?php if (empty($upcomingConsultation)): ?>
                <p class="text-muted">No upcoming approved consultations.</p>
              <?php else: ?>
                <?php foreach ($upcomingConsultation as $consult): ?>
                <div class="spotlight-box">
                  <div class="spotlight-header">
                    <span class="spotlight-lecturer"><?= htmlspecialchars($consult['full_name']) ?></span>
                    <span class="type-badge <?= $consult['consultation_type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($consult['consultation_type']) ?></span>
                  </div>
                  <div class="spotlight-meta">
                    <span><strong>Course:</strong> <?= htmlspecialchars($consult['course_code']) ?> <?= htmlspecialchars($consult['course_name']) ?></span>
                    <span><strong>Date:</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($consult['slot_date']))) ?></span>
                    <span><strong>Time:</strong> <?= htmlspecialchars(date('h:i A', strtotime($consult['start_time']))) ?> - <?= htmlspecialchars(date('h:i A', strtotime($consult['end_time']))) ?></span>
                    <span><strong>Remarks:</strong> <?= htmlspecialchars($consult['lecturer_remarks']) ?? 'No remarks provided.' ?></span>
                    <span><strong>Platform:</strong> <?= htmlspecialchars($consult['location']) ?></span>
                  </div>
                  <?php if (htmlspecialchars($consult['consultation_type']) === 'Online' && !empty($consult['meeting_link'])): ?>
                      <div class="spotlight-actions">
                        <a href="<?= htmlspecialchars($consult['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Join Meeting</a>
                        <button type="button" class="btn btn-ghost btn-sm" data-copy-link="<?= htmlspecialchars($consult['meeting_link']) ?>">Copy Link</button>                      
                      </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </article>

          <article class="panel">
            <div class="panel-header">
              <h3>Recent Consultation Requests</h3>
              <a href="consultations.php" class="link-btn">View all →</a>
            </div>
            <div class="table-wrap">
              <?php if (empty($bookingPreview)): ?>
                <p class="text-muted">No recent consultation requests.</p>
              <?php else: ?>
              <table class="data-table">
                <thead>
                  <tr><th>Lecturer</th><th>Schedule</th><th>Type</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($bookingPreview as $item): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($item['full_name']) ?></strong><br /><small class="text-muted"><?= htmlspecialchars($item['course_code']) ?> <?= htmlspecialchars($item['course_name']) ?></small></td>
                      <td><?= htmlspecialchars(date('d/m/Y', strtotime($item['slot_date']))) ?><br /><small class="text-muted"><?= htmlspecialchars(date('h:i A', strtotime($item['start_time']))) ?> - <?= htmlspecialchars(date('h:i A', strtotime($item['end_time']))) ?></small></td>
                      <td><span class="type-badge <?= $item['consultation_type'] === 'Online' ? 'type-online' : 'type-f2f' ?>"><?= htmlspecialchars($item['consultation_type']) ?></span></td>
                      <td><span class="status-badge status-<?= strtolower($item['status']) ?>"><?= htmlspecialchars($item['status']) ?></span></td>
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

  <div id="toastContainer" class="toast-container" aria-live="polite"></div>
  <script src="../js/ui.js"></script>
</body>
</html>
