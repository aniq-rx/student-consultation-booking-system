<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/users.php");
    exit;
}

$userCode = trim($_POST['user_code'] ?? '');
$userRole = $_POST['user_role'] ?? '';

if ($userCode === '' || $userRole === 'admin') {
    $_SESSION['flash_error'] = "Invalid user deletion request.";
} else {
    try {
        if ($userRole === 'student') {
            $stmt = $conn->prepare("DELETE FROM student WHERE matric_no = ?");
        } elseif ($userRole === 'lecturer') {
            $stmt = $conn->prepare("DELETE FROM lecturer WHERE staff_no = ?");
        } else {
            throw new InvalidArgumentException('Invalid user role.');
        }
        $stmt->bind_param('s', $userCode);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_success'] = "User {$userCode} removed successfully.";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['flash_error'] = "Could not remove user. The account may still be linked to courses or bookings.";
    } catch (InvalidArgumentException $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
}
header("Location: ../admin/users.php");
exit;
