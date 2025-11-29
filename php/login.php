<?php
session_start();

// Include database connection
include "db_connect.php";

// Make sure form was submitted
if(!isset($_POST['login'])){
    header("Location: ../php/login.php");
    exit();
}

$username = $_POST['username'];
$password = $_POST['password'];
$selected_role = $_POST['role']; // role selected in form

// Fetch user from database
$stmt = $conn->prepare("SELECT id, username, fullname, password, role FROM users WHERE username=? AND role=?");
$stmt->bind_param("ss", $username, $selected_role);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 1){
    $user = $result->fetch_assoc();
    if(password_verify($password, $user['password'])){
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];

        // Redirect based on role
        $role = strtolower(trim($user['role']));
        if ($role === 'admin') {
            header('Location: ../admin/admin.php');
        } elseif ($role === 'employer') {
            header('Location: ../employer/employer.php');
        } else {
            header('Location: ../applicant/applicant.php');
        }
        exit();
    } else {
        echo "<script>alert('Incorrect password!'); window.location='../php/login.php';</script>";
    }
} else {
    echo "<script>alert('User not found or role mismatch!'); window.location='../php/login.php';</script>";
}
?>
