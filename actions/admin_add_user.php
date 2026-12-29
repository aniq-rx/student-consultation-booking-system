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

$user_id = trim($_POST['matric_or_staff_id'] ?? '');
$name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$role = $_POST['user_role'] ?? 'student';

if (!in_array($role, ['student', 'lecturer', 'admin'], true)) {
    $_SESSION['flash_error'] = 'Invalid user role.';
    header("Location: ../admin/users.php");
    exit;
}

if ($role === 'student' && !preg_match('/^\d{6}$/', $user_id)) {
    $_SESSION['flash_error'] = "Student matric number must contain exactly 6 digits (for example, 309732).";
    header("Location: ../admin/users.php");
    exit;
}

if (($role === 'lecturer' && !preg_match('/^(?:\d{6}|LEC\d{3})$/', $user_id)) ||
    ($role === 'admin' && !preg_match('/^(?:\d{6}|ADM\d{3})$/', $user_id))) {
    $_SESSION['flash_error'] = "Use a 6-digit ID, or use LEC001 for lecturers and ADM001 for admins.";
    header("Location: ../admin/users.php");
    exit;
}

if ($user_id === '' || $name === '' || $email === '') {
    $_SESSION['flash_error'] = "Please complete all required user fields.";
    header("Location: ../admin/users.php");
    exit;
}

$department = trim($_POST['department'] ?? '');
// $username = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $user_id));
$username = trim($_POST['username'] ?? '');
$password = '123';

try {
    if ($role === 'student') {
        $stmt = $conn->prepare("INSERT INTO student 
        (matric_no, full_name, username, password, email, department)
        VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssss', $user_id, $name, $username, $password, $email, $department);
    } elseif ($role === 'lecturer') {
        $stmt = $conn->prepare("INSERT INTO lecturer (staff_no, full_name, username, password, email, department, office_location) VALUES (?, ?, ?, ?, ?, ?, '')");
        $stmt->bind_param('ssssss', $user_id, $name, $username, $password, $email, $department);
    } elseif ($role === 'admin') {
        $stmt = $conn->prepare("INSERT INTO admin (admin_id, full_name, username, password, email) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $user_id, $name, $username, $password, $email);
    } else {
        throw new InvalidArgumentException('Invalid user role.');
    }

    $stmt->execute();
    $stmt->close();
    $_SESSION['flash_success'] = "User: {$role} account for {$name} ({$user_id}) registered successfully.";
} catch (mysqli_sql_exception $e) {
    } catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        $_SESSION['flash_error'] = "Could not register user. The ID, username, or email already exists.";
    } else {
        $_SESSION['flash_error'] = "Database error: " . $e->getMessage();
    }
} catch (InvalidArgumentException $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}
header("Location: ../admin/users.php");
exit;
