<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$basePath = '../';
$role = 'lecturer';
$activePage = 'view_slots';
$pageTitle = 'View Slots';

$staff_no = trim((string) ($_SESSION['staff_no'] ?? ''));
$timezone = new DateTimeZone('Asia/Kuala_Lumpur');
$now = new DateTimeImmutable('now', $timezone);

if (!isset($_SESSION['staff_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

//retrieve slot that create by the lecturer
$query = "
    SELECT
        cs.*,
        course.course_code,
        course.course_name,
        cb.status,
        cb.matric_no,
        s.full_name,
        s.email AS student_email
    FROM consultation_slot AS cs
    LEFT JOIN consultation_booking AS cb ON cs.slot_id = cb.slot_id
    LEFT JOIN student AS s ON cb.matric_no = s.matric_no
    LEFT JOIN course ON cs.course_id = course.course_id
    WHERE cs.staff_no = ?
    ORDER BY cs.slot_date ASC, cs.start_time ASC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 's', $staff_no);
mysqli_stmt_execute($stmt);
$slots = mysqli_stmt_get_result($stmt);

$coursesResult = mysqli_query($conn, "SELECT course_id, course_code, course_name FROM course ORDER BY course_code ASC");
$courses = $coursesResult ? mysqli_fetch_all($coursesResult, MYSQLI_ASSOC) : [];

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Upcoming Consultations — Lecturer Portal</title>
  <link rel="icon" type="image/png" href="/student-consultation-booking-system/assets/icons/scbs.png">
  <link rel="stylesheet" href="../css/base.css" />
  <link rel="stylesheet" href="../css/slots.css" />
  <link rel="stylesheet" href="../css/consultations.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
  <div class="app-shell">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-wrapper">
      <?php include '../includes/topbar.php'; ?>

      <main class="content">
        <?php if (!empty($flashSuccess)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
          <div class="alert alert-error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <article class="panel">
          <div class="panel-header">
            <h3>Open Consultation Slots</h3>
            <a href="requests.php" class="link-btn">Review requests</a>
          </div>

          <div class="table-wrap">
            <?php if (empty($slots) || mysqli_num_rows($slots) === 0): ?>
              <div class="empty-state">
                <div class="empty-icon">📅</div>
                <h3>No open consultation slots found.</h3>
                <p>Open consultation slots will appear here.</p>
              </div>
              <p class="no-data"></p>
            <?php else: ?>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>No.</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Location / Platform</th>
                    <th>Status</th>
                    <th>Available</th>
                    <th>Type (F2F / Online)</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $list = 1; while ($slot = mysqli_fetch_assoc($slots)): ?>
                    <?php
                      $slotStart = new DateTimeImmutable($slot['slot_date'] . ' ' . $slot['start_time'], $timezone);
                      // Expired only if the start time has passed AND no student booked it
                      $isAvailable = (int) $slot['is_available'] === 1;
                      $isExpired = $isAvailable && ($slotStart <= $now);
                      $formattedDate = date('d/m/y', strtotime($slot['slot_date']));
                      $formattedStart = date('h:i A', strtotime($slot['start_time']));
                      $formattedEnd = date('h:i A', strtotime($slot['end_time']));
                      $bookingStatus = !empty($slot['status']) ? $slot['status'] : 'No booking';

                      $studentName = trim((string) ($slot['full_name'] ?? ''));
                      $studentMatric = trim((string) ($slot['matric_no'] ?? ''));
                      $studentEmail = trim((string) ($slot['student_email'] ?? ''));
                    ?>
                    <tr>
                      <td><?= $list++ ?></td>
                      <td><?= htmlspecialchars((string) $slot['course_code'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) $slot['course_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($formattedStart, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($formattedEnd, ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <?php if ($slot['consultation_type'] === 'Online'): ?>
                          <?php if (!empty($slot['meeting_link'])): ?>
                            <a class="link-btn" href="<?= htmlspecialchars((string) $slot['meeting_link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" style="text-decoration: underline;">
                              <?= htmlspecialchars((string) ($slot['location'] ?? 'Online'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                          <?php else: ?>
                            <?= htmlspecialchars((string) ($slot['location'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                          <?php endif; ?>
                        <?php else: ?>
                          <?= htmlspecialchars((string) ($slot['location'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if (!empty($slot['status'])): ?>
                          <span class="status-badge status-<?= htmlspecialchars(strtolower((string) $slot['status']), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $slot['status'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted">No booking</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($isExpired): ?>
                          <span class="status-badge status-rejected">Expired</span>
                        <?php else: ?>
                          <span class="status-badge status-<?= $isAvailable ? 'available' : 'not-available' ?>">
                            <?= $isAvailable ? 'Available' : 'Booked' ?>
                          </span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="type-badge <?= $slot['consultation_type'] === 'Online' ? 'type-online' : 'type-f2f' ?>">
                          <?= htmlspecialchars((string) $slot['consultation_type'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td>
                        <div class="action-btns">
                          <button
                            type="button"
                            class="btn btn-ghost btn-sm"
                            data-open-slot-details
                            data-course-code="<?= htmlspecialchars((string) $slot['course_code'], ENT_QUOTES, 'UTF-8') ?>"
                            data-course-name="<?= htmlspecialchars((string) $slot['course_name'], ENT_QUOTES, 'UTF-8') ?>"
                            data-date="<?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?>"
                            data-time="<?= htmlspecialchars($formattedStart . ' - ' . $formattedEnd, ENT_QUOTES, 'UTF-8') ?>"
                            data-type="<?= htmlspecialchars((string) $slot['consultation_type'], ENT_QUOTES, 'UTF-8') ?>"
                            data-location="<?= htmlspecialchars((string) ($slot['location'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>"
                            data-meeting-link="<?= htmlspecialchars((string) ($slot['meeting_link'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-status="<?= htmlspecialchars((string) $bookingStatus, ENT_QUOTES, 'UTF-8') ?>"
                            data-availability="<?= $isAvailable ? 'Available' : 'Booked' ?>"
                            data-student-name="<?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>"
                            data-student-matric="<?= htmlspecialchars($studentMatric, ENT_QUOTES, 'UTF-8') ?>"
                            data-student-email="<?= htmlspecialchars($studentEmail, ENT_QUOTES, 'UTF-8') ?>"
                          >View</button>

                          <?php if ($isAvailable): ?>
                            <button
                              type="button"
                              class="btn btn-primary btn-sm"
                              data-open-edit-slot
                              data-slot-id="<?= htmlspecialchars((string) $slot['slot_id'], ENT_QUOTES, 'UTF-8') ?>"
                              data-course-id="<?= htmlspecialchars((string) $slot['course_id'], ENT_QUOTES, 'UTF-8') ?>"
                              data-date="<?= htmlspecialchars((string) $slot['slot_date'], ENT_QUOTES, 'UTF-8') ?>"
                              data-start-time="<?= htmlspecialchars(substr((string) $slot['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                              data-end-time="<?= htmlspecialchars(substr((string) $slot['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                              data-type="<?= htmlspecialchars((string) $slot['consultation_type'], ENT_QUOTES, 'UTF-8') ?>"
                              data-location="<?= htmlspecialchars((string) ($slot['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                              data-meeting-link="<?= htmlspecialchars((string) ($slot['meeting_link'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            >Edit</button>

                            <form class="delete-slot-form" action="../actions/lecturer_delete_slot.php" method="POST" style="display: inline;">
                              <input type="hidden" name="slot_id" value="<?= (int) $slot['slot_id'] ?>" />
                              <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                            </form>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        </article>
      </main>
    </div>
  </div>

  <!-- View Slot Details Modal -->
  <div id="slotDetailsModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="slotDetailsTitle">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="slotDetailsTitle">Slot Details</h3>
        <button type="button" class="icon-btn" data-close-modal="slotDetailsModal" aria-label="Close modal">×</button>
      </div>
      <div class="consultation-details-grid">
        <div class="detail-item">
          <span class="detail-label">Course</span>
          <span class="detail-value" id="detailCourse"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Date</span>
          <span class="detail-value" id="detailDate"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Time</span>
          <span class="detail-value" id="detailTime"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Type</span>
          <span class="detail-value" id="detailType"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Location / Platform</span>
          <span class="detail-value" id="detailLocation"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Availability</span>
          <span class="detail-value" id="detailAvailability"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Booking Status</span>
          <span class="detail-value" id="detailStatus"></span>
        </div>
        <div class="detail-item">
          <span class="detail-label">Booked By</span>
          <span class="detail-value" id="detailStudentName">No booking yet</span>
        </div>
        <div class="detail-item hidden" id="detailStudentMatricWrap">
          <span class="detail-label">Matric No.</span>
          <span class="detail-value" id="detailStudentMatric"></span>
        </div>
        <div class="detail-item hidden" id="detailStudentEmailWrap">
          <span class="detail-label">Student Email</span>
          <a id="detailStudentEmail" href="#" class="link-btn" style="text-decoration: underline;"></a>
        </div>
        <div class="detail-item hidden" id="detailLinkWrap">
          <span class="detail-label">Meeting Link</span>
          <a id="detailLink" href="#" target="_blank" rel="noopener noreferrer" class="link-btn" style="text-decoration: underline;">Join Meeting</a>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-primary btn-sm" data-close-modal="slotDetailsModal">Close</button>
      </div>
    </div>
  </div>

  <!-- Edit Slot Modal -->
  <div id="editSlotModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="editSlotTitle">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="editSlotTitle">Edit Consultation Slot</h3>
        <button type="button" class="icon-btn" data-close-modal="editSlotModal" aria-label="Close modal">×</button>
      </div>
      <form class="edit-form" action="../actions/lecturer_edit_slot.php" method="POST">
        <input type="hidden" name="slot_id" id="editSlotId" value="" />

        <div class="form-group">
          <label for="editCourseCode">Course <span class="required">*</span></label>
          <select name="course_code" id="editCourseCode" required>
            <?php foreach ($courses as $course): ?>
              <option value="<?= htmlspecialchars((string) $course['course_id'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($course['course_code'] . ' — ' . $course['course_name'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="editSlotDate">Date <span class="required">*</span></label>
          <input type="date" name="slot_date" id="editSlotDate" min="<?= date('Y-m-d') ?>" required />
        </div>

        <div class="form-group">
          <label for="editStartTime">Start Time <span class="required">*</span></label>
          <input type="time" name="start_time" id="editStartTime" required />
        </div>

        <div class="form-group">
          <label for="editEndTime">End Time <span class="required">*</span></label>
          <input type="time" name="end_time" id="editEndTime" required />
        </div>

        <div class="form-group">
          <label for="editConsultationType">Type <span class="required">*</span></label>
          <select name="consultation_type" id="editConsultationType" required>
            <option value="Face-to-Face">Face-to-Face</option>
            <option value="Online">Online</option>
          </select>
        </div>

        <div class="form-group">
          <label for="editLocation">Location / Platform</label>
          <input type="text" name="location" id="editLocation" placeholder="e.g. Room 4.02 or Google Meet" />
        </div>

        <div class="form-group hidden" id="editMeetingLinkGroup">
          <label for="editMeetingLink">Meeting Link <span class="required">*</span></label>
          <input type="url" name="meeting_link" id="editMeetingLink" placeholder="https://meet.google.com/..." />
        </div>

        <div class="modal-actions">
          <button type="button" class="btn btn-ghost btn-sm" data-close-modal="editSlotModal">Cancel</button>
          <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../js/ui.js"></script>
  <script>
    document.addEventListener('click', function (event) {
      const btn = event.target.closest('[data-open-slot-details]');
      if (!btn) return;

      const studentName = (btn.dataset.studentName || '').trim();
      const studentMatric = (btn.dataset.studentMatric || '').trim();
      const studentEmail = (btn.dataset.studentEmail || '').trim();

      const nameEl = document.getElementById('detailStudentName');
      const matricWrap = document.getElementById('detailStudentMatricWrap');
      const matricEl = document.getElementById('detailStudentMatric');
      const emailWrap = document.getElementById('detailStudentEmailWrap');
      const emailEl = document.getElementById('detailStudentEmail');

      const hasStudent = studentName !== '' || studentMatric !== '' || studentEmail !== '';
      nameEl.textContent = hasStudent ? (studentName || '-') : 'No booking yet';

      if (studentMatric !== '') {
        matricEl.textContent = studentMatric;
        matricWrap.classList.remove('hidden');
      } else {
        matricEl.textContent = '';
        matricWrap.classList.add('hidden');
      }

      if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(studentEmail)) {
        emailEl.textContent = studentEmail;
        emailEl.href = 'mailto:' + studentEmail;
        emailWrap.classList.remove('hidden');
      } else {
        emailEl.textContent = '';
        emailEl.href = '#';
        emailWrap.classList.add('hidden');
      }
    });

    document.querySelectorAll('.edit-form').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();

        Swal.fire({
          title: 'Edit consultation slot?',
          text: 'This consultation slot will be edited.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, edit',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#2563eb',
          cancelButtonColor: '#6b7280'
        }).then(function (result) {
          if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      });
    });

    document.querySelectorAll('.delete-slot-form').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();

        Swal.fire({
          title: 'Delete Slot?',
          text: 'This slot will be deleted.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, delete slot',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#dc2626',
          cancelButtonColor: '#6b7280'
        }).then(function (result) {
          if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      });
    });

    <?php if ($flashSuccess !== ''): ?>
    Swal.fire({
      icon: 'success',
      title: 'Success!',
      text: <?= json_encode($flashSuccess, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
      showConfirmButton: false,
      confirmButtonColor: '#2563eb',
      timer: 1500,
      timerProgressBar: true
    });
    <?php elseif ($flashError !== ''): ?>
    Swal.fire({
      icon: 'error',
      title: 'Oops! Something went wrong',
      text: <?= json_encode($flashError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
      showConfirmButton: false,
      confirmButtonColor: '#dc2626'
    });
    <?php endif; ?>
  </script>
</body>
</html>