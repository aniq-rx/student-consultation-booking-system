<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/courses.php');
    exit;
}

$courseId = (int) ($_POST['course_id'] ?? 0);
if ($courseId < 1) {
    $_SESSION['flash_error'] = 'Invalid course selected.';
    header('Location: ../admin/courses.php#courses');
    exit;
}

try {
    $slotStmt = $conn->prepare('SELECT COUNT(*) AS slot_count FROM consultation_slot WHERE course_id = ?');
    $slotStmt->bind_param('i', $courseId);
    $slotStmt->execute();
    $hasSlots = (int) $slotStmt->get_result()->fetch_assoc()['slot_count'] > 0;
    $slotStmt->close();
    if ($hasSlots) {
        throw new InvalidArgumentException('This course has consultation slots and cannot be deleted.');
    }

    $stmt = $conn->prepare('DELETE FROM course WHERE course_id = ?');
    $stmt->bind_param('i', $courseId);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();
    $_SESSION[$deleted ? 'flash_success' : 'flash_error'] = $deleted
        ? 'Course deleted successfully.'
        : 'The selected course could not be found.';
} catch (mysqli_sql_exception $e) {
    $_SESSION['flash_error'] = 'Could not delete this course because it is still linked to other records.';
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/courses.php#courses');
exit;
