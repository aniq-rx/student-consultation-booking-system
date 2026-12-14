<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once '../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../lecturer/requests.php");
    exit;
}

$requestId = (int) ($_POST['booking_id'] ?? 0);
$newStatus = $_POST['new_status'] ?? '';
$remark = trim($_POST['lecturer_remark'] ?? '');

$allowed = ['Approved', 'Rejected', 'Completed'];
if ($requestId <= 0 || !in_array($newStatus, $allowed, true)) {
    $_SESSION['flash_error'] = "Invalid status transition requested.";
    header("Location: ../lecturer/requests.php");
    exit;
}

// 1. Update consultation request status and remark
$sql = "UPDATE consultation_booking 
        SET status = ?, lecturer_remarks = ? 
        WHERE booking_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssi", $newStatus, $remark, $requestId);
$updated = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// 2. If rejected, make the slot available again
if ($updated && $newStatus === 'Rejected') {
    $slotSql = "UPDATE consultation_slot 
                SET is_available = 1
                WHERE slot_id = (SELECT slot_id FROM consultation_booking WHERE booking_id = ?)";
    $slotStmt = mysqli_prepare($conn, $slotSql);
    mysqli_stmt_bind_param($slotStmt, "i", $requestId);
    mysqli_stmt_execute($slotStmt);
    mysqli_stmt_close($slotStmt);

    //fetch booking details to notify the student
    $infoSql = "
        SELECT cb.matric_no, c.course_code, l.full_name AS lecturer_name, cs.slot_date, cs.start_time
        FROM consultation_booking cb
        JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
        JOIN course c ON cs.course_id = c.course_id
        JOIN lecturer l ON cs.staff_no = l.staff_no
        WHERE cb.booking_id = ?
    ";
    $infoStmt = $conn->prepare($infoSql);
    $infoStmt->bind_param("i", $requestId);
    $infoStmt->execute();
    $booking = $infoStmt->get_result()->fetch_assoc();

    if ($booking) {
        $formattedDate = date('d M Y', strtotime($booking['slot_date']));
        $formattedTime = date('h:i A', strtotime($booking['start_time']));
        
        $msg = "Your {$booking['course_code']} consultation with {$booking['lecturer_name']} on {$formattedDate} ({$formattedTime}) has been {$newStatus}.";
        
        addNotification($conn, 'student', $booking['matric_no'], $msg);
    }
}else if ($updated && $newStatus === 'Approved') { //status approved, mark the slot as unavailable
    // Optionally, you can mark the slot as unavailable when approved
    $slotSql = "UPDATE consultation_slot 
                SET is_available = 0
                WHERE slot_id = (SELECT slot_id FROM consultation_booking WHERE booking_id = ?)";
    $slotStmt = mysqli_prepare($conn, $slotSql);
    mysqli_stmt_bind_param($slotStmt, "i", $requestId);
    mysqli_stmt_execute($slotStmt);
    mysqli_stmt_close($slotStmt);

    //fetch booking details to notify the student
    $infoSql = "
        SELECT cb.matric_no, c.course_code, l.full_name AS lecturer_name, cs.slot_date, cs.start_time
        FROM consultation_booking cb
        JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
        JOIN course c ON cs.course_id = c.course_id
        JOIN lecturer l ON cs.staff_no = l.staff_no
        WHERE cb.booking_id = ?
    ";
    $infoStmt = $conn->prepare($infoSql);
    $infoStmt->bind_param("i", $requestId);
    $infoStmt->execute();
    $booking = $infoStmt->get_result()->fetch_assoc();

    if ($booking) {
        $formattedDate = date('d M Y', strtotime($booking['slot_date']));
        $formattedTime = date('h:i A', strtotime($booking['start_time']));
        
        $msg = "Your {$booking['course_code']} consultation with {$booking['lecturer_name']} on {$formattedDate} ({$formattedTime}) has been {$newStatus}.";
        
        addNotification($conn, 'student', $booking['matric_no'], $msg);
    }
} else if ($updated && $newStatus === 'Completed') {
    // Fetch booking details and notify the student when the consultation is completed.
    $infoSql = "
        SELECT cb.matric_no, c.course_code, l.full_name AS lecturer_name, cs.slot_date, cs.start_time
        FROM consultation_booking cb
        JOIN consultation_slot cs ON cb.slot_id = cs.slot_id
        JOIN course c ON cs.course_id = c.course_id
        JOIN lecturer l ON cs.staff_no = l.staff_no
        WHERE cb.booking_id = ?
    ";
    $infoStmt = $conn->prepare($infoSql);
    $infoStmt->bind_param("i", $requestId);
    $infoStmt->execute();
    $booking = $infoStmt->get_result()->fetch_assoc();
    $infoStmt->close();

    if ($booking) {
        $formattedDate = date('d M Y', strtotime($booking['slot_date']));
        $formattedTime = date('h:i A', strtotime($booking['start_time']));
        $msg = "Your {$booking['course_code']} consultation with {$booking['lecturer_name']} on {$formattedDate} ({$formattedTime}) has been {$newStatus}.";
        addNotification($conn, 'student', $booking['matric_no'], $msg);
    }
}

if ($updated) {
    $_SESSION['flash_success'] = "Slot updated to '{$newStatus}'.";
} else {
    $_SESSION['flash_error'] = "Failed to update slot.";
}

header("Location: ../lecturer/requests.php");
exit; 