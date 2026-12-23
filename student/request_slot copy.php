<?php
session_start();
require_once '../config/db.php';
$basePath = '../';
$role = 'student';
$activePage = 'requests';
$pageTitle = 'Request Slot';
$redirectUrl = $_SESSION['redirect_url'] ?? 'request_slot.php';

if (!isset($_SESSION['matric_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

$matric_no = $_SESSION['matric_no'] ?? '';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? 'All';
$dateFilter = $_GET['date'] ?? '';

$timezone = new DateTimeZone('Asia/Kuala_Lumpur');
$now = new DateTimeImmutable('now', $timezone);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Request Slots — Student Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/slots.css" />
  <style>
    .coming-soon-panel {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 4rem 2rem;
      min-height: 360px;
      background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
      border: 1.5px dashed #cbd5e1;
      border-radius: 14px;
    }

    .coming-soon-icon {
      width: 68px;
      height: 68px;
      border-radius: 50%;
      background: #eff6ff;
      color: #2563eb;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 1.25rem;
      box-shadow: 0 6px 16px rgba(37, 99, 235, 0.12);
    }

    .coming-soon-badge {
      display: inline-block;
      padding: 0.3rem 0.85rem;
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: #1d4ed8;
      background-color: #dbeafe;
      border-radius: 999px;
      margin-bottom: 0.85rem;
    }

    .coming-soon-panel h2 {
      font-size: 1.5rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0 0 0.5rem;
    }

    .coming-soon-panel p {
      max-width: 440px;
      font-size: 0.95rem;
      line-height: 1.6;
      color: #64748b;
      margin: 0 0 1.75rem;
    }
  </style>
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($flashSuccess !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError !== ''): ?><div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

        <section class="panel coming-soon-panel" role="status">
          <div class="coming-soon-icon" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
          <span class="coming-soon-badge">Under Development</span>
          <h2>This Feature Will Be Available Soon</h2>
          <p>
            Custom consultation slot requests are currently being built. In the meantime, you can browse and book from existing lecturer consultation slots.
          </p>
          <a href="slots.php" class="btn btn-primary">Browse Available Slots</a>
        </section>
      </main>
    </div>
  </div>
</body>
</html>