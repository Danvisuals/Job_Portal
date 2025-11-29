<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is applicant
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'applicant'){
    header("Location: ../php/login.php");
    exit();
}


$applicant_id = $_SESSION['user_id'] ?? null;
$job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : null;

// Initialize
$job = null;
$success = false;
$error = $error ?? "";

if($job_id){
    // Get job details
    $stmt = $conn->prepare("SELECT job_title, job_description FROM jobs WHERE id = ?");
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $job = $result->fetch_assoc();
    $stmt->close();

    if(!$job){
        $error = "The job you selected cannot be found. It may have been removed.";
    }
} else {
    $error = "No job selected. Please browse available jobs to apply.";
}

// Handle application submission only if job exists
if($job && isset($_POST['apply'])){
    // Check if already applied
    $check = $conn->prepare("SELECT id FROM applications WHERE applicant_id = ? AND job_id = ?");
    $check->bind_param("ii", $applicant_id, $job_id);
    $check->execute();
    $check_result = $check->get_result();
    
    if($check_result->num_rows > 0){
        $error = "You have already applied for this job!";
    } else {
        // Handle resume upload (optional but recommended)
        $resume_filename = null;
        if(isset($_FILES['resume']) && $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE){
            $uploadDir = __DIR__ . '/../uploads/resumes/';
            if(!is_dir($uploadDir)){
                mkdir($uploadDir, 0755, true);
            }

            $file = $_FILES['resume'];
            $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'];
            $maxSize = 2 * 1024 * 1024; // 2MB

            if($file['error'] !== UPLOAD_ERR_OK){
                $error = 'Error uploading file.';
            } elseif(!in_array($file['type'], $allowed)){
                $error = 'Invalid file type. Allowed: PDF, DOC, DOCX, TXT.';
            } elseif($file['size'] > $maxSize){
                $error = 'File too large. Maximum 2MB allowed.';
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $safeName = uniqid('resume_', true) . '.' . $ext;
                $target = $uploadDir . $safeName;
                if(move_uploaded_file($file['tmp_name'], $target)){
                    $resume_filename = $safeName;
                } else {
                    $error = 'Failed to move uploaded file.';
                }
            }
        }

        if(empty($error)){
            // Insert application with optional resume filename
            $stmt = $conn->prepare("INSERT INTO applications (applicant_id, job_id, resume_file, status) VALUES (?, ?, ?, 'pending')");
            $stmt->bind_param("iis", $applicant_id, $job_id, $resume_filename);

            if($stmt->execute()){
                $success = true;
            } else {
                $error = "Error submitting application: " . $stmt->error;
                // If file was uploaded but DB failed, remove uploaded file
                if($resume_filename && file_exists($uploadDir . $resume_filename)){
                    @unlink($uploadDir . $resume_filename);
                }
            }
            $stmt->close();
        }
    }
    $check->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Job</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f8f8;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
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

        .job-info {
            background: #f0f0f0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #0056b3;
        }

        .job-info h3 {
            margin: 0 0 10px;
            color: #0056b3;
        }

        .job-info p {
            margin: 5px 0;
            font-size: 14px;
        }

        button {
            width: 100%;
            padding: 10px;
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

        .success {
            background: #4caf50;
            color: white;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }

        .error {
            background: #f44336;
            color: white;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="view_job.php">← Back to Jobs</a></div>
    <h2>Apply for Job</h2>

    <?php if($success): ?>
        <div class="success">
            <p>✓ Application submitted successfully!</p>
            <p><a href="track_application.php" style="color: white; text-decoration: underline;">View your applications</a></p>
        </div>
    <?php else: ?>
        <?php if($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
            <?php if($job): ?>
                <div class="job-info">
                    <h3><?php echo htmlspecialchars($job['job_title']); ?></h3>
                    <p><?php echo nl2br(htmlspecialchars($job['job_description'])); ?></p>
                </div>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div style="margin: 10px 0;">
                        <label for="resume" style="font-weight:bold;">Upload Resume (PDF, DOC, DOCX, TXT - max 2MB)</label><br>
                        <input type="file" name="resume" id="resume" accept=".pdf,.doc,.docx,.txt" style="margin-top:8px;" />
                    </div>
                    <p style="margin: 15px 0; color: #333;">Attach your resume (optional) and click the button below to submit your application for this job.</p>
                    <button type="submit" name="apply">Upload & Submit Application</button>
                </form>
            <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>
