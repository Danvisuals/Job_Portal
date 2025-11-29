<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is employer
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'employer'){
    header("Location: ../php/login.php");
    exit();
}

// Get user_id from session
$employer_id = $_SESSION['user_id'] ?? null;
if(!$employer_id){
    header("Location: ../employer/employer.php");
    exit();
}

// Handle form submission
if(isset($_POST['post_job'])){
    $title = trim($_POST['job_title']);
    $description = trim($_POST['job_description']);
    $location = trim($_POST['job_location']);
    $type = $_POST['job_type'];
    $salary = trim($_POST['salary']);
    $deadline = $_POST['deadline'];

    $stmt = $conn->prepare("INSERT INTO jobs (employer_id, job_title, job_description, job_location, job_type, salary, deadline) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $employer_id, $title, $description, $location, $type, $salary, $deadline);

    if($stmt->execute()){
        $success = "Job posted successfully!";
    } else {
        $error = "Error posting job: " . $stmt->error;
    }

    $stmt->close();
}

// Fetch jobs posted by this employer
$jobs = [];
$stmt = $conn->prepare("SELECT * FROM jobs WHERE employer_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $employer_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $jobs[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Post Job</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f8f8f8;
    margin: 0;
    padding: 0;
}

.container {
    max-width: 900px;
    margin: 40px auto;
    background: #fff;
    padding: 25px 20px;
    border-radius: 10px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.1);
}

h2 {
    color: #0056b3;
    margin-bottom: 20px;
    text-align: center;
}

input, textarea, select, button {
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    font-size: 15px;
    border-radius: 6px;
    border: 1px solid #bfc9e0;
}

textarea { resize: vertical; min-height: 100px; }

button {
    background: #0056b3;
    color: white;
    border: none;
    cursor: pointer;
    font-size: 16px;
    margin-top: 12px;
}

button:hover { background: #003f87; }

.success { color: green; text-align: center; }
.error { color: red; text-align: center; }

/* Job Grid */
.job-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.job-card {
    background: #f1f1f1;
    padding: 15px;
    border-radius: 8px;
}

.job-card h3 { margin: 0 0 10px 0; color: #0056b3; }
.job-card p { margin: 5px 0; font-size: 14px; }

.back-link { margin-bottom: 20px; }
.back-link a { color: #0056b3; text-decoration: none; font-weight: bold; }
.back-link a:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="employer.php"> Back to Dashboard</a></div>
    <h2>Post a Job</h2>

    <?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>
    <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

    <form action="" method="POST">
        <input type="text" name="job_title" placeholder="Job Title" required>
        <textarea name="job_description" placeholder="Job Description" required></textarea>
        <input type="text" name="job_location" placeholder="Job Location" required>
        <select name="job_type" required>
            <option value="" disabled selected>Select Job Type</option>
            <option value="Full-time">Full-time</option>
            <option value="Part-time">Part-time</option>
            <option value="Internship">Internship</option>
        </select>
        <input type="text" name="salary" placeholder="Salary (optional)">
        <input type="date" name="deadline" placeholder="Application Deadline (optional)">
        <button type="submit" name="post_job">Post Job</button>
    </form>

    <?php if(count($jobs) > 0): ?>
        <h2 style="margin-top: 40px;">Your Posted Jobs</h2>
        <div class="job-grid">
            <?php foreach($jobs as $job): ?>
                <div class="job-card">
                    <h3><?php echo htmlspecialchars($job['job_title']); ?></h3>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars($job['job_type']); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($job['job_location']); ?></p>
                    <?php if(!empty($job['salary'])): ?>
                        <p><strong>Salary:</strong> <?php echo htmlspecialchars($job['salary']); ?></p>
                    <?php endif; ?>
                    <?php if(!empty($job['deadline'])): ?>
                        <p><strong>Deadline:</strong> <?php echo htmlspecialchars($job['deadline']); ?></p>
                    <?php endif; ?>
                    <p><?php echo nl2br(htmlspecialchars($job['job_description'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
