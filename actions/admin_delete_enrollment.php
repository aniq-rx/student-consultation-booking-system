<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/courses.php#enrollments');
    exit;
}

$enrollmentId = (int) ($_POST['enrollment_id'] ?? 0);
if ($enrollmentId < 1) {
    $_SESSION['flash_error'] = 'Invalid enrollment selected.';
    header('Location: ../admin/courses.php#enrollments');
    exit;
}

try {
    $stmt = $conn->prepare(
        'SELECT e.matric_no, e.course_id
         FROM enrollment e
         WHERE e.enrollment_id = ?'
    );
    $stmt->bind_param('i', $enrollmentId);
    $stmt->execute();
    $enrollment = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$enrollment) {
        throw new InvalidArgumentException('The selected enrollment could not be found.');
    }

    $bookingStmt = $conn->prepare(
        'SELECT COUNT(*) AS booking_count
         FROM consultation_booking cb
         JOIN consultation_slot cs ON cs.slot_id = cb.slot_id
         WHERE cb.matric_no = ? AND cs.course_id = ?'
    );
    $bookingStmt->bind_param('si', $enrollment['matric_no'], $enrollment['course_id']);
    $bookingStmt->execute();
    $hasBookings = (int) $bookingStmt->get_result()->fetch_assoc()['booking_count'] > 0;
    $bookingStmt->close();
    if ($hasBookings) {
        throw new InvalidArgumentException('This enrollment has consultation history and cannot be removed.');
    }

    $deleteStmt = $conn->prepare('DELETE FROM enrollment WHERE enrollment_id = ?');
    $deleteStmt->bind_param('i', $enrollmentId);
    $deleteStmt->execute();
    $deleteStmt->close();
    $_SESSION['flash_success'] = 'Student enrollment removed successfully.';
} catch (mysqli_sql_exception $e) {
    $_SESSION['flash_error'] = 'Could not remove this student enrollment.';
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/courses.php#enrollments');
exit;
