<?php
// init_db.php
require_once 'includes/db_connect.php';

try {
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `full_name` VARCHAR(255) NOT NULL,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('applicant', 'admin', 'assessor', 'inspector', 'approver') NOT NULL DEFAULT 'applicant',
        `contact_number` VARCHAR(20) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'users' created successfully<br>";

    // Create projects table
    $sql = "CREATE TABLE IF NOT EXISTS `projects` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `applicant_id` INT NOT NULL,
        `project_name` VARCHAR(255) NOT NULL,
        `scope_of_work` TEXT NOT NULL,
        `location_address` TEXT NOT NULL,
        `lot_owner` VARCHAR(255) NOT NULL,
        `floor_area_sqm` DECIMAL(10,2) NOT NULL,
        `number_of_storeys` INT NOT NULL,
        `estimated_cost` DECIMAL(15,2) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`applicant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Table 'projects' created successfully<br>";

    // Create applications table
    $sql = "CREATE TABLE IF NOT EXISTS `applications` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_number` VARCHAR(50) NOT NULL UNIQUE,
        `project_id` INT NOT NULL,
        `status` ENUM('Draft', 'Submitted', 'For Review', 'For Revision', 'For Payment', 'Paid', 'For Inspection', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft',
        `submitted_at` TIMESTAMP NULL,
        `approved_at` TIMESTAMP NULL,
        `remarks` TEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Table 'applications' created successfully<br>";

    // Create application_documents table
    $sql = "CREATE TABLE IF NOT EXISTS `application_documents` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `document_type` VARCHAR(255) NOT NULL,
        `file_path` VARCHAR(255) NOT NULL,
        `status` ENUM('Uploaded', 'Verified', 'Rejected') NOT NULL DEFAULT 'Uploaded',
        `rejection_reason` TEXT NULL,
        `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Table 'application_documents' created successfully<br>";

    // Create payments table
    $sql = "CREATE TABLE IF NOT EXISTS `payments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `assessed_amount` DECIMAL(15,2) NOT NULL,
        `or_number` VARCHAR(100) NULL,
        `payment_date` DATE NULL,
        `proof_of_payment_path` VARCHAR(255) NULL,
        `status` ENUM('Pending', 'Paid', 'Verified') NOT NULL DEFAULT 'Pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Table 'payments' created successfully<br>";

    // Create inspections table
    $sql = "CREATE TABLE IF NOT EXISTS `inspections` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `inspector_id` INT NOT NULL,
        `scheduled_date` DATETIME NOT NULL,
        `status` ENUM('Scheduled', 'Completed', 'Passed', 'Failed') NOT NULL DEFAULT 'Scheduled',
        `remarks` TEXT NULL,
        `completed_at` TIMESTAMP NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`inspector_id`) REFERENCES `users`(`id`)
    )";
    $pdo->exec($sql);
    echo "Table 'inspections' created successfully<br>";

    echo "<h3>All tables created successfully!</h3>";
} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?>