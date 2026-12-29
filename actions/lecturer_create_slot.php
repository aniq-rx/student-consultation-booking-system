<?php
session_start();
require_once '../config/db.php';
require_once '../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../lecturer/slots.php");
    exit;
}

$courseId = trim($_POST['course_code'] ?? '');
$slotDate = trim($_POST['slot_date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$type = trim($_POST['consultation_type'] ?? 'Face-to-Face');

if ($courseId === '' || $slotDate === '' || $startTime === '' || $endTime === '') {
    $_SESSION['flash_error'] = "Please fill in all required date, time, and course fields.";
    header("Location: ../lecturer/slots.php");
    exit;
}

if ($slotDate < date('Y-m-d')) {
    $_SESSION['flash_error'] = 'Please select a future date for the consultation slot.';
    header("Location: ../lecturer/slots.php");
    exit;
}

if ($endTime <= $startTime) {
    $_SESSION['flash_error'] = "End time must be later than start time.";
    header("Location: ../lecturer/slots.php");
    exit;
}

// MODIFICATION 3 — CONSULTATION TYPE VALIDATION & NULL ENFORCEMENT
if ($type === 'Online') {
    $location = null;
    $meetingLink = trim($_POST['meeting_link'] ?? '');
    $meetingLink = $meetingLink === '' ? null : $meetingLink;

    if ($meetingLink === null) {
        $_SESSION['flash_error'] = "Please provide a meeting link for Online consultations.";
        header("Location: ../lecturer/slots.php");
        exit;
    }

    $scheme = strtolower((string) parse_url($meetingLink, PHP_URL_SCHEME));
    if (!filter_var($meetingLink, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
        $_SESSION['flash_error'] = "Please provide a valid http or https meeting link.";
        header("Location: ../lecturer/slots.php");
        exit;
    }
} elseif ($type === 'Face-to-Face') {
    $location = trim($_POST['location'] ?? '');
    $location = $location === '' ? null : $location;
    $meetingLink = null;

    if ($location === null) {
        $_SESSION['flash_error'] = "Please provide a location for Face-to-Face consultations.";
        header("Location: ../lecturer/slots.php");
        exit;
    }
} else {
    $_SESSION['flash_error'] = "Invalid consultation type selected.";
    header("Location: ../lecturer/slots.php");
    exit;
}

$staff_no = trim((string) ($_SESSION['staff_no'] ?? $_SESSION['user_id'] ?? ''));
if (!$staff_no || !isset($conn) || !($conn instanceof mysqli)) {
    $_SESSION['flash_error'] = 'Unable to save the slot. Please sign in again.';
    header("Location: ../lecturer/slots.php");
    exit;
}

$sql = 'INSERT INTO consultation_slot
        (staff_no, course_id, slot_date, start_time, end_time, consultation_type, location, meeting_link)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)';

try {
    // 1. Verify lecturer exists in the database
    $lecStmt = $conn->prepare('SELECT staff_no FROM lecturer WHERE staff_no = ?');
    $lecStmt->bind_param('s', $staff_no);
    $lecStmt->execute();
    if (!$lecStmt->fetch()) {
        $lecStmt->close();
        throw new RuntimeException("Lecturer account ({$staff_no}) not found. Please log in as a valid lecturer.");
    }
    $lecStmt->close();

    // 2. Verify course exists
    $courseStmt = $conn->prepare('SELECT course_code, course_name FROM course WHERE course_id = ?');
    $courseStmt->bind_param('s', $courseId);
    $courseStmt->execute();
    $courseStmt->bind_result($courseCode, $courseName);
    if (!$courseStmt->fetch()) {
        $courseStmt->close();
        throw new RuntimeException('Selected course was not found.');
    }
    $courseStmt->close();

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        'ssssssss',
        $staff_no,
        $courseId,
        $slotDate,
        $startTime,
        $endTime,
        $type,
        $location,
        $meetingLink
    );
    $stmt->execute();
    $stmt->close();

    $_SESSION['flash_success'] = "Consultation slot created for {$courseCode} - {$courseName} on {$slotDate}.";

    $newSlotId = $conn->insert_id;

    // notifications
    // Fetch course details, lecturer name, and enrolled students for this slot
    $sql = "
        SELECT e.matric_no, c.course_code, c.course_group, l.full_name AS lecturer_name,
            cs.slot_date, cs.start_time
        FROM consultation_slot cs
        JOIN course c ON cs.course_id = c.course_id
        JOIN lecturer l ON cs.staff_no = l.staff_no
        JOIN enrollment e ON c.course_id = e.course_id
        WHERE cs.slot_id = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $newSlotId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $formattedDate = date('d M Y', strtotime($row['slot_date']));
        $formattedTime = date('h:i A', strtotime($row['start_time']));

        $msg = "New consultation slot for {$row['course_code']} (Group {$row['course_group']}) with {$row['lecturer_name']} on {$formattedDate} at {$formattedTime}.";

        addNotification($conn, 'student', $row['matric_no'], $msg);
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        $_SESSION['flash_error'] = 'You already have a slot at this date and start time.';
    } else {
        $_SESSION['flash_error'] = 'Unable to create the consultation slot. Please try again. Database error: ' . $e->getMessage();
    }
}

header("Location: ../lecturer/slots.php");
exit;