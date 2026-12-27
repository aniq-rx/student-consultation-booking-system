<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$basePath = '../';
$role = 'admin';
$activePage = 'notifications';
$pageTitle = 'All Notifications';
$pageSubtitle = '';

// Handle delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete_one') {
        $notificationId = (int) ($_POST['notification_id'] ?? 0);
        if ($notificationId > 0) {
            $stmt = $conn->prepare("DELETE FROM notification WHERE notification_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $notificationId);
                if ($stmt->execute()) {
                    $_SESSION['flash_success'] = "Notification #{$notificationId} deleted.";
                } else {
                    $_SESSION['flash_error'] = 'Failed to delete notification.';
                }
                $stmt->close();
            } else {
                $_SESSION['flash_error'] = 'Database error while preparing delete.';
            }
        }
        header("Location: notifications.php");
        exit;
    }

    if ($action === 'delete_all') {
        if ($conn->query("DELETE FROM notification")) {
            $_SESSION['flash_success'] = 'All notifications deleted.';
        } else {
            $_SESSION['flash_error'] = 'Failed to delete all notifications.';
        }
        header("Location: notifications.php");
        exit;
    }
}

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$allNotifications = [];
$notificationsResult = $conn->query(
    "SELECT notification_id, recipient_role, recipient_id, message, is_read, created_at
     FROM notification
     ORDER BY notification_id ASC"
);
if ($notificationsResult) {
    $allNotifications = $notificationsResult->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>All Notifications - Admin Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/admin.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
          <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3>Notifications (<?= count($allNotifications) ?>)</h3>
            <?php if (!empty($allNotifications)): ?>
              <form id="deleteAllForm" method="POST" action="notifications.php">
                <input type="hidden" name="action" value="delete_all" />
                <button type="button" id="deleteAllBtn" class="btn btn-danger">Delete All Notifications</button>
              </form>
            <?php endif; ?>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Recipient Role</th>
                  <th>Recipient ID</th>
                  <th>Message</th>
                  <th>Status</th>
                  <th>Created At</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($allNotifications)): ?>
                  <tr><td colspan="7" class="text-muted">No notifications found.</td></tr>
                <?php else: ?>
                  <?php foreach ($allNotifications as $notification): ?>
                    <tr>
                      <td><strong><?= (int) ($notification['notification_id'] ?? 0) ?></strong></td>
                      <td><?= htmlspecialchars((string) ($notification['recipient_role'] ?? '')) ?></td>
                      <td><?= (($notification['recipient_id'] ?? null) === null || $notification['recipient_id'] === '') ? 'All' : htmlspecialchars((string) $notification['recipient_id']) ?></td>
                      <td><?= htmlspecialchars((string) ($notification['message'] ?? '')) ?></td>
                      <td><?= ((int) ($notification['is_read'] ?? 0) === 1) ? 'Read' : 'Unread' ?></td>
                      <td><?= htmlspecialchars((string) ($notification['created_at'] ?? '')) ?></td>
                      <td>
                        <form method="POST" action="notifications.php" style="display:inline;" onsubmit="return confirm('Delete this notification?');">
                          <input type="hidden" name="action" value="delete_one" />
                          <input type="hidden" name="notification_id" value="<?= (int) ($notification['notification_id'] ?? 0) ?>" />
                          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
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
  <script>
    const deleteAllBtn = document.getElementById('deleteAllBtn');
    const deleteAllForm = document.getElementById('deleteAllForm');

    if (deleteAllBtn && deleteAllForm) {
      deleteAllBtn.addEventListener('click', function () {
        Swal.fire({
          title: 'Delete all notifications?',
          text: 'This action cannot be undone.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Yes, delete all',
          cancelButtonText: 'Cancel'
        }).then((result) => {
          if (result.isConfirmed) {
            deleteAllForm.submit();
          }
        });
      });
    }

    <?php if ($flashSuccess !== ''): ?>
      Swal.fire({
        title: 'Deleted!',
        text: <?= json_encode($flashSuccess) ?>,
        icon: 'success',
        confirmButtonColor: '#3085d6'
      });
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
      Swal.fire({
        title: 'Error',
        text: <?= json_encode($flashError) ?>,
        icon: 'error',
        confirmButtonColor: '#d33'
      });
    <?php endif; ?>
  </script>
</body>
</html>