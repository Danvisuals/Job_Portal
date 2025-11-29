<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is admin
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../php/login.php");
    exit();
}

$message = "";
$error = "";

// Handle delete job
if(isset($_GET['delete_id'])){
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if($stmt->execute()){
        $message = "Job deleted successfully.";
    } else {
        $error = "Failed to delete job.";
    }
    $stmt->close();
}

// Fetch all jobs with employer info
$jobs = [];
$stmt = $conn->prepare("SELECT j.id, j.job_title, j.job_description, j.job_location, j.job_type, j.salary, j.deadline, j.created_at, u.fullname as employer_name FROM jobs j JOIN users u ON j.employer_id = u.id ORDER BY j.created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $jobs[] = $row;
}
$stmt->close();

// Count statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM jobs");
$stmt->execute();
$total_jobs = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications");
$stmt->execute();
$total_applications = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Jobs</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f8f8;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            background: #fff;
            padding: 25px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.1);
        }

        h2 {
            color: #0056b3;
            margin-bottom: 20px;
        }

        .back-link {
            margin-bottom: 20px;
        }

        .back-link a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: none;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #0056b3;
        }

        .stat-card h3 {
            margin: 0;
            color: #0056b3;
            font-size: 28px;
        }

        .stat-card p {
            margin: 5px 0 0;
            color: #666;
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

        .job-title {
            color: #0056b3;
            font-weight: bold;
        }

        .job-type-full { background: #4caf50; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        .job-type-part { background: #2196f3; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        .job-type-contract { background: #ff9800; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }

        .btn-delete {
            background: #f44336;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-delete:hover {
            background: #d32f2f;
        }

        .btn-view {
            background: #2196f3;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
            margin-right: 5px;
        }

        .btn-view:hover {
            background: #1976d2;
        }

        .description-preview {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="../admin/admin.php">← Back to Dashboard</a></div>
    <h2>All Posted Jobs</h2>

    <?php if($message): ?>
        <div class="message success"><?php echo $message; ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="message error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card">
            <h3><?php echo $total_jobs; ?></h3>
            <p>Total Jobs</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_applications; ?></h3>
            <p>Applications</p>
        </div>
    </div>

    <?php if(count($jobs) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Job Title</th>
                    <th>Location</th>
                    <th>Type</th>
                    <th>Salary</th>
                    <th>Posted By</th>
                    <th>Description</th>
                    <th>Deadline</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($jobs as $job): ?>
                    <tr>
                        <td class="job-title"><?php echo htmlspecialchars($job['job_title']); ?></td>
                        <td><?php echo htmlspecialchars($job['job_location']); ?></td>
                        <td>
                            <?php
                            $type_class = 'job-type-' . strtolower($job['job_type']);
                            if(!in_array($type_class, ['job-type-full', 'job-type-part', 'job-type-contract'])){
                                $type_class = 'job-type-full';
                            }
                            ?>
                            <span class="<?php echo $type_class; ?>">
                                <?php echo ucfirst($job['job_type']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($job['salary']); ?></td>
                        <td><?php echo htmlspecialchars($job['employer_name']); ?></td>
                        <td>
                            <div class="description-preview" title="<?php echo htmlspecialchars($job['job_description']); ?>">
                                <?php echo htmlspecialchars(substr($job['job_description'], 0, 50)); ?>...
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($job['deadline']); ?></td>
                        <td>
                            <a href="?delete_id=<?php echo $job['id']; ?>" onclick="return confirm('Are you sure you want to delete this job?');" class="btn-delete">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div style="text-align: center; color: #999; padding: 40px;">
            <p>No jobs posted yet.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
