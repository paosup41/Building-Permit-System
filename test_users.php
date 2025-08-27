<?php
// test_users.php - Debug script to check user credentials
require_once 'includes/db_connect.php';

echo "<h2>User Database Test</h2>";

try {
    // Get all users from database
    $stmt = $pdo->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY role, full_name");
    $users = $stmt->fetchAll();
    
    echo "<h3>All Users in Database:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Full Name</th><th>Email</th><th>Role</th><th>Created At</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($user['role']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($user['created_at']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Test Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin@example.com / password123</li>";
    echo "<li><strong>Assessor:</strong> assessor@example.com / password123</li>";
    echo "<li><strong>Inspector:</strong> inspector@example.com / password123</li>";
    echo "<li><strong>Approver:</strong> approver@example.com / password123</li>";
    echo "<li><strong>Applicant:</strong> applicant@example.com / password123</li>";
    echo "</ul>";
    
    echo "<h3>Test Password Verification:</h3>";
    echo "<p>Testing if password 'password123' works for sample users...</p>";
    
    $test_emails = ['admin@example.com', 'assessor@example.com', 'inspector@example.com', 'approver@example.com'];
    
    foreach ($test_emails as $email) {
        $stmt = $pdo->prepare("SELECT email, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $password_valid = password_verify('password123', $user['password']);
            echo "<p><strong>$email:</strong> " . ($password_valid ? "✅ Password valid" : "❌ Password invalid") . "</p>";
        } else {
            echo "<p><strong>$email:</strong> ❌ User not found</p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<br><a href='?path=auth/new_login'>← Back to Login</a>";
?>