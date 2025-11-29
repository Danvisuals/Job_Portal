<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is employer
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'employer'){
    header("Location: ../php/login.php");
    exit();
}

$employer_id = $_SESSION['user_id'] ?? null;
if(!$employer_id){
    header("Location: employer.php");
    exit();
}

$success_message = '';
if(isset($_GET['success'])){
    $success_message = 'Application status updated successfully!';
}

// Handle accept/reject actions from employer
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_action'], $_POST['application_id'])){
    $action = $_POST['app_action'];
    $application_id = intval($_POST['application_id']);
    if(in_array($action, ['accept','reject'])){
        $new_status = $action === 'accept' ? 'accepted' : 'rejected';
        // Verify employer owns this application before updating
        $verify = $conn->prepare("SELECT j.employer_id FROM applications a JOIN jobs j ON a.job_id = j.id WHERE a.id = ?");
        $verify->bind_param("i", $application_id);
        $verify->execute();
        $result = $verify->get_result();
        $verify->close();
        
        if($row = $result->fetch_assoc()){
            if($row['employer_id'] == $employer_id){
                $update = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
                $update->bind_param("si", $new_status, $application_id);
                if($update->execute()){
                    $update->close();
                    header("Location: view_applications.php?success=1");
                    exit();
                } else {
                    error_log("Update failed: " . $update->error);
                    $update->close();
                }
            }
        }
    }
    header("Location: view_applications.php");
    exit();
}

// Fetch all jobs posted by this employer
$jobs = [];
$stmt = $conn->prepare("SELECT id, job_title FROM jobs WHERE employer_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $employer_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $jobs[] = $row;
}
$stmt->close();

// Fetch applications for jobs posted by this employer
$applications = [];
$stmt = $conn->prepare("
    SELECT a.id, a.applicant_id, a.job_id, a.status, a.applied_at, a.resume_file,
           u.fullname, u.email, j.job_title
    FROM applications a
    JOIN users u ON a.applicant_id = u.id
    JOIN jobs j ON a.job_id = j.id
    WHERE j.employer_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->bind_param("i", $employer_id);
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
    <title>View Applications</title>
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
        .status-accepted { color: #4caf50; font-weight: bold; }
        .status-rejected { color: #f44336; font-weight: bold; }

        .no-data {
            text-align: center;
            color: #999;
            padding: 40px;
            font-size: 16px;
        }

        .action-btn {
            padding: 6px 12px;
            margin: 0 4px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            background: #0056b3;
            color: white;
        }

        .action-btn:hover {
            background: #003f87;
        }

        .success-message {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="employer.php">← Back to Dashboard</a></div>
    <h2>View Applications</h2>

    <?php if(!empty($success_message)): ?>
        <div class="success-message"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <?php if(count($applications) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Applicant Name</th>
                    <th>Email</th>
                    <th>Job Title</th>
                    <th>Resume</th>
                    <th>Applied On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($applications as $app): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($app['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($app['email']); ?></td>
                        <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                        <td>
                            <?php if(!empty($app['resume_file'])): ?>
                                <a href="../uploads/resumes/<?php echo urlencode($app['resume_file']); ?>" target="_blank">Download</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                        <td>
                            <form method="POST" style="display:inline-block; margin-right:6px;">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="app_action" value="accept">
                                <button type="submit" class="action-btn" style="background:#4caf50;">Accept</button>
                            </form>
                            <form method="POST" style="display:inline-block;">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="app_action" value="reject">
                                <button type="submit" class="action-btn" style="background:#f44336;">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">
            <p>No applications received yet.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
