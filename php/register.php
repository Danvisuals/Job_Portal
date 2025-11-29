<?php
// Include database connection
include "db_connect.php"; // go up one folder

// Check if form is submitted
if(isset($_POST['register'])){

    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Check if passwords match
    if($password !== $confirm){
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit();
    }

    // Check if username or email already exists
    $check = $conn->query("SELECT * FROM users WHERE username='$username' OR email='$email'");
    if($check->num_rows > 0){
        echo "<script>alert('Username or Email already exists!'); window.history.back();</script>";
        exit();
    }

    // Hash the password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // Insert user into database
    $sql = "INSERT INTO users(fullname, email, username, password, role) 
            VALUES ('$fullname', '$email', '$username', '$hashed', '$role')";

    if($conn->query($sql)){
        echo "<script>alert('Registration Successful! You can now login.'); window.location='../login.html';</script>";
    } else {
        echo "<script>alert('Error occurred, try again!'); window.history.back();</script>";
    }
}
?>
