<?php
$basePath = $basePath ?? '../';
$role = $role ?? 'student';
$activePage = $activePage ?? 'dashboard';


$roleMeta = [
    'student' => [
        'portal' => 'Student Portal',
        'default_name' => 'Aina Sofea',
        'default_initials' => 'SP',
        'default_id_label' => 'Matric: 294812',
        'accent' => 'role-student',
        'links' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => '⊞', 'href' => 'student/dashboard.php', 'pill' => null],
            ['id' => 'slots', 'label' => 'Available Slots', 'icon' => '◷', 'href' => 'student/slots.php', 'pill' => $navPill1 ?? 0],
            ['id' => 'consultations', 'label' => 'My Consultations', 'icon' => '☰', 'href' => 'student/consultations.php', 'pill' => $navPill2 ?? 1],
            ['id' => 'requests', 'label' => 'Request Slot', 'icon' => '✓', 'href' => 'student/request_slot.php', 'pill' => null],
            // ['id' => 'profile', 'label' => 'Profile', 'icon' => '👤', 'href' => 'student/profile.php', 'pill' => null],
        ]
    ],
    'lecturer' => [
        'portal' => 'Lecturer Portal',
        'default_name' => 'Dr. Nurul Huda',
        'default_initials' => 'LP',
        'default_id_label' => 'Staff ID: LEC101',
        'accent' => 'role-lecturer',
        'links' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => '⊞', 'href' => 'lecturer/dashboard.php', 'pill' => null],
            ['id' => 'slots', 'label' => 'Add Slots', 'icon' => '◷', 'href' => 'lecturer/slots.php', 'pill' => $navPill1 ?? 5],
            ['id' => 'requests', 'label' => 'View Booking', 'icon' => '▣', 'href' => 'lecturer/requests.php', 'pill' => $navPill2 ?? 2],
            ['id' => 'view_slots', 'label' => 'View Slots', 'icon' => '☰', 'href' => 'lecturer/view_slots.php', 'pill' => $navPill1 ?? 5],
            ['id' => 'consultations', 'label' => 'Upcoming Consult', 'icon' => '✓', 'href' => 'lecturer/view_consultations.php', 'pill' => $navPill3 ?? 2],
            ['id' => 'request_slots', 'label' => 'View Request Slot', 'icon' => '▥', 'href' => 'lecturer/view_request.php', 'pill' => $navPill3 ?? 2],
            // ['id' => 'profile', 'label' => 'Profile', 'icon' => '👤', 'href' => 'lecturer/profile.php', 'pill' => null],
        ]
    ],
    'admin' => [
        'portal' => 'Admin Portal',
        'default_name' => 'System Administrator',
        'default_initials' => 'AD',
        'default_id_label' => 'Admin ID: ADM001',
        'accent' => 'role-admin',
        'links' => [
            ['id' => 'dashboard', 'label' => 'System Overview', 'icon' => '⊞', 'href' => 'admin/dashboard.php', 'pill' => null],
            ['id' => 'analytics', 'label' => 'Analytics', 'icon' => '▥', 'href' => 'admin/analytics.php', 'pill' => null],
            ['id' => 'users', 'label' => 'Manage Users', 'icon' => '👥', 'href' => 'admin/users.php', 'pill' => null],
            ['id' => 'consultations', 'label' => 'All Consultations', 'icon' => '☰', 'href' => 'admin/consultations.php', 'pill' => null],
            ['id' => 'courses', 'label' => 'All Courses', 'icon' => '📚', 'href' => 'admin/courses.php', 'pill' => null],
            ['id' => 'notifications', 'label' => 'All Notifications', 'icon' => '�', 'href' => 'admin/notifications.php', 'pill' => null],
        ]
    ]
];

$cfg = $roleMeta[$role] ?? $roleMeta['student'];

if ($role === 'lecturer') {
    $displayName     = $_SESSION['lecturer_name'] ?? $cfg['default_name'];
    $displayInitials = $_SESSION['lecturer_initials'] ?? $cfg['default_initials'];
    $displayIdLabel  = isset($_SESSION['staff_no']) 
                        ? 'Staff ID: ' . $_SESSION['staff_no'] 
                        : $cfg['default_id_label'];
} elseif ($role === 'admin') {
    $displayName     = $_SESSION['admin_name'] ?? $cfg['default_name'];
    $displayInitials = $_SESSION['admin_initials'] ?? $cfg['default_initials'];
    $displayIdLabel  = isset($_SESSION['admin_id']) 
                        ? 'Admin ID: ' . $_SESSION['admin_id'] 
                        : $cfg['default_id_label'];
} else {
    $displayName     = $_SESSION['student_name'] ?? $cfg['default_name'];
    $displayInitials = $_SESSION['student_initials'] ?? $cfg['default_initials'];
    $displayIdLabel  = isset($_SESSION['matric_no']) 
                        ? 'Matric: ' . $_SESSION['matric_no'] 
                        : $cfg['default_id_label'];
}

?>
<style>
    .sidebar-close { display: none; }
    @media (max-width: 768px) {
      .sidebar-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-left: auto;
        padding: 0.25rem 0.5rem;
        border: 0;
        background: transparent;
        color: inherit;
        font-size: 1.75rem;
        line-height: 1;
        cursor: pointer;
      }
    }
  </style>
<aside class="sidebar <?= $cfg['accent'] ?>" id="sidebar">
  <div class="sidebar-header">
    <img class="logo-mark" src="<?= htmlspecialchars($basePath) ?>assets/icons/scbs.png" alt="SCBS">
    <div>
      <div class="logo-title">Student Consultation Booking System</div>
      <div class="logo-subtitle"><?= htmlspecialchars($cfg['portal']) ?></div>
    </div>
    <button type="button" class="sidebar-close" aria-label="Close sidebar" onclick="document.getElementById('sidebar').classList.remove('open'); document.getElementById('menuToggle')?.setAttribute('aria-expanded', 'false');">&times;</button>
  </div>

  <nav class="sidebar-nav" aria-label="Primary navigation">
    <?php foreach ($cfg['links'] as $link): ?>
      <a href="<?= $basePath . $link['href'] ?>" class="nav-item <?= $activePage === $link['id'] ? 'active' : '' ?>">
        <span aria-hidden="true"><?= $link['icon'] ?></span>
        <span><?= htmlspecialchars($link['label']) ?></span>
        <?php if ($link['pill'] !== null): ?>
          <span class="nav-pill"><?= (int) $link['pill'] ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- Quick Role Switcher for Easy Testing During Development -->
  <!-- <div class="role-switcher">
    <div class="role-switcher-label">Dummy Role Switch</div>
    <div class="role-switcher-links">
      <a href="<?= $basePath ?>student/dashboard.php" class="<?= $role === 'student' ? 'active' : '' ?>">Student</a>
      <a href="<?= $basePath ?>lecturer/dashboard.php" class="<?= $role === 'lecturer' ? 'active' : '' ?>">Lecturer</a>
      <a href="<?= $basePath ?>admin/dashboard.php" class="<?= $role === 'admin' ? 'active' : '' ?>">Admin</a>
    </div>
  </div> -->

  <div class="sidebar-footer">
    <div class="student-card">
      <div class="avatar"><?= htmlspecialchars($displayInitials) ?></div>
      <div>
        <div class="student-name"><?= htmlspecialchars($displayName) ?></div>
        <div class="student-id"><?= htmlspecialchars($displayIdLabel) ?></div>
      </div>
    </div>
    <form id="logoutForm" action="<?= $basePath ?>actions/logout.php" method="POST">
      <button type="submit" class="btn btn-ghost btn-full">Sign Out</button>
    </form>
  </div>
</aside>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // Force reload if the user hits the browser Back button after logging out
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      window.location.reload();
    }
  });
  document.getElementById('logoutForm')?.addEventListener('submit', function (event) {
    event.preventDefault();
    Swal.fire({
      icon: 'warning',
      title: 'Sign out?',
      text: 'Are you sure you want to sign out?',
      showCancelButton: true,
      confirmButtonText: 'Sign Out',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#dc2626'
    }).then((result) => {
      if (result.isConfirmed) {
        HTMLFormElement.prototype.submit.call(this);
      }
    });
  });
</script>
