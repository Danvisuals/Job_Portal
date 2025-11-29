<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is applicant
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'applicant'){
    header("Location: ../php/login.php");
    exit();
}

$applicant_id = $_SESSION['user_id'] ?? null;

// Fetch all applications for this applicant
$applications = [];
$stmt = $conn->prepare("
    SELECT a.id, a.job_id, a.status, a.applied_at, a.resume_file, j.job_title, j.job_location
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE a.applicant_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->bind_param("i", $applicant_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $applications[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Applications</title>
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

        .back-link {
            margin-bottom: 20px;
        }

        .back-link a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th {
            background: #0056b3;
            color: white;
            padding: 12px;
            text-align: left;
        }

        table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        table tr:hover {
            background: #f9f9f9;
        }

        .status-pending { color: #ff9800; font-weight: bold; }
        .status-reviewed { color: #2196f3; font-weight: bold; }
        .status-accepted { color: #4caf50; font-weight: bold; }
        .status-rejected { color: #f44336; font-weight: bold; }

        .no-data {
            text-align: center;
            color: #999;
            padding: 40px;
        }

        .view-feedback-btn {
            padding: 6px 12px;
            background: #0056b3;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .view-feedback-btn:hover {
            background: #003f87;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="applicant.php">← Back to Dashboard</a></div>
    <h2>Track Your Applications</h2>

    <?php if(count($applications) > 0): ?>
        <table>
            <thead>
                <tr>
                            <th>Job Title</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Applied On</th>
                        </tr>
            </thead>
            <tbody>
                <?php foreach($applications as $app): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                        <td><?php echo htmlspecialchars($app['job_location']); ?></td>
                                <td>
                            <span class="status-<?php echo strtolower($app['status']); ?>">
                                <?php echo ucfirst($app['status']); ?>
                            </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">
            <p>You haven't applied for any jobs yet. <a href="view_job.php">Browse available jobs</a></p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
