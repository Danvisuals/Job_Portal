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

// Fetch all applications with feedback status
$applications_pending_feedback = [];
$stmt = $conn->prepare("
    SELECT a.id, a.applicant_id, a.job_id, a.status, a.applied_at, 
           u.fullname, u.email, j.job_title,
           (SELECT COUNT(*) FROM feedback WHERE application_id = a.id) as feedback_count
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
    $applications_pending_feedback[] = $row;
}
$stmt->close();

// Handle feedback submission if applicant_id is provided
$applicant_id = $_GET['applicant_id'] ?? null;
$application_id = $_GET['application_id'] ?? null;
$applicant = null;
$success = false;
$error = "";

if($applicant_id && $application_id){
    // Get applicant details
    $stmt = $conn->prepare("SELECT fullname, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $applicant_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $applicant = $result->fetch_assoc();
    $stmt->close();

    // Handle feedback submission
    if(isset($_POST['submit_feedback'])){
        $feedback_text = trim($_POST['feedback_text']);
        
        if(empty($feedback_text)){
            $error = "Feedback cannot be empty!";
        } else {
            // Insert feedback into database
            $stmt = $conn->prepare("INSERT INTO feedback (employer_id, applicant_id, application_id, feedback_text) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $employer_id, $applicant_id, $application_id, $feedback_text);
            
            if($stmt->execute()){
                $success = true;
            } else {
                $error = "Error saving feedback: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Feedback</title>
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

        .feedback-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        .feedback-sent { background: #4caf50; color: white; }
        .no-feedback { background: #ff9800; color: white; }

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

        .no-data {
            text-align: center;
            color: #999;
            padding: 40px;
            font-size: 16px;
        }

        /* Feedback Form Section */
        .feedback-form-container {
            display: none;
            background: #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            border: 2px solid #0056b3;
        }

        .feedback-form-container.active {
            display: block;
        }

        .applicant-info {
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #0056b3;
        }

        .applicant-info p {
            margin: 5px 0;
        }

        label {
            display: block;
            margin: 15px 0 8px;
            font-weight: bold;
            color: #333;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #bfc9e0;
            border-radius: 6px;
            font-size: 14px;
            resize: vertical;
            min-height: 150px;
            box-sizing: border-box;
        }

        button {
            padding: 10px 20px;
            margin-top: 15px;
            background: #0056b3;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #003f87;
        }

        .close-form-btn {
            background: #999;
            margin-left: 10px;
        }

        .close-form-btn:hover {
            background: #777;
        }

        .success {
            background: #4caf50;
            color: white;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }

        .error {
            background: #f44336;
            color: white;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="employer.php">← Back to Dashboard</a></div>
    <h2>Send Feedback to Applicants</h2>

    <?php if($success): ?>
        <div class="success">
            <p>✓ Feedback sent successfully!</p>
        </div>
        <?php 
            // Refresh the feedback list
            $stmt = $conn->prepare("
                SELECT a.id, a.applicant_id, a.job_id, a.status, a.applied_at, 
                       u.fullname, u.email, j.job_title,
                       (SELECT COUNT(*) FROM feedback WHERE application_id = a.id) as feedback_count
                FROM applications a
                JOIN users u ON a.applicant_id = u.id
                JOIN jobs j ON a.job_id = j.id
                WHERE j.employer_id = ?
                ORDER BY a.applied_at DESC
            ");
            $stmt->bind_param("i", $employer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $applications_pending_feedback = [];
            while($row = $result->fetch_assoc()){
                $applications_pending_feedback[] = $row;
            }
            $stmt->close();
        ?>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Feedback Form -->
    <?php if($applicant): ?>
        <div class="feedback-form-container active" id="feedbackForm">
            <h3>Send Feedback</h3>
            <div class="applicant-info">
                <p><strong>Applicant:</strong> <?php echo htmlspecialchars($applicant['fullname']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($applicant['email']); ?></p>
            </div>

            <form action="" method="POST">
                <label for="feedback">Your Feedback:</label>
                <textarea name="feedback_text" id="feedback" required placeholder="Enter your feedback here..."></textarea>
                <button type="submit" name="submit_feedback">Send Feedback</button>
                <button type="button" class="close-form-btn" onclick="closeFeedbackForm()">Cancel</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Applications List -->
    <h3 style="margin-top: 30px;">Applications</h3>
    <?php if(count($applications_pending_feedback) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Applicant Name</th>
                    <th>Email</th>
                    <th>Job Title</th>
                    <th>Status</th>
                    <th>Applied On</th>
                    <th>Feedback</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($applications_pending_feedback as $app): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($app['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($app['email']); ?></td>
                        <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                        <td><?php echo ucfirst($app['status']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                        <td>
                            <?php if($app['feedback_count'] > 0): ?>
                                <span class="feedback-badge feedback-sent">Sent</span>
                            <?php else: ?>
                                <span class="feedback-badge no-feedback">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?applicant_id=<?php echo $app['applicant_id']; ?>&application_id=<?php echo $app['id']; ?>" class="action-btn">Send Feedback</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">
            <p>No applications to provide feedback on.</p>
        </div>
    <?php endif; ?>
</div>

<script>
function closeFeedbackForm() {
    window.location.href = "send_feedback.php";
}
</script>

</body>
</html>
