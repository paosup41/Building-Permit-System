<?php
// src/init_sample_data.php
require_once 'includes/db_connect.php';

try {
    // Insert sample users
    $users = [
        ['full_name' => 'John Applicant', 'email' => 'applicant@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'applicant', 'contact_number' => '09123456789'],
        ['full_name' => 'Admin Staff', 'email' => 'admin@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'admin', 'contact_number' => '09123456788'],
        ['full_name' => 'Assessor Staff', 'email' => 'assessor@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'assessor', 'contact_number' => '09123456787'],
        ['full_name' => 'Inspector Staff', 'email' => 'inspector@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'inspector', 'contact_number' => '09123456786'],
        ['full_name' => 'Approver Staff', 'email' => 'approver@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'approver', 'contact_number' => '09123456785']
    ];
    
    foreach ($users as $user) {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, contact_number) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user['full_name'], $user['email'], $user['password'], $user['role'], $user['contact_number']]);
    }
    
    echo "Sample users created successfully!<br>";
    
    // Insert a sample project and application for the applicant
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'applicant' LIMIT 1");
    $stmt->execute();
    $applicant = $stmt->fetch();
    
    if ($applicant) {
        // Insert sample project
        $stmt = $pdo->prepare("
            INSERT INTO projects (
                applicant_id, project_name, scope_of_work, location_address, 
                lot_owner, floor_area_sqm, number_of_storeys, estimated_cost
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $applicant['id'], 
            'Sample House Construction', 
            'Construction of a two-story residential house', 
            '123 Main Street, Lagonoy, Camarines Sur', 
            'John Applicant', 
            150.50, 
            2, 
            1500000.00
        ]);
        $project_id = $pdo->lastInsertId();
        
        // Insert sample application
        $application_number = "BP-2025-08-0001";
        $stmt = $pdo->prepare("
            INSERT INTO applications (application_number, project_id, status, submitted_at) 
            VALUES (?, ?, 'Submitted', NOW())
        ");
        $stmt->execute([$application_number, $project_id]);
        
        echo "Sample project and application created successfully!<br>";
    }
    
    echo "<h3>Sample data initialization completed!</h3>";
    echo "<p>You can now login with the following credentials:</p>";
    echo "<ul>";
    echo "<li>Applicant: applicant@example.com / password123</li>";
    echo "<li>Admin: admin@example.com / password123</li>";
    echo "<li>Assessor: assessor@example.com / password123</li>";
    echo "<li>Inspector: inspector@example.com / password123</li>";
    echo "<li>Approver: approver@example.com / password123</li>";
    echo "</ul>";
} catch (PDOException $e) {
    echo "Error initializing sample data: " . $e->getMessage();
}
?>