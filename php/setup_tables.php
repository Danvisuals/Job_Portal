<?php
// DATABASE SETUP - Create required tables

include "db_connect.php";

// SQL to create jobs table
$sql_jobs = "CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT NOT NULL,
    job_title VARCHAR(255) NOT NULL,
    job_description TEXT NOT NULL,
    job_location VARCHAR(255) NOT NULL,
    job_type VARCHAR(100) NOT NULL,
    salary VARCHAR(255),
    deadline DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES users(id)
)";

// Execute the query
if ($conn->query($sql_jobs) === TRUE) {
    echo "Jobs table created successfully!<br>";
} else {
    echo "Error creating jobs table: " . $conn->error . "<br>";
}

// SQL to create applications table (for applicants)
$sql_applications = "CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    job_id INT NOT NULL,
    resume_file VARCHAR(255),
    status VARCHAR(50) DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (applicant_id) REFERENCES users(id),
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
)";

if ($conn->query($sql_applications) === TRUE) {
    echo "Applications table created successfully!<br>";
} else {
    echo "Error creating applications table: " . $conn->error . "<br>";
}

// SQL to create feedback table
$sql_feedback = "CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT NOT NULL,
    applicant_id INT NOT NULL,
    application_id INT,
    feedback_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES users(id),
    FOREIGN KEY (applicant_id) REFERENCES users(id),
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL
)";

if ($conn->query($sql_feedback) === TRUE) {
    echo "Feedback table created successfully!<br>";
} else {
    echo "Error creating feedback table: " . $conn->error . "<br>";
}

echo "<br><strong>All tables have been set up!</strong>";
$conn->close();
?>
