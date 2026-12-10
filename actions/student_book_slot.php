<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../student/slots.php");
    exit;
}

$slotId = (int) ($_POST['slot_id'] ?? 0);
$courseCode = trim($_POST['course_code'] ?? '');
$matricNo = trim($_POST['matric_no'] ?? '');
$topic = trim($_POST['topic'] ?? '');
$is_available = 1; // Default to available when booking

// MODIFICATION 2 — PREVENT DOUBLE BOOKING
    if ($is_available === 0) {
        $_SESSION['flash_error'] = "This consultation slot is no longer available.";
        header("Location: ../student/slots.php");
        exit;
    }

    if ($slotId <= 0 || strlen($topic) < 5) {
        $_SESSION['flash_error'] = "Please enter a valid slot and topic (at least 5 characters).";
        header("Location: ../student/slots.php");
        exit;
    }

    //prevent two students from booking the same slot at the same time
    $checkExistTimeDateBook = $conn->prepare(
        "SELECT slot_id, matric_no, booked_at
         FROM consultation_booking
         WHERE slot_id = ? "
    );
    $checkExistTimeDateBook->bind_param("i", $slotId);
    $checkExistTimeDateBook->execute();
    $result = $checkExistTimeDateBook->get_result();
    $slotDetails = $result->fetch_assoc();

    if ($slotDetails) {
        $_SESSION['flash_error'] = "This consultation slot has already been booked by another student.";
        header("Location: ../student/slots.php");
        exit;
    }

    // Check whether this slot already exists in the bookings table.
    $checkSql = "SELECT slot_id FROM consultation_booking WHERE slot_id = ? LIMIT 1";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "i", $slotId);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);
    $slotAlreadyBooked = mysqli_stmt_num_rows($checkStmt) > 0; // Check whether the query returned an existing booking for this slot.
    mysqli_stmt_close($checkStmt);

    if ($slotAlreadyBooked) {
         $sql = "INSERT INTO consultation_booking
                (matric_no, slot_id, reason, status, lecturer_remarks)
                VALUES (?, ?, ?, 'Pending', NULL)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sis", $_SESSION['matric_no'], $slotId, $topic);
        $inserted = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($inserted) {
            $sqlUpdate = "UPDATE consultation_slot SET is_available = 0 WHERE slot_id = ?";
            $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
            mysqli_stmt_bind_param($stmtUpdate, "i", $slotId);
            mysqli_stmt_execute($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);

            $_SESSION['flash_success'] = "Booking submitted for Slot #{$slotId} (Status: Pending).";
        } else {
            $_SESSION['flash_error'] = "Unable to submit the booking. Please try again.";
        }
    } else {
        $sql = "INSERT INTO consultation_booking
                (matric_no, slot_id, reason, status, lecturer_remarks)
                VALUES (?, ?, ?, 'Pending', NULL)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sis", $_SESSION['matric_no'], $slotId, $topic);
        $inserted = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($inserted) {
            $sqlUpdate = "UPDATE consultation_slot SET is_available = 0 WHERE slot_id = ?";
            $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
            mysqli_stmt_bind_param($stmtUpdate, "i", $slotId);
            mysqli_stmt_execute($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);

            $_SESSION['flash_success'] = "Booking submitted for Slot #{$slotId} (Status: Pending).";
        } else {
            $_SESSION['flash_error'] = "Unable to submit the booking. Please try again.";
        }
    }

header("Location: ../student/slots.php");
exit;
