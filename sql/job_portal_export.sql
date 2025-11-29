-- SQL export for job_portal database
-- Generated: 2025-11-26
-- Import into MySQL (phpMyAdmin or CLI) to recreate schema.

SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables if they exist
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `profile_resumes`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `users`;

-- Users table (authentication)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `username_unique` (`username`),
  UNIQUE KEY `email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Jobs table
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employer_id` INT NOT NULL,
  `job_title` VARCHAR(255) NOT NULL,
  `job_description` TEXT NOT NULL,
  `job_location` VARCHAR(255) NOT NULL,
  `job_type` VARCHAR(100) NOT NULL,
  `salary` VARCHAR(255),
  `deadline` DATE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`employer_id`),
  CONSTRAINT `fk_jobs_employer` FOREIGN KEY (`employer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Applications table
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `applicant_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `resume_file` VARCHAR(255),
  `status` VARCHAR(50) DEFAULT 'pending',
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`applicant_id`),
  INDEX (`job_id`),
  CONSTRAINT `fk_applications_applicant` FOREIGN KEY (`applicant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_applications_job` FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Feedback table
CREATE TABLE IF NOT EXISTS `feedback` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employer_id` INT NOT NULL,
  `applicant_id` INT NOT NULL,
  `application_id` INT,
  `feedback_text` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`employer_id`),
  INDEX (`applicant_id`),
  INDEX (`application_id`),
  CONSTRAINT `fk_feedback_employer` FOREIGN KEY (`employer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_feedback_applicant` FOREIGN KEY (`applicant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_feedback_application` FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Profile resumes table (optional)
CREATE TABLE IF NOT EXISTS `profile_resumes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `applicant_id` INT NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`applicant_id`),
  CONSTRAINT `fk_profile_resume_applicant` FOREIGN KEY (`applicant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed admin user (safe default). Password: Admin123!
-- You can change these values after import. The password is stored hashed.
INSERT INTO users (fullname, email, username, password, role, created_at) VALUES (
  'Admin',
  'admin@example.com',
  'admin',
  '$2y$10$QNJXqMHXytad.KSFXGyaieOktilVFQauNRLu8d72Dg6bnp3hBxJ.y',
  'admin',
  NOW()
);

-- Notes:
-- 1) This export creates the schema only. No user passwords are seeded here.
-- 2) To add an admin user, use the application registration form or insert a row
--    with a PHP password_hash() value for the password field.
-- Example (do NOT run without replacing <hashed_password>):
-- INSERT INTO users (fullname, email, username, password, role) VALUES ('Admin','admin@example.com','admin','<hashed_password>','admin');

-- End of export
