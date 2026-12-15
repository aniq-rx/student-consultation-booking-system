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
$matricNo = trim($_POST['matric_no'] ?? '');
$courseId = (int) ($_POST['course_id'] ?? 0);
$enrollmentDate = trim($_POST['enrollment_date'] ?? '');
$parsedDate = DateTime::createFromFormat('!Y-m-d', $enrollmentDate);

if ($matricNo === '' || $courseId < 1 || !$parsedDate || $parsedDate->format('Y-m-d') !== $enrollmentDate) {
    $_SESSION['flash_error'] = 'Select a valid student and course, and enter a valid enrollment date.';
    header('Location: ../admin/courses.php#enrollments');
    exit;
}

try {
    if ($enrollmentId > 0) {
        $currentStmt = $conn->prepare('SELECT matric_no, course_id FROM enrollment WHERE enrollment_id = ?');
        $currentStmt->bind_param('i', $enrollmentId);
        $currentStmt->execute();
        $currentEnrollment = $currentStmt->get_result()->fetch_assoc();
        $currentStmt->close();
        if (!$currentEnrollment) {
            throw new InvalidArgumentException('The selected enrollment could not be found.');
        }

        if ($currentEnrollment['matric_no'] !== $matricNo || (int) $currentEnrollment['course_id'] !== $courseId) {
            $bookingStmt = $conn->prepare(
                'SELECT COUNT(*) AS booking_count
                 FROM consultation_booking cb
                 JOIN consultation_slot cs ON cs.slot_id = cb.slot_id
                 WHERE cb.matric_no = ? AND cs.course_id = ?'
            );
            $bookingStmt->bind_param('si', $currentEnrollment['matric_no'], $currentEnrollment['course_id']);
            $bookingStmt->execute();
            $hasBookings = (int) $bookingStmt->get_result()->fetch_assoc()['booking_count'] > 0;
            $bookingStmt->close();
            if ($hasBookings) {
                throw new InvalidArgumentException('This enrollment has consultation history and cannot be reassigned.');
            }
        }

        $stmt = $conn->prepare('UPDATE enrollment SET matric_no = ?, course_id = ?, enrollment_date = ? WHERE enrollment_id = ?');
        $stmt->bind_param('sisi', $matricNo, $courseId, $enrollmentDate, $enrollmentId);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_success'] = 'Student enrollment updated successfully.';
    } else {
        $stmt = $conn->prepare('INSERT INTO enrollment (matric_no, course_id, enrollment_date) VALUES (?, ?, ?)');
        $stmt->bind_param('sis', $matricNo, $courseId, $enrollmentDate);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_success'] = 'Student enrolled in the course successfully.';
    }
} catch (mysqli_sql_exception $e) {
    $_SESSION['flash_error'] = 'Could not save enrollment. The student may already be enrolled in this course.';
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/courses.php#enrollments');
exit;
