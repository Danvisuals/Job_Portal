<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is applicant
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'applicant'){
    header("Location: ../php/login.php");
    exit();
}

$applicant_id = $_SESSION['user_id'] ?? null;

// Fetch all jobs posted by employers
$jobs = [];
$stmt = $conn->prepare("SELECT id, job_title, job_description, job_location, job_type, salary, deadline, employer_id FROM jobs ORDER BY created_at DESC");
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
    <title>View Jobs</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f8f8;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1000px;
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

        .back-link {
            margin-bottom: 20px;
        }

        .back-link a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .job-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .job-card {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #0056b3;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .job-card h3 {
            color: #0056b3;
            margin: 0 0 10px;
        }

        .job-card p {
            margin: 8px 0;
            font-size: 14px;
            color: #333;
        }

        .job-type {
            display: inline-block;
            background: #0056b3;
            color: white;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            margin-top: 10px;
        }

        .apply-btn {
            display: inline-block;
            background: #0056b3;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            margin-top: 10px;
            cursor: pointer;
            border: none;
            font-size: 14px;
        }

        .apply-btn:hover {
            background: #003f87;
        }

        .no-jobs {
            text-align: center;
            color: #999;
            padding: 40px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="applicant.php">← Back to Dashboard</a></div>
    <h2>Available Jobs</h2>

    <?php if(count($jobs) > 0): ?>
        <div class="job-grid">
            <?php foreach($jobs as $job): ?>
                <div class="job-card">
                    <h3><?php echo htmlspecialchars($job['job_title']); ?></h3>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($job['job_location']); ?></p>
                    <p><strong>Description:</strong> <?php echo substr(htmlspecialchars($job['job_description']), 0, 100); ?>...</p>
                    <span class="job-type"><?php echo htmlspecialchars($job['job_type']); ?></span>
                    <?php if(!empty($job['salary'])): ?>
                        <p><strong>Salary:</strong> <?php echo htmlspecialchars($job['salary']); ?></p>
                    <?php endif; ?>
                    <?php if(!empty($job['deadline'])): ?>
                        <p><strong>Deadline:</strong> <?php echo date('M d, Y', strtotime($job['deadline'])); ?></p>
                    <?php endif; ?>
                    <a href="upload_resume.php?job_id=<?php echo $job['id']; ?>" class="apply-btn">Apply Now</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-jobs">
            <p>No jobs available at the moment.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
