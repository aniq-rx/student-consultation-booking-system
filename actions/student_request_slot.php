<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['matric_no'])) {
    echo "<script>
        alert('You must be logged in first');
        window.location.href='../index.php';
    </script>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/request_slot.php');
    exit();
}

$matric_no = $_SESSION['matric_no'];
$redirectUrl = '../student/request_slot.php'; // Adjust path if your page is in a different folder

$timezone = new DateTimeZone('Asia/Kuala_Lumpur');
$now = new DateTimeImmutable('now', $timezone);

$courseId = (int) ($_POST['course_id'] ?? 0);
$requestedDate = trim($_POST['requested_date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$consultationType = $_POST['consultation_type'] ?? '';
$reason = trim($_POST['reason'] ?? '');

if ($courseId <= 0 || $requestedDate === '' || $startTime === '' || $endTime === '' || $reason === '') {
    $_SESSION['flash_error'] = 'Please fill in all required fields.';
    header("Location: {$redirectUrl}");
    exit();
}

if (!in_array($consultationType, ['Face-to-Face', 'Online'], true)) {
    $_SESSION['flash_error'] = 'Invalid consultation type selected.';
    header("Location: {$redirectUrl}");
    exit();
}

$startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $requestedDate . ' ' . $startTime, $timezone);
$endDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $requestedDate . ' ' . $endTime, $timezone);

if (!$startDt || !$endDt) {
    $_SESSION['flash_error'] = 'Invalid date or time format.';
    header("Location: {$redirectUrl}");
    exit();
}

if ($startDt <= $now) {
    $_SESSION['flash_error'] = 'Requested date and start time must be in the future.';
    header("Location: {$redirectUrl}");
    exit();
}

if ($endDt <= $startDt) {
    $_SESSION['flash_error'] = 'End time must be later than start time.';
    header("Location: {$redirectUrl}");
    exit();
}

// Verify student is enrolled in the selected course and get staff_no
$courseStmt = $conn->prepare("
    SELECT c.course_id, c.course_code, c.staff_no
    FROM enrollment e
    INNER JOIN course c ON e.course_id = c.course_id
    WHERE e.matric_no = ? AND c.course_id = ?
    LIMIT 1
");
$courseStmt->bind_param('si', $matric_no, $courseId);
$courseStmt->execute();
$courseRow = $courseStmt->get_result()->fetch_assoc();
$courseStmt->close();

if (!$courseRow) {
    $_SESSION['flash_error'] = 'You can only request consultations for courses you are enrolled in.';
    header("Location: {$redirectUrl}");
    exit();
}

$startTimeSql = $startDt->format('H:i:s');
$endTimeSql = $endDt->format('H:i:s');

// Prevent overlapping requests by the same student
$overlapStmt = $conn->prepare("
    SELECT request_id
    FROM consultation_request
    WHERE matric_no = ?
      AND requested_date = ?
      AND start_time < ?
      AND end_time > ?
    LIMIT 1
");
$overlapStmt->bind_param('ssss', $matric_no, $requestedDate, $endTimeSql, $startTimeSql);
$overlapStmt->execute();
$hasOverlap = $overlapStmt->get_result()->num_rows > 0;
$overlapStmt->close();

if ($hasOverlap) {
    $_SESSION['flash_error'] = 'You already have a request that overlaps with this date and time.';
    header("Location: {$redirectUrl}");
    exit();
}

$staffNo = $courseRow['staff_no'];

// Insert consultation request
$insertStmt = $conn->prepare("
    INSERT INTO consultation_request
        (matric_no, course_id, staff_no, requested_date, start_time, end_time, consultation_type, reason)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$insertStmt->bind_param(
    'sissssss',
    $matric_no,
    $courseId,
    $staffNo,
    $requestedDate,
    $startTimeSql,
    $endTimeSql,
    $consultationType,
    $reason
);

if ($insertStmt->execute()) {
    // Notify lecturer
    $formattedDate = $startDt->format('d M Y');
    $formattedTime = $startDt->format('h:i A') . ' - ' . $endDt->format('h:i A');
    $notifMsg = "New consultation slot request from {$matric_no} for {$courseRow['course_code']} on {$formattedDate} ({$formattedTime}).";
    $notifRole = 'lecturer';

    $notifStmt = $conn->prepare("
        INSERT INTO notification (recipient_role, recipient_id, message)
        VALUES (?, ?, ?)
    ");
    $notifStmt->bind_param('sss', $notifRole, $staffNo, $notifMsg);
    $notifStmt->execute();
    $notifStmt->close();

    $_SESSION['flash_success'] = 'Consultation request submitted successfully.';
} else {
    $_SESSION['flash_error'] = 'Failed to submit request. Please try again.';
}
$insertStmt->close();

header("Location: {$redirectUrl}");
exit();