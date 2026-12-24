<?php
/**
 * Role-Aware Shared Topbar (includes/topbar.php)
 */
$basePath = $basePath ?? '../';
$role = $role ?? 'student';
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$topbarCta = $topbarCta ?? null;

// Determine logged-in user ID based on role
$recipientId = match ($role) {
    'student'  => $_SESSION['matric_no'] ?? null,
    'lecturer' => $_SESSION['staff_no'] ?? null,
    'admin'    => $_SESSION['admin_id'] ?? null,
    default    => null,
};

// Determine profile URL based on role
$profileUrl = match ($role) {
    'student'  => $basePath . 'student/profile.php',
    'lecturer' => $basePath . 'lecturer/profile.php',
    default    => null,
};

$notifications = [];

if (isset($conn) && $recipientId) {
    $stmt = $conn->prepare("
        SELECT notification_id, message, is_read, created_at
        FROM notification
        WHERE recipient_role = ? AND recipient_id = ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->bind_param("ss", $role, $recipientId);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $notifications[] = [
            'id'      => $row['notification_id'],
            'message' => $row['message'],
            'time'    => date('d M, h:i A', strtotime($row['created_at'])),
            'unread'  => !(bool)$row['is_read'],
        ];
    }
}

$unreadCount = count(array_filter($notifications, fn($n) => !empty($n['unread'])));
?>
<header class="topbar">
  <div class="topbar-left">
    <button type="button" id="menuToggle" class="icon-btn mobile-only" aria-label="Toggle navigation">☰</button>
    <div>
      <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
      <p class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></p>
    </div>
  </div>

  <div class="topbar-right">
    <?php if ($topbarCta): ?>
      <a href="<?= htmlspecialchars($topbarCta['href']) ?>" class="btn btn-primary"><?= htmlspecialchars($topbarCta['label']) ?></a>
    <?php endif; ?>

    <div class="notif-wrapper">
      <button type="button" id="notifBtn" class="icon-btn" aria-label="Notifications" aria-expanded="false">
        <span aria-hidden="true">🔔</span>
        <?php if ($unreadCount > 0): ?>
          <span class="notif-badge"><?= $unreadCount ?></span>
        <?php endif; ?>
      </button>

      <div id="notifDropdown" class="notif-dropdown hidden" role="menu">
        <div class="notif-header">
          <span>Notifications</span>
          <span class="text-muted" style="font-size: 0.78rem;"><?= $unreadCount ?> unread</span>
        </div>
        <div class="notif-list">
          <?php foreach ($notifications as $notif): ?>
            <div class="notif-item <?= !empty($notif['unread']) ? 'unread' : '' ?>">
              <?= htmlspecialchars($notif['message']) ?>
              <span class="notif-time"><?= htmlspecialchars($notif['time']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <?php if ($profileUrl): ?>
      <a href="<?= htmlspecialchars($profileUrl) ?>" class="icon-btn" title="My Profile" aria-label="My Profile" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </a>
    <?php endif; ?>
  </div>
</header>