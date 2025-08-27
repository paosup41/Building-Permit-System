<?php
// includes/db_connect.php
// XAMPP Database Connection Configuration

// XAMPP Default MySQL Configuration
$host = 'localhost';        // XAMPP MySQL host
$user = 'root';            // XAMPP default MySQL user
$pass = '';                // XAMPP default MySQL password (empty)
$db = 'permit_system';     // Database name

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Optional: Set timezone for consistency
    $pdo->exec("SET time_zone = '+08:00'");
    
} catch (PDOException $e) {
    // More user-friendly error message for XAMPP setup
    if (strpos($e->getMessage(), "Unknown database") !== false) {
        die("Database 'permit_system' not found. Please create it first using phpMyAdmin or run the setup script.");
    } else {
        die("Database connection failed: " . $e->getMessage() . "<br><br>Make sure XAMPP MySQL is running!");
    }
}
?>