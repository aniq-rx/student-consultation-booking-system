<?php
session_start();

$success = $_SESSION['login_success'] ?? '';
$error = $_SESSION['login_error'] ?? '';
$redirectUrl = $_SESSION['redirect_url'] ?? 'index.php';

unset($_SESSION['login_success'], $_SESSION['login_error'], $_SESSION['redirect_url']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In | Student Consultation Booking System</title>
  <link rel="stylesheet" href="css/base.css" />
  <link rel="stylesheet" href="css/login.css" />
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
</head>
<body class="login-body">
  <main class="login-card">
    <img src="/student-consultation-booking-system/assets/icons/scbs.png" alt="Student Consultation Booking System" style="display: block; width: 80px; height: 80px; margin: 0 auto 16px; object-fit: contain;" />
    <h3 style="text-align: center;">Universiti Utara Malaysia</h3>
    <h2 style="text-align: center;">Student Consultation Booking System</h2>
    <p class="login-subtitle" style="text-align: center;">Sign in as a Student or Lecturer to access your consultation.</p>

    <form action="actions/login_process.php" method="POST">
      <input type="hidden" name="form_type" value="login" />
      <div class="form-group">
        <label for="user_id_input">Username</label>
        <input type="text" id="user_id_input" name="username" value="" placeholder="e.g. abu_samad" required />
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="password-wrapper">
          <input type="password" id="password" name="password" value="" placeholder="Enter password" required />
          <button type="button" class="toggle-password-btn" data-toggle-password="password" aria-label="Show password">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Sign In</button>
    </form>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="js/ui.js"></script>

  <?php if ($success !== ''): ?>
  <script>
      Swal.fire({
          icon: 'success',
          title: 'Login Successful!',
          text: <?= json_encode($success, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
          // confirmButtonText: 'Continue',
          showConfirmButton: false,
          confirmButtonColor: '#2563eb',
          timer: 1700,
          timerProgressBar: true
      }).then(() => {
          window.location.href = <?= json_encode($redirectUrl) ?>;
      });
  </script>
  <?php elseif ($error !== ''): ?>
  <script>
      Swal.fire({
          icon: 'error',
          title: 'Login Failed!',
          text: <?= json_encode($error, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
          confirmButtonText: 'Try Again',
          confirmButtonColor: '#dc2626'
      });
  </script>
  <?php endif; ?>
</body>

</html>