<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// LOGIN PROCESS
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST['form_type']) &&
    $_POST['form_type'] == "login") {

    $username = trim($_POST['username']);
    $password = $_POST['password'];


    // CHECK STUDENTS TABLE
    $sql_student = "SELECT * FROM student WHERE username = ?";
    $stmt_student = mysqli_prepare($conn, $sql_student);

    mysqli_stmt_bind_param($stmt_student, "s", $username);
    mysqli_stmt_execute($stmt_student);

    $result_student = mysqli_stmt_get_result($stmt_student);
    $student = mysqli_fetch_assoc($result_student);

    mysqli_stmt_close($stmt_student);

    // CHECK LECTURERS TABLE
    $sql_lecturer = "SELECT * FROM lecturer WHERE username = ?";
    $stmt_lecturer = mysqli_prepare($conn, $sql_lecturer);

    mysqli_stmt_bind_param($stmt_lecturer, "s", $username);
    mysqli_stmt_execute($stmt_lecturer);

    $result_lecturer = mysqli_stmt_get_result($stmt_lecturer);
    $lecturer = mysqli_fetch_assoc($result_lecturer);

    mysqli_stmt_close($stmt_lecturer);

    // CHECK ADMINS TABLE
    $sql_admin = "SELECT * FROM admin WHERE username = ?";
    $stmt_admin = mysqli_prepare($conn, $sql_admin);
    mysqli_stmt_bind_param($stmt_admin, "s", $username);
    mysqli_stmt_execute($stmt_admin);
    $result_admin = mysqli_stmt_get_result($stmt_admin);
    $admin = mysqli_fetch_assoc($result_admin);
    mysqli_stmt_close($stmt_admin);


    // 3. VALIDATE ACCOUNT
    if (($student && $lecturer) || ($student && $admin) || ($lecturer && $admin)) {
        $_SESSION['login_error'] = "Duplicate username. Please contact administrator.";
    } 
    // NOTE: Switch to password_verify($password, $student['password']) once passwords are hashed
    elseif ($student && $password === $student['password']) {
        session_regenerate_id(true);
        $_SESSION['matric_no'] = $student['matric_no'];
        $_SESSION['student_name'] = $student['full_name'];
        $_SESSION['student_initials'] = $student['initials'];
        $_SESSION['role'] = 'student';

        $_SESSION['login_success'] = "Welcome, " . $student['full_name'] . "!";
        $_SESSION['redirect_url'] = "student/dashboard.php";
    } 
    elseif ($lecturer && $password === $lecturer['password']) {
        session_regenerate_id(true);
        $_SESSION['staff_no'] = $lecturer['staff_no'];
        $_SESSION['lecturer_name'] = $lecturer['full_name'];
        $_SESSION['role'] = 'lecturer';

        $_SESSION['login_success'] = "Welcome, " . $lecturer['full_name'] . "!";
        $_SESSION['redirect_url'] = "lecturer/dashboard.php";
    }
    elseif ($admin && $password === $admin['password']) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_initials'] = 'AD';
        $_SESSION['role'] = 'admin';

        $_SESSION['login_success'] = "Welcome, " . $admin['full_name'] . "!";
        $_SESSION['redirect_url'] = "admin/dashboard.php";
    }
    else {
        $_SESSION['login_error'] = "Invalid username or password.";
    }
}
header("Location: ../login.php");
exit;