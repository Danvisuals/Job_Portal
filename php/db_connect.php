<?php
// DATABASE CONNECTION

$host = "localhost";       // Server name (XAMPP uses localhost)
$user = "root";            // Default username for MySQL in XAMPP
$pass = "";                // Default password is empty (leave blank)
$db   = "job_portal";      // Your database name

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// If successful (optional message during development)
// echo "Connected Successfully";
?>