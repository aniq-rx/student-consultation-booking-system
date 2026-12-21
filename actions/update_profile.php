<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
$actionType = $_POST['action_type'] ?? 'update_info';

if ($role === 'student' && isset($_SESSION['matric_no'])) {
    $redirectUrl = '../student/profile.php';
    $userId = $_SESSION['matric_no'];
} elseif ($role === 'lecturer' && isset($_SESSION['staff_no'])) {
    $redirectUrl = '../lecturer/profile.php';
    $userId = $_SESSION['staff_no'];
} else {
    header('Location: ../login.php');
    exit;
}

function makeInitials(string $fullName): string {
    $cleaned = preg_replace('/\b(Assoc\.|Prof\.|Dr\.|Ts\.|Ir\.|Mr\.|Ms\.|Mrs\.)\s*/i', '', trim($fullName));
    $parts = preg_split('/\s+/', trim($cleaned));
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= strtoupper($part[0]);
        }
    }
    return $initials !== '' ? $initials : 'US';
}

// 1. UPDATE PROFILE DETAILS
if ($actionType === 'update_info') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $officeLocation = trim($_POST['office_location'] ?? '');

    if ($fullName === '' || $email === '') {
        $_SESSION['flash_error'] = 'Full name and email are required.';
        header("Location: $redirectUrl");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_error'] = 'Please enter a valid email address.';
        header("Location: $redirectUrl");
        exit;
    }

    try {
        if ($role === 'student') {
            $deptValue = ($department !== '') ? $department : null;
            $stmt = $conn->prepare("UPDATE student SET full_name = ?, email = ?, department = ? WHERE matric_no = ?");
            $stmt->bind_param('ssss', $fullName, $email, $deptValue, $userId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['student_name'] = $fullName;
            $_SESSION['student_initials'] = makeInitials($fullName);
        } else {
            if ($department === '' || $officeLocation === '') {
                $_SESSION['flash_error'] = 'Department and office location are required.';
                header("Location: $redirectUrl");
                exit;
            }
            $stmt = $conn->prepare("UPDATE lecturer SET full_name = ?, email = ?, department = ?, office_location = ? WHERE staff_no = ?");
            $stmt->bind_param('sssss', $fullName, $email, $department, $officeLocation, $userId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['lecturer_name'] = $fullName;
            $_SESSION['lecturer_initials'] = makeInitials($fullName);
        }

        $_SESSION['flash_success'] = 'Your profile has been updated successfully.';
    } catch (mysqli_sql_exception $e) {
        $_SESSION['flash_error'] = 'Could not update profile. This email address may already be in use.';
    }

    header("Location: $redirectUrl");
    exit;
}

// 2. CHANGE PASSWORD
if ($actionType === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $_SESSION['flash_error'] = 'Please fill in all password fields.';
        header("Location: $redirectUrl");
        exit;
    }

    if ($newPassword !== $confirmPassword) {
        $_SESSION['flash_error'] = 'New password and confirmation do not match.';
        header("Location: $redirectUrl");
        exit;
    }

    if (strlen($newPassword) < 3) {
        $_SESSION['flash_error'] = 'New password must be at least 3 characters.';
        header("Location: $redirectUrl");
        exit;
    }

    $table = ($role === 'student') ? 'student' : 'lecturer';
    $idCol = ($role === 'student') ? 'matric_no' : 'staff_no';

    $stmt = $conn->prepare("SELECT password FROM {$table} WHERE {$idCol} = ? LIMIT 1");
    $stmt->bind_param('s', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $_SESSION['flash_error'] = 'Account not found.';
        header("Location: $redirectUrl");
        exit;
    }

    $storedPassword = $row['password'];
    $isCurrentValid = ($currentPassword === $storedPassword) || password_verify($currentPassword, $storedPassword);

    if (!$isCurrentValid) {
        $_SESSION['flash_error'] = 'Current password is incorrect.';
        header("Location: $redirectUrl");
        exit;
    }

    // Keeps compatibility with current login_process.php plaintext check.
    // Once login_process.php uses password_verify(), switch $passwordToStore to password_hash($newPassword, PASSWORD_DEFAULT).
    $passwordToStore = $newPassword;

    $updateStmt = $conn->prepare("UPDATE {$table} SET password = ? WHERE {$idCol} = ?");
    $updateStmt->bind_param('ss', $passwordToStore, $userId);
    if ($updateStmt->execute()) {
        $_SESSION['flash_success'] = 'Password updated successfully.';
    } else {
        $_SESSION['flash_error'] = 'Failed to update password. Please try again.';
    }
    $updateStmt->close();

    header("Location: $redirectUrl");
    exit;
}

header("Location: $redirectUrl");
exit;