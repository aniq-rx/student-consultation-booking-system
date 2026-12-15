<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/users.php');
    exit;
}

$userCode = trim($_POST['user_code'] ?? '');
$userRole = $_POST['user_role'] ?? '';
$name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$department = trim($_POST['department'] ?? '');

if ($userCode === '' || $name === '' || $email === '' || $username === '') {
    $_SESSION['flash_error'] = 'Please complete all required user fields.';
    header('Location: ../admin/users.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = 'Please enter a valid email address.';
    header('Location: ../admin/users.php');
    exit;
}

try {
    if ($userRole === 'student') {
        $stmt = $conn->prepare('UPDATE student SET full_name = ?, email = ?, username = ? WHERE matric_no = ?');
        $stmt->bind_param('ssss', $name, $email, $username, $userCode);
    } elseif ($userRole === 'lecturer') {
        if ($department === '') {
            throw new InvalidArgumentException('Please enter the lecturer department.');
        }
        $stmt = $conn->prepare('UPDATE lecturer SET full_name = ?, email = ?, username = ?, department = ? WHERE staff_no = ?');
        $stmt->bind_param('sssss', $name, $email, $username, $department, $userCode);
    } elseif ($userRole === 'admin') {
        $stmt = $conn->prepare('UPDATE admin SET full_name = ?, email = ?, username = ? WHERE admin_id = ?');
        $stmt->bind_param('ssss', $name, $email, $username, $userCode);
    } else {
        throw new InvalidArgumentException('Invalid user role.');
    }

    $stmt->execute();
    $stmt->close();
    $_SESSION['flash_success'] = "User {$userCode} details updated successfully.";
} catch (mysqli_sql_exception $e) {
    $_SESSION['flash_error'] = 'Could not update user. The username or email may already belong to another account.';
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: ../admin/users.php');
exit;
