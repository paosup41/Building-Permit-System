<?php
// init_enhanced_db.php - Enhanced Database Schema for Compliance and Specialized Review
require_once 'includes/db_connect.php';

try {
    // Enhanced users table with specialized roles and licensing information
    $sql = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `full_name` VARCHAR(255) NOT NULL,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('applicant', 'admin', 'assessor', 'inspector', 'approver', 'architect', 'civil_engineer', 'electrical_engineer', 'plumbing_engineer', 'mechanical_engineer', 'fire_safety_officer', 'zoning_officer', 'bfp_officer') NOT NULL DEFAULT 'applicant',
        `contact_number` VARCHAR(20) NULL,
        `license_number` VARCHAR(100) NULL,
        `license_expiry` DATE NULL,
        `specialization` TEXT NULL,
        `is_active` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Enhanced 'users' table created successfully<br>";

    // Plan types table for different types of building plans
    $sql = "CREATE TABLE IF NOT EXISTS `plan_types` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL UNIQUE,
        `description` TEXT,
        `required_reviewer_role` VARCHAR(50) NOT NULL,
        `sequence_order` INT NOT NULL,
        `max_review_days` INT DEFAULT 5,
        `is_active` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'plan_types' created successfully<br>";

    // Insert default plan types
    $plan_types = [
        ['Zoning Compliance Plan', 'Verification of compliance with local zoning ordinances', 'zoning_officer', 1, 3],
        ['Architectural Plan', 'Building design and architectural compliance review', 'architect', 2, 5],
        ['Civil/Structural Plan', 'Structural integrity and civil engineering review', 'civil_engineer', 3, 7],
        ['Electrical Plan', 'Electrical system design and safety compliance', 'electrical_engineer', 4, 5],
        ['Plumbing Plan', 'Plumbing and sanitation system compliance', 'plumbing_engineer', 5, 5],
        ['Mechanical Plan', 'HVAC and mechanical systems review', 'mechanical_engineer', 6, 5],
        ['Fire Safety Plan', 'Fire protection and safety systems review', 'fire_safety_officer', 7, 7],
        ['BFP Clearance', 'Bureau of Fire Protection clearance and approval', 'bfp_officer', 8, 10]
    ];

    $stmt = $pdo->prepare("INSERT INTO plan_types (name, description, required_reviewer_role, sequence_order, max_review_days) VALUES (?, ?, ?, ?, ?)");
    foreach ($plan_types as $plan) {
        $stmt->execute($plan);
    }
    echo "Default plan types inserted successfully<br>";

    // Enhanced projects table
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
        `project_type` ENUM('residential', 'commercial', 'industrial', 'institutional') NOT NULL,
        `occupancy_classification` VARCHAR(50),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`applicant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Enhanced 'projects' table created successfully<br>";

    // Enhanced applications table with workflow tracking
    $sql = "CREATE TABLE IF NOT EXISTS `applications` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_number` VARCHAR(50) NOT NULL UNIQUE,
        `project_id` INT NOT NULL,
        `status` ENUM('Draft', 'Submitted', 'Document_Review', 'Plan_Review', 'For_Revision', 'For_Payment', 'Paid', 'For_Inspection', 'BFP_Review', 'Final_Review', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft',
        `current_review_stage` INT DEFAULT 0,
        `submitted_at` TIMESTAMP NULL,
        `approved_at` TIMESTAMP NULL,
        `rejected_at` TIMESTAMP NULL,
        `remarks` TEXT NULL,
        `compliance_checklist` JSON NULL,
        `total_review_days` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "Enhanced 'applications' table created successfully<br>";

    // Plan reviews table for tracking each plan type review
    $sql = "CREATE TABLE IF NOT EXISTS `plan_reviews` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `plan_type_id` INT NOT NULL,
        `reviewer_id` INT NULL,
        `status` ENUM('Pending', 'In_Review', 'Approved', 'Rejected', 'Revision_Required') NOT NULL DEFAULT 'Pending',
        `assigned_at` TIMESTAMP NULL,
        `started_at` TIMESTAMP NULL,
        `completed_at` TIMESTAMP NULL,
        `due_date` TIMESTAMP NULL,
        `review_notes` TEXT NULL,
        `compliance_items` JSON NULL,
        `non_compliance_details` JSON NULL,
        `is_overdue` BOOLEAN DEFAULT FALSE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`plan_type_id`) REFERENCES `plan_types`(`id`),
        FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`),
        UNIQUE KEY `unique_app_plan` (`application_id`, `plan_type_id`)
    )";
    $pdo->exec($sql);
    echo "Table 'plan_reviews' created successfully<br>";

    // Enhanced application documents table
    $sql = "CREATE TABLE IF NOT EXISTS `application_documents` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `plan_type_id` INT NULL,
        `document_type` VARCHAR(255) NOT NULL,
        `file_path` VARCHAR(255) NOT NULL,
        `original_filename` VARCHAR(255) NOT NULL,
        `file_size` INT NOT NULL,
        `status` ENUM('Uploaded', 'Verified', 'Rejected', 'Revision_Required') NOT NULL DEFAULT 'Uploaded',
        `reviewed_by` INT NULL,
        `reviewed_at` TIMESTAMP NULL,
        `rejection_reason` TEXT NULL,
        `compliance_notes` TEXT NULL,
        `version` INT DEFAULT 1,
        `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`plan_type_id`) REFERENCES `plan_types`(`id`),
        FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`)
    )";
    $pdo->exec($sql);
    echo "Enhanced 'application_documents' table created successfully<br>";

    // Detailed feedback table for specific compliance issues
    $sql = "CREATE TABLE IF NOT EXISTS `compliance_feedback` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `plan_review_id` INT NOT NULL,
        `category` VARCHAR(100) NOT NULL,
        `issue_description` TEXT NOT NULL,
        `code_reference` VARCHAR(255) NULL,
        `severity` ENUM('Critical', 'Major', 'Minor') NOT NULL,
        `suggested_action` TEXT NOT NULL,
        `is_resolved` BOOLEAN DEFAULT FALSE,
        `resolution_notes` TEXT NULL,
        `created_by` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`plan_review_id`) REFERENCES `plan_reviews`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
    )";
    $pdo->exec($sql);
    echo "Table 'compliance_feedback' created successfully<br>";

    // Enhanced payments table
    $sql = "CREATE TABLE IF NOT EXISTS `payments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `assessed_amount` DECIMAL(15,2) NOT NULL,
        `assessment_breakdown` JSON NULL,
        `or_number` VARCHAR(100) NULL,
        `payment_date` DATE NULL,
        `proof_of_payment_path` VARCHAR(255) NULL,
        `status` ENUM('Pending', 'Paid', 'Verified') NOT NULL DEFAULT 'Pending',
        `assessed_by` INT NULL,
        `verified_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`assessed_by`) REFERENCES `users`(`id`),
        FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`)
    )";
    $pdo->exec($sql);
    echo "Enhanced 'payments' table created successfully<br>";

    // Enhanced inspections table
    $sql = "CREATE TABLE IF NOT EXISTS `inspections` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `inspector_id` INT NOT NULL,
        `inspection_type` ENUM('Initial', 'Progress', 'Final', 'Special') NOT NULL DEFAULT 'Initial',
        `scheduled_date` DATETIME NOT NULL,
        `status` ENUM('Scheduled', 'In_Progress', 'Completed', 'Passed', 'Failed', 'Rescheduled') NOT NULL DEFAULT 'Scheduled',
        `remarks` TEXT NULL,
        `checklist_items` JSON NULL,
        `photos` JSON NULL,
        `completed_at` TIMESTAMP NULL,
        `next_inspection_required` BOOLEAN DEFAULT FALSE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`inspector_id`) REFERENCES `users`(`id`)
    )";
    $pdo->exec($sql);
    echo "Enhanced 'inspections' table created successfully<br>";

    // Workflow tracking table
    $sql = "CREATE TABLE IF NOT EXISTS `workflow_tracking` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `application_id` INT NOT NULL,
        `stage_name` VARCHAR(100) NOT NULL,
        `stage_order` INT NOT NULL,
        `assigned_to` INT NULL,
        `status` ENUM('Pending', 'In_Progress', 'Completed', 'Skipped') NOT NULL DEFAULT 'Pending',
        `started_at` TIMESTAMP NULL,
        `completed_at` TIMESTAMP NULL,
        `due_date` TIMESTAMP NULL,
        `days_taken` INT NULL,
        `notes` TEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`)
    )";
    $pdo->exec($sql);
    echo "Table 'workflow_tracking' created successfully<br>";

    // System settings table for configuration
    $sql = "CREATE TABLE IF NOT EXISTS `system_settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(100) NOT NULL UNIQUE,
        `setting_value` TEXT NOT NULL,
        `description` TEXT NULL,
        `is_editable` BOOLEAN DEFAULT TRUE,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'system_settings' created successfully<br>";

    // Insert default system settings
    $settings = [
        ['default_review_turnaround_days', '5', 'Default number of days for plan review', true],
        ['bfp_integration_enabled', 'true', 'Enable Bureau of Fire Protection integration', true],
        ['sequential_review_enforced', 'true', 'Enforce sequential review workflow', true],
        ['auto_assignment_enabled', 'true', 'Enable automatic reviewer assignment', true],
        ['overdue_notification_enabled', 'true', 'Enable overdue review notifications', true]
    ];

    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value, description, is_editable) VALUES (?, ?, ?, ?)");
    foreach ($settings as $setting) {
        $stmt->execute($setting);
    }
    echo "Default system settings inserted successfully<br>";

    echo "<h3>Enhanced database schema created successfully!</h3>";
    echo "<p>The system now supports:</p>";
    echo "<ul>";
    echo "<li>Specialized reviewer roles for different plan types</li>";
    echo "<li>Sequential workflow with proper stage management</li>";
    echo "<li>Detailed compliance feedback system</li>";
    echo "<li>Turnaround time tracking and controls</li>";
    echo "<li>Bureau of Fire Protection integration</li>";
    echo "<li>Enhanced document management with version control</li>";
    echo "</ul>";

} catch (PDOException $e) {
    echo "Error creating enhanced database schema: " . $e->getMessage();
}
?>