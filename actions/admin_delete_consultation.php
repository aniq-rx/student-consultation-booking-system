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

$bookingId = (int) ($_POST['booking_id'] ?? 0);
if ($bookingId < 1) {
    $_SESSION['flash_error'] = 'Invalid consultation booking selected.';
    header('Location: ../admin/consultations.php');
    exit;
}

$conn->begin_transaction();
try {
    $bookingStmt = $conn->prepare('SELECT slot_id FROM consultation_booking WHERE booking_id = ? FOR UPDATE');
    $bookingStmt->bind_param('i', $bookingId);
    $bookingStmt->execute();
    $booking = $bookingStmt->get_result()->fetch_assoc();
    $bookingStmt->close();
    if (!$booking) {
        throw new InvalidArgumentException('The selected booking could not be found.');
    }
    $slotId = (int) $booking['slot_id'];

    $slotStmt = $conn->prepare('SELECT slot_id FROM consultation_slot WHERE slot_id = ? FOR UPDATE');
    $slotStmt->bind_param('i', $slotId);
    $slotStmt->execute();
    $slotExists = (bool) $slotStmt->get_result()->fetch_assoc();
    $slotStmt->close();
    if (!$slotExists) {
        throw new InvalidArgumentException('The consultation slot for this booking could not be found.');
    }

    $deleteStmt = $conn->prepare('DELETE FROM consultation_booking WHERE booking_id = ?');
    $deleteStmt->bind_param('i', $bookingId);
    $deleteStmt->execute();
    $deleteStmt->close();

    $remainingStmt = $conn->prepare(
        "SELECT COUNT(*) AS booking_count FROM consultation_booking
         WHERE slot_id = ? AND status NOT IN ('Rejected', 'Cancelled')"
    );
    $remainingStmt->bind_param('i', $slotId);
    $remainingStmt->execute();
    $hasRemainingBooking = (int) $remainingStmt->get_result()->fetch_assoc()['booking_count'] > 0;
    $remainingStmt->close();
    $available = $hasRemainingBooking ? 0 : 1;

    $slotUpdate = $conn->prepare('UPDATE consultation_slot SET is_available = ? WHERE slot_id = ?');
    $slotUpdate->bind_param('ii', $available, $slotId);
    $slotUpdate->execute();
    $slotUpdate->close();
    $conn->commit();
    $_SESSION['flash_success'] = 'Consultation booking deleted successfully.';
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Could not delete this consultation booking.';
} catch (InvalidArgumentException $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/consultations.php');
exit;
