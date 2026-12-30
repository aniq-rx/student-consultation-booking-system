<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once '../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../student/slots.php");
    exit;
}

if (empty($_SESSION['matric_no'])) {
    $_SESSION['flash_error'] = "Session expired. Please log in again.";
    header("Location: login.php");
    exit;
}

$matricNo = $_SESSION['matric_no'];
$slotId   = (int) ($_POST['slot_id'] ?? 0);
$topic    = trim($_POST['topic'] ?? '');

if ($slotId <= 0 || strlen($topic) < 5) {
    $_SESSION['flash_error'] = "Please enter a valid slot and topic (at least 5 characters).";
    header("Location: ../student/slots.php");
    exit;
}

$conn->begin_transaction();

try {
    // 1. Lock the slot row so other tabs/users must wait
    $slotStmt = $conn->prepare("
        SELECT is_available 
        FROM consultation_slot 
        WHERE slot_id = ? 
        FOR UPDATE
    ");
    $slotStmt->bind_param("i", $slotId);
    $slotStmt->execute();
    $slot = $slotStmt->get_result()->fetch_assoc();
    $slotStmt->close();

    if (!$slot || (int) $slot['is_available'] === 0) {
        $conn->rollback();
        $_SESSION['flash_error'] = "This consultation slot is no longer available. Please select a different slot.";
        header("Location: ../student/slots.php");
        exit;
    }

    // 2. Check for active bookings (ignoring Cancelled/Rejected)
    $checkStmt = $conn->prepare("
        SELECT matric_no 
        FROM consultation_booking 
        WHERE slot_id = ? 
          AND status NOT IN ('Cancelled', 'Rejected') 
        LIMIT 1
    ");
    $checkStmt->bind_param("i", $slotId);
    $checkStmt->execute();
    $existingBooking = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existingBooking) {
        $conn->rollback();
        if ($existingBooking['matric_no'] === $matricNo) {
            $_SESSION['flash_error'] = "You have already booked this consultation slot.";
        } else {
            $_SESSION['flash_error'] = "This consultation slot has already been booked by another student.";
        }
        header("Location: ../student/slots.php");
        exit;
    }

    // 3. Insert the new booking
    $insertStmt = $conn->prepare("
        INSERT INTO consultation_booking (matric_no, slot_id, reason, status, lecturer_remarks)
        VALUES (?, ?, ?, 'Pending', NULL)
    ");
    $insertStmt->bind_param("sis", $matricNo, $slotId, $topic);
    $insertStmt->execute();
    $newBookingId = $conn->insert_id;
    $insertStmt->close();

    // 4. Mark the slot as unavailable
    $updateStmt = $conn->prepare("UPDATE consultation_slot SET is_available = 0 WHERE slot_id = ?");
    $updateStmt->bind_param("i", $slotId);
    $updateStmt->execute();
    $updateStmt->close();

    // Commit everything atomically
    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = "Unable to submit the booking. Please try again.";
    header("Location: ../student/slots.php");
    exit;
}

// 5. Send notification to the lecturer
$notifStmt = $conn->prepare("
    SELECT s.full_name AS student_name, cb.matric_no,
           c.course_code, c.course_group,
           cs.staff_no, cs.slot_date, cs.start_time
    FROM consultation_booking cb
    JOIN student s ON cb.matric_no = s.matric_no
    JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
    JOIN course c ON cs.course_id = c.course_id
    WHERE cb.booking_id = ?
");
$notifStmt->bind_param("i", $newBookingId);
$notifStmt->execute();
$data = $notifStmt->get_result()->fetch_assoc();
$notifStmt->close();

if ($data) {
    $date = date('d M Y', strtotime($data['slot_date']));
    $time = date('h:i A', strtotime($data['start_time']));
    $msg  = "New consultation request from {$data['student_name']} ({$data['matric_no']}) for {$data['course_code']} on {$date} at {$time}.";

    addNotification($conn, 'lecturer', $data['staff_no'], $msg);
}

$_SESSION['flash_success'] = "Booking submitted for Slot #{$slotId} (Status: Pending).";
header("Location: ../student/slots.php");
exit;