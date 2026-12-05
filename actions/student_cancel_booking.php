<?php
session_start();
require_once __DIR__ . '/../config/db.php';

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

//Student can't cancel a booking before 1 hour of the consultation slot. Check if the booking is within 1 hour of the consultation slot.


// Start the transaction so commit() and rollback() work properly
$conn->begin_transaction();

try {
    // Fetch the booking details to ensure it belongs to the logged-in student and is cancellable
    $stmt = $conn->prepare(
        "SELECT slot_id, status
         FROM consultation_booking
         WHERE booking_id = ? AND matric_no = ?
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
         SET status = 'Cancelled'
         WHERE booking_id = ? AND matric_no = ?"
    );

    if (!$cancelStmt) {
        throw new RuntimeException('Failed to prepare booking cancellation.');
    }
    $cancelStmt->bind_param('is', $bookingId, $matric_no);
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

    $conn->commit();
    $_SESSION['flash_success'] = "Booking #{$bookingId} has been successfully cancelled.";
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Could not cancel the booking. Please try again. Database error: ' . $e->getMessage();
}

header("Location: ../student/consultations.php");
exit;