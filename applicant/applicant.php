<?php
// Start session
session_start();

// Include database connection
include "../php/db_connect.php";

// Check if user is logged in
if(!isset($_SESSION['username'])){
    header("Location: ../php/login.php");  // updated path
    exit();
}

// Ensure the user is applicant
if($_SESSION['role'] !== 'applicant'){
    // Redirect to respective dashboard if wrong role
    if($_SESSION['role'] === 'employer'){
        header("Location: ../employer/employer.php");
        exit();
    } elseif($_SESSION['role'] === 'admin'){
        header("Location: ../admin/admin.php");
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
    <title>Applicant Dashboard</title>
    <link rel="stylesheet" href="../dashboard.css">
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <button id="toggleBtn" onclick="toggleSidebar()">☰</button>

        <a href="#" onclick="loadJobs()">View Jobs</a>
        <a href="#" onclick="uploadResume()">Upload Resume</a>
        <a href="#" onclick="trackApplications()">Track Applications</a>
        <a href="#" onclick="viewFeedback()">View Feedback</a>
        <a href="../php/logout.php">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?></h1>
        <p>Select an option from the menu to continue.</p>
    </div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("collapsed");
}
</script>

<script src="../js/common.js"></script>
<script src="../js/applicant.js"></script>

</body>
</html>
