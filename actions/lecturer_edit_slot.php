<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../lecturer/view_slots.php");
    exit;
}

$slotId = (int) ($_POST['slot_id'] ?? 0);
$courseId = trim($_POST['course_code'] ?? '');
$slotDate = trim($_POST['slot_date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$type = $_POST['consultation_type'] ?? 'Face-to-Face';
$location = trim($_POST['location'] ?? '');
$location = $location === '' ? null : $location;
$meetingLink = trim($_POST['meeting_link'] ?? '');
$meetingLink = $meetingLink === '' ? null : $meetingLink;

$staff_no = trim((string) ($_SESSION['staff_no'] ?? $_SESSION['user_id'] ?? ''));

if ($slotId < 1 || !$staff_no) {
    $_SESSION['flash_error'] = 'Invalid slot selected or session expired.';
    header("Location: ../lecturer/view_slots.php");
    exit;
}

if ($courseId === '' || $slotDate === '' || $startTime === '' || $endTime === '') {
    $_SESSION['flash_error'] = "Please fill in all required date, time, and course fields.";
    header("Location: ../lecturer/view_slots.php");
    exit;
}

if ($slotDate < date('Y-m-d')) {
    $_SESSION['flash_error'] = 'Please select a future date for the consultation slot.';
    header("Location: ../lecturer/view_slots.php");
    exit;
}

if ($endTime <= $startTime) {
    $_SESSION['flash_error'] = "End time must be later than start time.";
    header("Location: ../lecturer/view_slots.php");
    exit;
}

if ($type === 'Online' && $meetingLink === null) {
    $_SESSION['flash_error'] = "Please provide a meeting link for Online consultations.";
    header("Location: ../lecturer/view_slots.php");
    exit;
}

if ($type !== 'Online') {
    $meetingLink = null;
}

try {
    $stmt = $conn->prepare(
        'UPDATE consultation_slot
         SET course_id = ?, slot_date = ?, start_time = ?, end_time = ?,
             consultation_type = ?, location = ?, meeting_link = ?
         WHERE slot_id = ? AND staff_no = ? AND is_available = 1'
    );

    $stmt->bind_param(
        'sssssssis',
        $courseId,
        $slotDate,
        $startTime,
        $endTime,
        $type,
        $location,
        $meetingLink,
        $slotId,
        $staff_no
    );
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $_SESSION['flash_success'] = "Consultation slot updated successfully.";
    } else {
        $checkStmt = $conn->prepare(
            'SELECT is_available FROM consultation_slot WHERE slot_id = ? AND staff_no = ?'
        );
        $checkStmt->bind_param('is', $slotId, $staff_no);
        $checkStmt->execute();
        $checkStmt->bind_result($isAvailable);
        $slotExists = $checkStmt->fetch();
        $checkStmt->close();

        if ($slotExists && (int) $isAvailable === 0) {
            $_SESSION['flash_error'] = "This slot is already booked.";
        } else {
            $_SESSION['flash_error'] = "No changes were made.";
        }
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        $_SESSION['flash_error'] = 'You already have a slot at this date and start time.';
    } else {
        $_SESSION['flash_error'] = 'Unable to update the slot. Database error: ' . $e->getMessage();
    }
}

header("Location: ../lecturer/view_slots.php");
exit;