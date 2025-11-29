<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is applicant
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'applicant'){
    header("Location: ../php/login.php");
    exit();
}

$applicant_id = $_SESSION['user_id'] ?? null;

// Fetch all applications with feedback
$applications_with_feedback = [];
$stmt = $conn->prepare("
    SELECT a.id, a.job_id, a.status, a.applied_at, j.job_title, j.job_location,
           (SELECT COUNT(*) FROM feedback WHERE application_id = a.id) as feedback_count
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE a.applicant_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->bind_param("i", $applicant_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $applications_with_feedback[] = $row;
}
$stmt->close();

// Handle feedback details if application is selected
$selected_application = null;
$feedback_list = [];
$application_id = isset($_GET['application_id']) ? intval($_GET['application_id']) : null;

if($application_id){
    // Get application details
    $stmt = $conn->prepare("
        SELECT a.id, a.job_id, a.status, a.applied_at, j.job_title, j.job_location
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        WHERE a.id = ? AND a.applicant_id = ?
    ");
    $stmt->bind_param("ii", $application_id, $applicant_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $selected_application = $result->fetch_assoc();
    $stmt->close();

    if($selected_application){
        // Get feedback for this application
        $stmt = $conn->prepare("
            SELECT f.feedback_text, f.created_at, u.fullname
            FROM feedback f
            JOIN users u ON f.employer_id = u.id
            WHERE f.application_id = ?
            ORDER BY f.created_at DESC
        ");
        $stmt->bind_param("i", $application_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()){
            $feedback_list[] = $row;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Feedback</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f8f8;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 700px;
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

        .app-info {
            background: #f0f0f0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #0056b3;
        }

        .app-info p {
            margin: 8px 0;
        }

        .status-pending { color: #ff9800; }
        .status-reviewed { color: #2196f3; }
        .status-accepted { color: #4caf50; }
        .status-rejected { color: #f44336; }

        .feedback-item {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #0056b3;
        }

        .feedback-item h4 {
            margin: 0 0 10px;
            color: #0056b3;
        }

        .feedback-item p {
            margin: 8px 0;
        }

        .feedback-date {
            font-size: 12px;
            color: #999;
        }

        .no-feedback {
            text-align: center;
            color: #999;
            padding: 30px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .feedback-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        .feedback-sent { background: #4caf50; color: white; }
        .no-feedback-badge { background: #ff9800; color: white; }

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

        .view-details-btn {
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

        .view-details-btn:hover {
            background: #003f87;
        }

        .back-to-list {
            margin-bottom: 20px;
        }

        .back-to-list a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }

        .back-to-list a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="applicant.php">← Back to Dashboard</a></div>

    <?php if($selected_application): ?>
        <!-- FEEDBACK DETAILS VIEW -->
        <div class="back-to-list">
            
        </div>
        <h2>Feedback for: <?php echo htmlspecialchars($selected_application['job_title']); ?></h2>

        <div class="app-info">
            <p><strong>Job:</strong> <?php echo htmlspecialchars($selected_application['job_title']); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($selected_application['job_location']); ?></p>
            <p><strong>Status:</strong> <span class="status-<?php echo strtolower($selected_application['status']); ?>"><?php echo ucfirst($selected_application['status']); ?></span></p>
            <p><strong>Applied On:</strong> <?php echo date('M d, Y', strtotime($selected_application['applied_at'])); ?></p>
        </div>

        <h3>Feedback from Employers</h3>
        <?php if(count($feedback_list) > 0): ?>
            <?php foreach($feedback_list as $feedback): ?>
                <div class="feedback-item">
                    <h4><?php echo htmlspecialchars($feedback['fullname']); ?></h4>
                    <p><?php echo nl2br(htmlspecialchars($feedback['feedback_text'])); ?></p>
                    <p class="feedback-date">Sent on <?php echo date('M d, Y H:i', strtotime($feedback['created_at'])); ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-feedback">
                <p>No feedback received yet.</p>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- APPLICATIONS LIST VIEW -->
        <h2>View Feedback</h2>
        
        <?php if(count($applications_with_feedback) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Applied On</th>
                        <th>Feedback</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($applications_with_feedback as $app): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                            <td><?php echo htmlspecialchars($app['job_location']); ?></td>
                            <td><span class="status-<?php echo strtolower($app['status']); ?>"><?php echo ucfirst($app['status']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                            <td>
                                <?php if($app['feedback_count'] > 0): ?>
                                    <span class="feedback-badge feedback-sent"><?php echo $app['feedback_count']; ?> Feedback</span>
                                <?php else: ?>
                                    <span class="feedback-badge no-feedback-badge">No Feedback</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="view_feedback.php?application_id=<?php echo $app['id']; ?>" class="view-details-btn">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-feedback">
                <p>You haven't applied for any jobs yet. <a href="view_job.php">Browse available jobs</a></p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>
