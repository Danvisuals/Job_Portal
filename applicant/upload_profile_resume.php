<?php
session_start();
include "../php/db_connect.php";

// Check applicant
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'applicant'){
    header("Location: ../php/login.php");
    exit();
}

$applicant_id = $_SESSION['user_id'] ?? null;
$message = "";
$error = "";

// Ensure uploads directory exists
$uploadDir = __DIR__ . '/../uploads/resumes/';
if(!is_dir($uploadDir)){
    mkdir($uploadDir, 0755, true);
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(!isset($_FILES['resume']) || $_FILES['resume']['error'] === UPLOAD_ERR_NO_FILE){
        $error = 'Please select a file to upload.';
    } else {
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
            $safeName = uniqid('profile_resume_', true) . '.' . $ext;
            $target = $uploadDir . $safeName;
            if(move_uploaded_file($file['tmp_name'], $target)){
                // Ensure profile_resumes table exists
                $create = "CREATE TABLE IF NOT EXISTS profile_resumes (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    applicant_id INT NOT NULL,
                    filename VARCHAR(255) NOT NULL,
                    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE
                )";
                if(!$conn->query($create)){
                    // If creating table fails, remove uploaded file
                    @unlink($target);
                    $error = 'Failed to prepare storage table: ' . $conn->error;
                } else {
                    // Insert record
                    $stmt = $conn->prepare("INSERT INTO profile_resumes (applicant_id, filename) VALUES (?, ?)");
                    $stmt->bind_param("is", $applicant_id, $safeName);
                    if($stmt->execute()){
                        $message = 'Resume uploaded successfully.';
                    } else {
                        $error = 'Failed to save resume record.';
                        @unlink($target);
                    }
                    $stmt->close();
                }
            } else {
                $error = 'Failed to move uploaded file.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Upload Resume</title>
    <style>
        body{font-family:Arial, sans-serif;background:#f8f8f8;margin:0;padding:0}
        .container{max-width:700px;margin:40px auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,0.08)}
        h2{color:#0056b3;text-align:center}
        .back{margin-bottom:12px}
        .back a{color:#0056b3;text-decoration:none;font-weight:bold}
        .message{padding:12px;border-radius:6px;margin-bottom:12px}
        .success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
        .error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
        .file-input{margin:12px 0}
        button{background:#0056b3;color:#fff;padding:10px 16px;border:none;border-radius:6px;cursor:pointer}
        button:hover{background:#004085}
    </style>
</head>
<body>
<div class="container">
    <div class="back"><a href="applicant.php">← Back to Dashboard</a></div>
    <h2>Upload Resume to Profile</h2>

    <?php if($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="file-input">
            <label for="resume">Select Resume (PDF/DOC/DOCX/TXT, max 2MB)</label><br>
            <input type="file" name="resume" id="resume" accept=".pdf,.doc,.docx,.txt">
        </div>
        <button type="submit">Upload Resume</button>
    </form>

    <hr style="margin:18px 0">
    <h3>Your Uploaded Resumes</h3>
    <?php
    // Ensure profile_resumes table exists before selecting
    $create_table_sql = "CREATE TABLE IF NOT EXISTS profile_resumes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        applicant_id INT NOT NULL,
        filename VARCHAR(255) NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    if(!$conn->query($create_table_sql)){
        // If creation fails, show message but continue (avoid fatal)
        echo '<div class="message error">Failed to prepare resume storage: ' . htmlspecialchars($conn->error) . '</div>';
    }

    // Show existing uploads
    $stmt = $conn->prepare("SELECT id, filename, uploaded_at FROM profile_resumes WHERE applicant_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $applicant_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res->num_rows > 0){
        echo '<ul>';
        while($row = $res->fetch_assoc()){
            echo '<li><a href="../uploads/resumes/' . urlencode($row['filename']) . '" target="_blank">' . htmlspecialchars($row['filename']) . '</a> - ' . date('M d, Y H:i', strtotime($row['uploaded_at'])) . '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p style="color:#666">No resumes uploaded yet.</p>';
    }
    $stmt->close();
    ?>
</div>
</body>
</html>
