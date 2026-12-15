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
$courseCode = trim($_POST['course_code'] ?? '');
$courseName = trim($_POST['course_name'] ?? '');
$courseGroup = trim($_POST['course_group'] ?? '');
$staffNo = trim($_POST['staff_no'] ?? '');

if ($courseCode === '' || $courseName === '' || $courseGroup === '' || $staffNo === '') {
    $_SESSION['flash_error'] = 'Please complete all required course fields.';
    header('Location: ../admin/courses.php#courses');
    exit;
}

try {
    if ($courseId > 0) {
        $checkStmt = $conn->prepare('SELECT staff_no FROM course WHERE course_id = ?');
        $checkStmt->bind_param('i', $courseId);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();
        if (!$existing) {
            throw new InvalidArgumentException('The selected course could not be found.');
        }

        if ($existing['staff_no'] !== $staffNo) {
            $slotStmt = $conn->prepare('SELECT COUNT(*) AS slot_count FROM consultation_slot WHERE course_id = ?');
            $slotStmt->bind_param('i', $courseId);
            $slotStmt->execute();
            $hasSlots = (int) $slotStmt->get_result()->fetch_assoc()['slot_count'] > 0;
            $slotStmt->close();
            if ($hasSlots) {
                throw new InvalidArgumentException('The lecturer cannot be changed while this course has consultation slots.');
            }
        }

        $stmt = $conn->prepare('UPDATE course SET course_code = ?, course_name = ?, course_group = ?, staff_no = ? WHERE course_id = ?');
        $stmt->bind_param('ssssi', $courseCode, $courseName, $courseGroup, $staffNo, $courseId);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_success'] = "Course {$courseCode} updated successfully.";
    } else {
        $stmt = $conn->prepare('INSERT INTO course (staff_no, course_code, course_name, course_group) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $staffNo, $courseCode, $courseName, $courseGroup);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_success'] = "Course {$courseCode} added successfully.";
    }
} catch (mysqli_sql_exception $e) {
    $_SESSION['flash_error'] = 'Could not save this course. Check the course details and selected lecturer.';
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/courses.php#courses');
exit;
