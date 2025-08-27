<?php
// migrate_roles.php
// Script to migrate user roles to simplified system (Applicant, Admin only)

// Database connection directly (since we're in the container)
$host = 'db'; // The name of the database service in docker-compose.yml
$user = 'user';
$pass = 'password';
$db = 'permit_system';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Update roles to only use 'applicant' and 'admin'
    $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE role IN ('assessor', 'inspector', 'approver')");
    $stmt->execute();
    
    $count = $stmt->rowCount();
    
    echo "User roles migrated successfully!\n";
    echo "Consolidated $count staff roles to 'admin'\n";
    echo "Applicant roles remain unchanged\n";
    
} catch (PDOException $e) {
    echo "Error migrating user roles: " . $e->getMessage() . "\n";
}
?>