<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once '../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../student/consultations.php");
    exit;
}

// 1. Ensure the student is logged in and has a valid matric_no
$matric_no = $_SESSION['matric_no'] ?? '';
if (empty($matric_no)) {
    $_SESSION['flash_error'] = 'Unable to identify the logged-in student.';
    header("Location: ../student/consultations.php");
    exit;
}

$bookingId = (int) ($_POST['request_id'] ?? 0);
if ($bookingId <= 0) {
    $_SESSION['flash_error'] = 'Invalid booking ID provided.';
    header("Location: ../student/consultations.php");
    exit;
}

$cancellationReason = trim($_POST['cancellation_reason'] ?? $_POST['reason'] ?? '');
if ($cancellationReason === '') {
    $_SESSION['flash_error'] = 'Please provide a reason for cancelling the booking.';
    header("Location: ../student/consultations.php");
    exit;
}

// A student must leave at least 2 hours before the consultation starts.
// If the booking is within 2 hours of the consultation slot, cancellation is denied.
$timezone = new DateTimeZone('Asia/Kuala_Lumpur');
$currentDateTime = new DateTime('now', $timezone);
$startTimeQuery = $conn->prepare(
    "SELECT cs.slot_date, cs.start_time
     FROM consultation_booking cb
     INNER JOIN consultation_slot cs ON cs.slot_id = cb.slot_id
     WHERE cb.booking_id = ? AND cb.matric_no = ?"
);
$startTimeQuery->bind_param('is', $bookingId, $matric_no);
$startTimeQuery->execute();
$startTimeResult = $startTimeQuery->get_result();
$startTime = $startTimeResult->fetch_assoc();
$startTimeQuery->close();

//
if ($startTime) {
    $slotDateTime = new DateTime($startTime['slot_date'] . ' ' . $startTime['start_time'], $timezone);
    $interval = $currentDateTime->diff($slotDateTime); //calculate the difference between current time and slot time
    if ($interval->invert === 0 && $interval->h < 2 && $interval->days === 0) { // 0 means future, 1 means the slot is in the past, check h<2 that the slot is fewer than 2 hours
        $_SESSION['flash_error'] = 'You cannot cancel a booking within 2 hours of the consultation start time.';
        header("Location: ../student/consultations.php");
        exit;
    }
} else {
    $_SESSION['flash_error'] = 'Booking not found or access denied.';
    header("Location: ../student/consultations.php");
    exit;
}

// Start the transaction so commit() and rollback() work properly
$conn->begin_transaction();

try {
    // Fetch the booking details to ensure it belongs to the logged-in student and is cancellable
    $stmt = $conn->prepare(
        "SELECT b.slot_id, b.status, s.slot_date, s.start_time
         FROM consultation_booking b
         INNER JOIN consultation_slot s ON s.slot_id = b.slot_id
         WHERE b.booking_id = ? AND b.matric_no = ?
         FOR UPDATE"
    );
    if (!$stmt) {
        throw new RuntimeException('Could not prepare the booking lookup query.');
    }
    $stmt->bind_param('is', $bookingId, $matric_no);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$booking) {
        throw new RuntimeException('Booking not found or access denied.');
    }

    if (!in_array($booking['status'], ['Pending', 'Approved'], true)) {
        throw new RuntimeException('Only Pending or Approved bookings can be cancelled.');
    }

    $slotId = (int) $booking['slot_id'];

    // 2. Update the booking status to 'Cancelled' (removed extra quotes around AND)
    $cancelStmt = $conn->prepare(
        "UPDATE consultation_booking
            SET status = 'Cancelled', reason = ?
         WHERE booking_id = ? AND matric_no = ?"
    );

    if (!$cancelStmt) {
        throw new RuntimeException('Failed to prepare booking cancellation.');
    }
    $cancelStmt->bind_param('sis', $cancellationReason, $bookingId, $matric_no);
    $inserted = $cancelStmt->execute();
    $cancelStmt->close();
    
    // 3. Mark the consultation slot as available again
    if ($inserted) {
        $sqlUpdate = "UPDATE consultation_slot SET is_available = 1 WHERE slot_id = ?";
        $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
        mysqli_stmt_bind_param($stmtUpdate, "i", $slotId);
        mysqli_stmt_execute($stmtUpdate);
        mysqli_stmt_close($stmtUpdate);

        $_SESSION['flash_success'] = "Booking submitted for Slot #{$slotId} (Status: Pending).";
    } else {
        $_SESSION['flash_error'] = "Unable to submit the booking. Please try again.";
    }

    //notifications
    $sql = "
        SELECT s.full_name AS student_name, cb.matric_no, c.course_code,
               cs.staff_no, cs.slot_date, cs.start_time
        FROM consultation_booking cb
        JOIN student s ON cb.matric_no = s.matric_no
        JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
        JOIN course c ON cs.course_id = c.course_id
        WHERE cb.booking_id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        $date = date('d M Y', strtotime($row['slot_date']));
        $time = date('h:i A', strtotime($row['start_time']));
        $msg = "{$row['student_name']} ({$row['matric_no']}) cancelled their {$row['course_code']} consultation on {$date} ({$time}).";

        addNotification($conn, 'lecturer', $row['staff_no'], $msg);
    }
    
    $conn->commit();
    $_SESSION['flash_success'] = "Booking has been successfully cancelled.";
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Could not cancel the booking. Please try again. Database error: ' . $e->getMessage();
}

header("Location: ../student/consultations.php");
exit;