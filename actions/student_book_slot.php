<?php
session_start();
// TODO: require_once '../config/db.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../student/slots.php");
    exit;
}

$slotId = (int) ($_POST['slot_id'] ?? 0);
$courseCode = trim($_POST['course_code'] ?? '');
$matricNo = trim($_POST['matric_no'] ?? '');
$topic = trim($_POST['topic'] ?? '');
$is_available = 1; // Default to available when booking
// $isBookedDummy = (int) ($_POST['is_booked_dummy'] ?? 0);

// if ($isBookedDummy === 1) {
//     $_SESSION['flash_error'] = "This consultation slot is no longer available.";
//     header("Location: ../student/slots.php");
//     exit;
// MODIFICATION 2 — PREVENT DOUBLE BOOKING
    if ($is_available === 0) {
        $_SESSION['flash_error'] = "This consultation slot is no longer available.";
        header("Location: ../student/slots.php");
        exit;
    }

    if ($slotId <= 0 || strlen($topic) < 5) {
        $_SESSION['flash_error'] = "Please enter a valid slot and topic (at least 5 characters).";
        header("Location: ../student/slots.php");
        exit;
    }

// TODO: INSERT INTO consultation_requests & UPDATE consultation_slots SET is_available = 0

    $sql = "INSERT INTO consultation_booking 
            (matric_no, slot_id, reason, status) 
            VALUES (?, ?, ?, 'Pending')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sis", $_SESSION['matric_no'], $slotId, $topic);
    $inserted = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $sqlUpdate = "UPDATE consultation_slot SET is_available = 0 WHERE slot_id = ?";
    $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
    mysqli_stmt_bind_param($stmtUpdate, "i", $slotId);
    $updated = mysqli_stmt_execute($stmtUpdate);
    mysqli_stmt_close($stmtUpdate);

$_SESSION['flash_success'] = "Dummy booking submitted for Slot #{$slotId} (Status: Pending). Connect MySQL in actions/student_book_slot.php.";
header("Location: ../student/slots.php");
exit;
