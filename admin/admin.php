<?php
// Start session
session_start();

// Include database connection
include "../php/db_connect.php";

// Check if user is logged in
if(!isset($_SESSION['username'])){
    header("Location: ../php/login.php"); // updated path
    exit();
}

// Ensure the user is admin
if($_SESSION['role'] !== 'admin'){
    // Redirect to respective dashboard if wrong role
    if($_SESSION['role'] === 'applicant'){
        header("Location: ../applicant/applicant.php");
        exit();
    } elseif($_SESSION['role'] === 'employer'){
        header("Location: ../employer/employer.php");
        exit();
    } else {
        header("Location: ../php/login.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../dashboard.css">
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <button id="toggleBtn" onclick="toggleSidebar()" aria-label="Toggle sidebar" title="Toggle sidebar">☰</button>

        <a href="#" onclick="viewAllUsers()">View All Users</a>
        <a href="#" onclick="manageUsers()">Manage Users</a>
        <a href="#" onclick="viewJobs()">View Jobs</a>
        <a href="../php/logout.php">Logout</a> <!-- updated path -->
    </div>

    <!-- Main Content -->
    <div class="main">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?></h1>
        <p>Select an option from the menu to continue.</p>
    </div>

<script src="../js/common.js"></script>
<script src="../js/admin.js"></script>

</body>
</html>

