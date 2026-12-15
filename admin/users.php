<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$basePath = '../';
$role = 'admin';
$activePage = 'users';
$pageTitle = 'Manage Users';
// $pageSubtitle = 'Register new students or lecturers and manage existing accounts';

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$roleFilter = $_GET['role'] ?? 'All';
if (!in_array($roleFilter, ['All', 'Student', 'Lecturer', 'Admin'], true)) {
    $roleFilter = 'All';
}

$users = [];
$selectedRole = strtolower($roleFilter);
$queries = [
    'student' => ["SELECT matric_no AS code, full_name AS name, email, '' AS department FROM student ORDER BY full_name", 'student'],
    'lecturer' => ["SELECT staff_no AS code, full_name AS name, email, department FROM lecturer ORDER BY full_name", 'lecturer'],
    'admin' => ["SELECT admin_id AS code, full_name AS name, email, 'IT Services' AS department FROM admin ORDER BY full_name", 'admin']
];
foreach ($queries as $roleName => [$sql, $mappedRole]) {
    if ($roleFilter !== 'All' && $selectedRole !== $roleName) continue;
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['role'] = $mappedRole;
            $row['status'] = 'Active';
            $users[] = $row;
        }
    }
}

$editUser = null;
$editCode = trim($_GET['edit_user'] ?? '');
$editRole = strtolower($_GET['edit_role'] ?? '');
$userQueries = [
    'student' => 'SELECT matric_no AS code, full_name AS name, username, email, \'\' AS department FROM student WHERE matric_no = ?',
    'lecturer' => 'SELECT staff_no AS code, full_name AS name, username, email, department FROM lecturer WHERE staff_no = ?',
    'admin' => 'SELECT admin_id AS code, full_name AS name, username, email, \'\' AS department FROM admin WHERE admin_id = ?'
];
if ($editCode !== '' && isset($userQueries[$editRole])) {
    $editStmt = $conn->prepare($userQueries[$editRole]);
    $editStmt->bind_param('s', $editCode);
    $editStmt->execute();
    $editUser = $editStmt->get_result()->fetch_assoc();
    if ($editUser) {
        $editUser['role'] = $editRole;
    }
    $editStmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Manage Users — Admin Portal</title>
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

        <!-- Add New User Form -->
        <section class="panel" style="margin-bottom: 24px;">
          <div class="panel-header">
            <h3>Add New User Account</h3>
          </div>
          <form action="../actions/admin_add_user.php" method="POST" class="admin-form-grid" id="addUserForm">
            <div class="form-group">
              <label for="matric_or_staff_id"><span data-user-id-label>Matric / Staff ID</span> <span class="required">*</span></label>
              <input type="text" id="matric_or_staff_id" name="matric_or_staff_id" placeholder="e.g. 295300 or LEC108" required />
            </div>
            <div class="form-group">
              <label for="full_name">Full Name <span class="required">*</span></label>
              <input type="text" id="full_name" name="full_name" placeholder="e.g. Dr. Ahmad Faiz" required />
            </div>
            <div class="form-group">
              <label for="email">University Email <span class="required">*</span></label>
              <input type="email" id="email" name="email" value="@soc.uum.edu.my" placeholder="name@uum.edu.my" required />
            </div>
            <div class="form-group">
              <label for="username">Username <span class="required">*</span></label>
              <input type="text" id="username" name="username" placeholder="e.g. ahmad_faiz" required />
            </div>
            <div class="form-group" data-department-field>
              <label for="department">Department / Program</label>
              <input type="text" id="department" name="department" placeholder="e.g. Software Engineering" />
            </div>
            <div class="form-group">
              <label for="user_role">Role <span class="required">*</span></label>
              <select id="user_role" name="user_role">
                <option value="student">Student</option>
                <option value="lecturer">Lecturer</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="form-group" style="justify-content: flex-end;">
              <button type="submit" class="btn btn-primary">+ Register User</button>
            </div>
          </form>
        </section>

        <?php if ($editCode !== ''): ?>
          <section class="panel" style="margin-bottom: 24px;">
            <div class="panel-header">
              <h3>Edit User Details</h3>
              <a href="users.php?role=<?= urlencode($roleFilter) ?>" class="btn btn-ghost btn-sm">Cancel</a>
            </div>
            <?php if ($editUser): ?>
              <form action="../actions/admin_update_user.php" method="POST" class="admin-form-grid">
                <input type="hidden" name="user_code" value="<?= htmlspecialchars($editUser['code']) ?>" />
                <input type="hidden" name="user_role" value="<?= htmlspecialchars($editUser['role']) ?>" />
                <div class="form-group">
                  <label>Account ID</label>
                  <input type="text" value="<?= htmlspecialchars($editUser['code']) ?>" disabled />
                </div>
                <div class="form-group">
                  <label for="edit_full_name">Full Name <span class="required">*</span></label>
                  <input type="text" id="edit_full_name" name="full_name" value="<?= htmlspecialchars($editUser['name']) ?>" required />
                </div>
                <div class="form-group">
                  <label for="edit_email">University Email <span class="required">*</span></label>
                  <input type="email" id="edit_email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" required />
                </div>
                <div class="form-group">
                  <label for="edit_username">Username <span class="required">*</span></label>
                  <input type="text" id="edit_username" name="username" value="<?= htmlspecialchars($editUser['username']) ?>" required />
                </div>
                <?php if ($editUser['role'] === 'lecturer'): ?>
                  <div class="form-group">
                    <label for="edit_department">Department <span class="required">*</span></label>
                    <input type="text" id="edit_department" name="department" value="<?= htmlspecialchars($editUser['department']) ?>" required />
                  </div>
                <?php endif; ?>
                <div class="form-group" style="justify-content: flex-end;">
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
              </form>
            <?php else: ?>
              <p class="text-muted">The selected account could not be found.</p>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <!-- Filter & Users Table -->
        <section class="panel">
          <div class="panel-header">
            <h3>Registered Users</h3>
            <div class="role-filter-links">
              <?php foreach (['All', 'Student', 'Lecturer', 'Admin'] as $r): ?>
                <a href="users.php?role=<?= urlencode($r) ?>" class="btn btn-sm <?= $roleFilter === $r ? 'btn-primary' : 'btn-ghost' ?>"><?= $r ?></a>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>ID</th><th>Name & Email</th><th>Role</th><th>Department</th><th>Status</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($u['code']) ?></strong></td>
                    <td><?= htmlspecialchars($u['name']) ?><br /><small class="text-muted"><?= htmlspecialchars($u['email']) ?></small></td>
                    <td><span class="type-badge <?= $u['role'] === 'lecturer' ? 'type-online' : 'type-f2f' ?>"><?= ucfirst(htmlspecialchars($u['role'])) ?></span></td>
                    <td><?= htmlspecialchars($u['department']) ?></td>
                    <td><span class="status-badge status-approved"><?= htmlspecialchars($u['status']) ?></span></td>
                    <td>
                      <div class="admin-actions">
                        <a href="users.php?role=<?= urlencode($roleFilter) ?>&amp;edit_role=<?= urlencode($u['role']) ?>&amp;edit_user=<?= urlencode($u['code']) ?>" class="btn btn-ghost btn-sm">Edit</a>
                        <?php if ($u['role'] !== 'admin'): ?>
                          <form action="../actions/admin_delete_user.php" method="POST" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="user_code" value="<?= htmlspecialchars($u['code']) ?>" />
                            <input type="hidden" name="user_role" value="<?= htmlspecialchars($u['role']) ?>" />
                            <button type="submit" class="btn btn-ghost btn-sm">Remove</button>
                          </form>
                        <?php else: ?>
                          <span class="text-muted" style="font-size: 0.8rem;">Protected</span>
                        <?php endif; ?>
                      </div>
                    </td>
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
  <script>
    const addUserRole = document.getElementById('user_role');
    const addUserId = document.getElementById('matric_or_staff_id');
    const departmentField = document.querySelector('[data-department-field]');
    const roleLabels = {
      student: ['Matric Number', 'e.g. 295300'],
      lecturer: ['Staff Number', 'e.g. LEC108'],
      admin: ['Admin ID', 'e.g. ADM001']
    };
    function updateAddUserFields() {
      const selectedRole = addUserRole.value;
      const label = roleLabels[selectedRole];
      document.querySelector('[data-user-id-label]').textContent = label[0];
      addUserId.placeholder = label[1];
      departmentField.hidden = selectedRole !== 'lecturer';
      departmentField.querySelector('input').required = selectedRole === 'lecturer';
    }
    addUserRole.addEventListener('change', updateAddUserFields);
    updateAddUserFields();
  </script>
  <!-- SweetAlert2 CDN -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <?php if ($flashSuccess !== ''): ?>
  <script>
      Swal.fire({
          icon: 'success',
          title: 'Add user successfully!',
          text: <?= json_encode($flashSuccess, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
          confirmButtonText: 'Okey!',
          confirmButtonColor: '#2563eb'
      });
  </script>

  <?php elseif ($flashError !== ''): ?>
  <script>
      Swal.fire({
          icon: 'error',
          title: 'Oops! Something went wrong',
          text: <?= json_encode($flashError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
          confirmButtonText: 'Try Again',
          confirmButtonColor: '#dc2626'
      });
  </script>
  <?php endif; ?>
</body>
</html>
