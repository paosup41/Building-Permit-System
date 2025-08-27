<?php
// migrate_user_roles.php - Update existing users table to support new roles
require_once 'includes/db_connect.php';

try {
    echo "<h2>Migrating Database Schema...</h2>\n";
    
    // Check current role column definition
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
    $current_role_info = $stmt->fetch();
    
    if ($current_role_info) {
        echo "<p>Current role column: " . $current_role_info['Type'] . "</p>\n";
        
        // Update the role ENUM to include new specialized roles
        $sql = "ALTER TABLE users MODIFY COLUMN role ENUM(
            'applicant', 
            'admin', 
            'assessor', 
            'inspector', 
            'approver',
            'architect',
            'civil_engineer',
            'electrical_engineer', 
            'plumbing_engineer',
            'mechanical_engineer',
            'fire_safety_officer',
            'zoning_officer',
            'bfp_officer'
        ) NOT NULL DEFAULT 'applicant'";
        
        $pdo->exec($sql);
        echo "<p style='color: green;'>✓ Successfully updated users.role column to support specialized reviewer roles</p>\n";
        
        // Add additional columns if they don't exist
        $columns_to_add = [
            'license_number VARCHAR(100) NULL',
            'license_expiry DATE NULL', 
            'specialization TEXT NULL',
            'is_active BOOLEAN DEFAULT TRUE'
        ];
        
        foreach ($columns_to_add as $column_def) {
            $column_name = explode(' ', $column_def)[0];
            
            $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE '$column_name'");
            if ($stmt->rowCount() == 0) {
                try {
                    $pdo->exec("ALTER TABLE users ADD COLUMN $column_def");
                    echo "<p style='color: green;'>✓ Added column: $column_name</p>\n";
                } catch (PDOException $e) {
                    echo "<p style='color: orange;'>⚠ Column $column_name might already exist: " . $e->getMessage() . "</p>\n";
                }
            } else {
                echo "<p style='color: blue;'>ℹ Column $column_name already exists</p>\n";
            }
        }
        
    } else {
        echo "<p style='color: red;'>❌ Could not find role column in users table</p>\n";
    }
    
    echo "<h3>Database Migration Complete!</h3>\n";
    echo "<p>You can now create specialized reviewer users.</p>\n";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Migration error: " . $e->getMessage() . "</p>";
}
?>