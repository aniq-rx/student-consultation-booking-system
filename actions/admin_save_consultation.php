<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/consultations.php');
    exit;
}

$matricNo = trim($_POST['matric_no'] ?? '');
$slotId = (int) ($_POST['slot_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');
if ($matricNo === '' || $slotId < 1 || strlen($reason) < 5 || strlen($reason) > 255) {
    $_SESSION['flash_error'] = 'Select a student and slot, and enter a reason between 5 and 255 characters.';
    header('Location: ../admin/consultations.php');
    exit;
}

$conn->begin_transaction();
try {
    $slotStmt = $conn->prepare('SELECT course_id, is_available FROM consultation_slot WHERE slot_id = ? FOR UPDATE');
    $slotStmt->bind_param('i', $slotId);
    $slotStmt->execute();
    $slot = $slotStmt->get_result()->fetch_assoc();
    $slotStmt->close();
    if (!$slot || (int) $slot['is_available'] !== 1) {
        throw new InvalidArgumentException('This consultation slot is no longer available.');
    }

    $enrollmentStmt = $conn->prepare('SELECT enrollment_id FROM enrollment WHERE matric_no = ? AND course_id = ?');
    $enrollmentStmt->bind_param('si', $matricNo, $slot['course_id']);
    $enrollmentStmt->execute();
    $isEnrolled = (bool) $enrollmentStmt->get_result()->fetch_assoc();
    $enrollmentStmt->close();
    if (!$isEnrolled) {
        throw new InvalidArgumentException('The student must be enrolled in the course for this consultation slot.');
    }

    $bookingStmt = $conn->prepare(
        "SELECT COUNT(*) AS booking_count FROM consultation_booking
         WHERE slot_id = ? AND status NOT IN ('Rejected', 'Cancelled')"
    );
    $bookingStmt->bind_param('i', $slotId);
    $bookingStmt->execute();
    $hasBooking = (int) $bookingStmt->get_result()->fetch_assoc()['booking_count'] > 0;
    $bookingStmt->close();
    if ($hasBooking) {
        throw new InvalidArgumentException('This consultation slot already has a booking.');
    }

    $insertStmt = $conn->prepare(
        "INSERT INTO consultation_booking (matric_no, slot_id, reason, status, lecturer_remarks)
         VALUES (?, ?, ?, 'Pending', NULL)"
    );
    $insertStmt->bind_param('sis', $matricNo, $slotId, $reason);
    $insertStmt->execute();
    $insertStmt->close();

    $updateSlot = $conn->prepare('UPDATE consultation_slot SET is_available = 0 WHERE slot_id = ?');
    $updateSlot->bind_param('i', $slotId);
    $updateSlot->execute();
    $updateSlot->close();
    $conn->commit();
    $_SESSION['flash_success'] = 'Consultation booking created successfully.';
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Could not create the booking. Check the selected student and consultation slot.';
} catch (InvalidArgumentException $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/consultations.php');
exit;
