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

$code = trim($_POST['matric_or_staff_id'] ?? '');
$name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$role = $_POST['user_role'] ?? 'student';

if ($code === '' || $name === '' || $email === '') {
    $_SESSION['flash_error'] = "Please complete all required user fields.";
    header("Location: ../admin/users.php");
    exit;
}

$department = trim($_POST['department'] ?? '');
// $username = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $code));
$username = trim($_POST['username'] ?? '');
$password = '123';

try {
    if ($role === 'student') {
        $stmt = $conn->prepare("INSERT INTO student 
        (matric_no, full_name, username, password, email, department) 
        VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssss', $code, $name, $username, $password, $email, $department);
    } elseif ($role === 'lecturer') {
        $stmt = $conn->prepare("INSERT INTO lecturer (staff_no, full_name, username, password, email, department, office_location) VALUES (?, ?, ?, ?, ?, ?, '')");
        $stmt->bind_param('ssssss', $code, $name, $username, $password, $email, $department);
    } elseif ($role === 'admin') {
        $stmt = $conn->prepare("INSERT INTO admin (admin_id, full_name, username, password, email) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $code, $name, $username, $password, $email);
    } else {
        throw new InvalidArgumentException('Invalid user role.');
    }

    $stmt->execute();
    $stmt->close();
    $_SESSION['flash_success'] = "{$role} account '{$name}' ({$code}) registered successfully.";
} catch (mysqli_sql_exception $e) {
    $_SESSION['flash_error'] = "Could not register user. The ID, username, or email may already exist.";
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}
header("Location: ../admin/users.php");
exit;
