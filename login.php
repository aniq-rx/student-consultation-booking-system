<?php
session_start();

$success =$_SESSION['login_success'] ?? '';
$error =$_SESSION['login_error'] ?? '';
$redirectUrl =$_SESSION['redirect_url'] ?? 'index.php';

unset($_SESSION['login_success'], $_SESSION['login_error'],$_SESSION['redirect_url']);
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
  <div class="login-shell">
    <!-- Left Interactive Intro Panel -->
    <section class="login-intro" aria-label="System Introduction">
      <div class="intro-bg-orb orb-1" aria-hidden="true"></div>
      <div class="intro-bg-orb orb-2" aria-hidden="true"></div>

      <div class="intro-content">
        <div class="intro-top">
          <span class="uum-pill">
            <span class="status-dot"></span>
            Universiti Utara Malaysia
          </span>
          <h1 class="intro-heading">Academic Consultations, <span>Simplified.</span></h1>
          <p class="intro-desc">
            Book, manage and track lecturer consultations in one place, no more back-and-forth emails or missed office hours.
          </p>
        </div>

        <!-- Interactive Role Switcher -->
        <div class="role-showcase">
          <div class="role-tabs" role="tablist" aria-label="Explore features by role">
            <button type="button" class="role-tab active" data-role="student" role="tab" aria-selected="true">
              For Students
            </button>
            <button type="button" class="role-tab" data-role="lecturer" role="tab" aria-selected="false">
              For Lecturers
            </button>
          </div>

          <ul class="feature-list" id="roleFeatureList">
            <li class="feature-item">
              <span class="feature-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
              </span>
              <div>
                <strong>Real-Time Slot Availability</strong>
                <p>Browse your lecturer's open consultation hours and book instantly.</p>
              </div>
            </li>
            <li class="feature-item">
              <span class="feature-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
              </span>
              <div>
                <strong>Live Status Tracking</strong>
                <p>Know immediately when your appointment is approved or rescheduled.</p>
              </div>
            </li>
            <li class="feature-item">
              <span class="feature-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
              </span>
              <div>
                <strong>Consultation History</strong>
                <p>Keep a clear record of past sessions, topics, and meeting notes.</p>
              </div>
            </li>
          </ul>
        </div>

        <div class="intro-footer">
          <div class="mini-stat">
            <strong>24/7</strong>
            <span>Online Access</span>
          </div>
          <div class="mini-stat">
            <strong>Fast</strong>
            <span>Slot Booking</span>
          </div>
          <div class="mini-stat">
            <strong>Secure</strong>
            <span>UUM Portal</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Right Login Form Panel -->
    <main class="login-card">
      <div class="login-header">
        <img
          src="/student-consultation-booking-system/assets/icons/scbs.png"
          alt="Student Consultation Booking System"
          class="login-logo"
        />
        <span class="brand-badge">SCBS Portal</span>
        <h2>Welcome Back</h2>
        <p class="login-subtitle" id="loginSubtitle">
          Sign in with your Student credentials to book or manage consultations.
        </p>
      </div>

      <form action="actions/login_process.php" method="POST" id="loginForm">
        <input type="hidden" name="form_type" value="login" />

        <div class="form-group">
          <label for="user_id_input">Username</label>
          <div class="input-with-icon">
            <span class="input-icon" aria-hidden="true">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            </span>
            <input
              type="text"
              id="user_id_input"
              name="username"
              value=""
              placeholder="e.g. abu_samad"
              autocomplete="username"
              required
            />
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="password-wrapper input-with-icon">
            <span class="input-icon" aria-hidden="true">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </span>
            <input
              type="password"
              id="password"
              name="password"
              value=""
              placeholder="Enter password"
              autocomplete="current-password"
              required
            />
            <button type="button" class="toggle-password-btn" data-toggle-password="password" aria-label="Show password">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
          <p class="caps-warning" id="capsWarning" aria-live="polite">Caps Lock is on</p>
        </div>

        <button type="submit" class="btn btn-primary btn-full login-submit-btn" id="loginSubmitBtn">
          <span class="btn-text">Sign In</span>
          <span class="btn-spinner" aria-hidden="true"></span>
        </button>
      </form>

      <p class="login-help-note">
        Student Consultation Booking System · Universiti Utara Malaysia
      </p>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="js/ui.js"></script>

  <!-- Interactive Login Page Enhancements -->
  <script>
    (function () {
      const roleData = {
        student: {
          subtitle: 'Sign in with your Student credentials to book or manage consultations.',
          placeholder: 'e.g. abu_samad',
          features: [
            {
              title: 'Real-Time Slot Availability',
              desc: "Browse your lecturer's open consultation hours and book instantly.",
              icon: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>'
            },
            {
              title: 'Live Status Tracking',
              desc: 'Know immediately when your appointment is approved or rescheduled.',
              icon: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>'
            },
            {
              title: 'Consultation History',
              desc: 'Keep a clear record of past sessions, topics, and meeting notes.',
              icon: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>'
            }
          ]
        },
        lecturer: {
          subtitle: 'Sign in with your Lecturer credentials to manage slots and student bookings.',
          placeholder: 'e.g. dr_ahmad',
          features: [
            {
              title: 'Flexible Schedule Control',
              desc: 'Publish weekly consultation slots and block busy hours effortlessly.',
              icon: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>'
            },
            {
              title: 'One-Click Booking Actions',
              desc: 'Review student consultation topics and approve or reschedule in seconds.',
              icon: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>'
            },
            {
              title: 'Organized Student Queue',
              desc: 'View upcoming consultations at a glance so every session stays on track.',
              icon: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>'
            }
          ]
        }
      };

      const tabs = document.querySelectorAll('.role-tab');
      const featureList = document.getElementById('roleFeatureList');
      const subtitleEl = document.getElementById('loginSubtitle');
      const usernameInput = document.getElementById('user_id_input');

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
          const role = tab.dataset.role;
          const config = roleData[role];
          if (!config) return;

          tabs.forEach((t) => {
            t.classList.remove('active');
            t.setAttribute('aria-selected', 'false');
          });
          tab.classList.add('active');
          tab.setAttribute('aria-selected', 'true');

          featureList.classList.add('is-switching');
          setTimeout(() => {
            featureList.innerHTML = config.features
              .map(
                (item) => `
                  <li class="feature-item">
                    <span class="feature-icon">${item.icon}</span>
                    <div>
                      <strong>${item.title}</strong>
                      <p>${item.desc}</p>
                    </div>
                  </li>
                `
              )
              .join('');
            featureList.classList.remove('is-switching');
          }, 140);

          subtitleEl.textContent = config.subtitle;
          usernameInput.placeholder = config.placeholder;
        });
      });

      // Caps Lock indicator on password input
      const passwordInput = document.getElementById('password');
      const capsWarning = document.getElementById('capsWarning');
      if (passwordInput && capsWarning) {
        const checkCaps = (e) => {
          if (e.getModifierState && e.getModifierState('CapsLock')) {
            capsWarning.classList.add('visible');
          } else {
            capsWarning.classList.remove('visible');
          }
        };
        passwordInput.addEventListener('keyup', checkCaps);
        passwordInput.addEventListener('keydown', checkCaps);
        passwordInput.addEventListener('blur', () => capsWarning.classList.remove('visible'));
      }

      // Loading feedback on submit
      const loginForm = document.getElementById('loginForm');
      const submitBtn = document.getElementById('loginSubmitBtn');
      if (loginForm && submitBtn) {
        loginForm.addEventListener('submit', () => {
          submitBtn.classList.add('is-loading');
          submitBtn.disabled = true;
        });
      }
    })();
  </script>

  <?php if ($success !== ''): ?>
  <script>
      Swal.fire({
          icon: 'success',
          title: 'Login Successful!',
          text: <?= json_encode($success, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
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