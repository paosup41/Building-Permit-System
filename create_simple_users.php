<?php
// create_simple_users.php - Create sample users for the existing database schema
require_once 'includes/db_connect.php';

try {
    // Sample users for testing (using existing schema)
    $sample_users = [
        [
            'full_name' => 'Arch. Maria Santos',
            'email' => 'architect@lagonoy.gov.ph',
            'password' => password_hash('architect123', PASSWORD_DEFAULT),
            'role' => 'architect',
            'contact_number' => '09171234567'
        ],
        [
            'full_name' => 'Engr. Juan Dela Cruz',
            'email' => 'civil@lagonoy.gov.ph',
            'password' => password_hash('civil123', PASSWORD_DEFAULT),
            'role' => 'civil_engineer',
            'contact_number' => '09171234568'
        ],
        [
            'full_name' => 'Engr. Pedro Reyes',
            'email' => 'electrical@lagonoy.gov.ph',
            'password' => password_hash('electrical123', PASSWORD_DEFAULT),
            'role' => 'electrical_engineer',
            'contact_number' => '09171234569'
        ],
        [
            'full_name' => 'Engr. Ana Garcia',
            'email' => 'plumbing@lagonoy.gov.ph',
            'password' => password_hash('plumbing123', PASSWORD_DEFAULT),
            'role' => 'plumbing_engineer',
            'contact_number' => '09171234570'
        ],
        [
            'full_name' => 'FSO. Roberto Cruz',
            'email' => 'firesafety@lagonoy.gov.ph',
            'password' => password_hash('fire123', PASSWORD_DEFAULT),
            'role' => 'fire_safety_officer',
            'contact_number' => '09171234571'
        ],
        [
            'full_name' => 'ZO. Carmen Lopez',
            'email' => 'zoning@lagonoy.gov.ph',
            'password' => password_hash('zoning123', PASSWORD_DEFAULT),
            'role' => 'zoning_officer',
            'contact_number' => '09171234572'
        ],
        [
            'full_name' => 'BFP Officer Jose Martinez',
            'email' => 'bfp@lagonoy.gov.ph',
            'password' => password_hash('bfp123', PASSWORD_DEFAULT),
            'role' => 'bfp_officer',
            'contact_number' => '09171234573'
        ],
        [
            'full_name' => 'Sample Applicant',
            'email' => 'applicant@test.com',
            'password' => password_hash('applicant123', PASSWORD_DEFAULT),
            'role' => 'applicant',
            'contact_number' => '09171234574'
        ]
    ];

    // First, let's check if the enhanced schema exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'license_number'");
    $has_enhanced_schema = $stmt->rowCount() > 0;

    if ($has_enhanced_schema) {
        $sql = "INSERT INTO users (full_name, email, password, role, contact_number, license_number, license_expiry, specialization, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
    } else {
        $sql = "INSERT INTO users (full_name, email, password, role, contact_number) VALUES (?, ?, ?, ?, ?)";
    }

    $stmt = $pdo->prepare($sql);

    echo "<h2>Creating Sample Users...</h2>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Name</th><th>Email</th><th>Role</th><th>Password</th><th>Status</th></tr>\n";

    foreach ($sample_users as $user) {
        try {
            if ($has_enhanced_schema) {
                $stmt->execute([
                    $user['full_name'],
                    $user['email'],
                    $user['password'],
                    $user['role'],
                    $user['contact_number'],
                    'LIC-' . rand(10000, 99999), // Sample license number
                    '2025-12-31', // Sample expiry
                    ucwords(str_replace('_', ' ', $user['role'])) . ' Specialist' // Sample specialization
                ]);
            } else {
                $stmt->execute([
                    $user['full_name'],
                    $user['email'],
                    $user['password'],
                    $user['role'],
                    $user['contact_number']
                ]);
            }
            
            // Get the plain password for display
            $plain_password = '';
            switch($user['role']) {
                case 'architect': $plain_password = 'architect123'; break;
                case 'civil_engineer': $plain_password = 'civil123'; break;
                case 'electrical_engineer': $plain_password = 'electrical123'; break;
                case 'plumbing_engineer': $plain_password = 'plumbing123'; break;
                case 'fire_safety_officer': $plain_password = 'fire123'; break;
                case 'zoning_officer': $plain_password = 'zoning123'; break;
                case 'bfp_officer': $plain_password = 'bfp123'; break;
                case 'applicant': $plain_password = 'applicant123'; break;
            }
            
            echo "<tr>";
            echo "<td>{$user['full_name']}</td>";
            echo "<td>{$user['email']}</td>";
            echo "<td>" . str_replace('_', ' ', ucwords($user['role'])) . "</td>";
            echo "<td>{$plain_password}</td>";
            echo "<td style='color: green;'>✓ Created</td>";
            echo "</tr>\n";
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                echo "<tr>";
                echo "<td>{$user['full_name']}</td>";
                echo "<td>{$user['email']}</td>";
                echo "<td>" . str_replace('_', ' ', ucwords($user['role'])) . "</td>";
                echo "<td>N/A</td>";
                echo "<td style='color: orange;'>Already exists</td>";
                echo "</tr>\n";
            } else {
                echo "<tr>";
                echo "<td>{$user['full_name']}</td>";
                echo "<td>{$user['email']}</td>";
                echo "<td>" . str_replace('_', ' ', ucwords($user['role'])) . "</td>";
                echo "<td>N/A</td>";
                echo "<td style='color: red;'>Error: " . $e->getMessage() . "</td>";
                echo "</tr>\n";
            }
        }
    }
    
    echo "</table>\n";
    echo "<br><h3>Sample Users Created!</h3>\n";
    echo "<h4>🌐 How to Access and Test the System:</h4>\n";
    echo "<ol>\n";
    echo "<li><strong>Open your browser:</strong> Go to <a href='http://localhost:8080' target='_blank'>http://localhost:8080</a></li>\n";
    echo "<li><strong>Login with different roles to see the enhanced features</strong></li>\n";
    echo "</ol>\n";
    
    echo "<h4>🔧 Testing Different User Roles:</h4>\n";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
    echo "<h5>👤 Admin Access (Plan Type Management):</h5>\n";
    echo "<p>Use your existing admin account to access:</p>\n";
    echo "<ul>\n";
    echo "<li><strong>Plan Types:</strong> Admin → Plan Types (manage review workflow)</li>\n";
    echo "<li><strong>Enhanced Reviews:</strong> Admin → Reviews (assign and monitor reviews)</li>\n";
    echo "</ul>\n";
    echo "</div>\n";
    
    echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
    echo "<h5>🏗️ Specialized Reviewers:</h5>\n";
    echo "<p>Login as any of the following to see reviewer-specific interfaces:</p>\n";
    echo "<ul>\n";
    echo "<li><strong>Architect:</strong> architect@lagonoy.gov.ph / architect123</li>\n";
    echo "<li><strong>Civil Engineer:</strong> civil@lagonoy.gov.ph / civil123</li>\n";
    echo "<li><strong>Electrical Engineer:</strong> electrical@lagonoy.gov.ph / electrical123</li>\n";
    echo "<li><strong>Plumbing Engineer:</strong> plumbing@lagonoy.gov.ph / plumbing123</li>\n";
    echo "<li><strong>Fire Safety Officer:</strong> firesafety@lagonoy.gov.ph / fire123</li>\n";
    echo "</ul>\n";
    echo "</div>\n";
    
    echo "<div style='background: #f0f8e7; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
    echo "<h5>📝 Applicant Testing:</h5>\n";
    echo "<p><strong>Applicant:</strong> applicant@test.com / applicant123</p>\n";
    echo "<p>Use this account to test the new step-by-step application interface</p>\n";
    echo "</div>\n";
    
    echo "<h4>✨ Key Features to Test:</h4>\n";
    echo "<ol>\n";
    echo "<li><strong>Plan Type Configuration:</strong> Admin can set up different plan types with specialized reviewers</li>\n";
    echo "<li><strong>Sequential Review Workflow:</strong> Reviews must be completed in order</li>\n";
    echo "<li><strong>Detailed Feedback System:</strong> Specific compliance feedback with code references</li>\n";
    echo "<li><strong>Specialized Assignment:</strong> Each plan type routes to appropriate licensed professional</li>\n";
    echo "<li><strong>Enhanced Application Interface:</strong> Step-by-step application process for applicants</li>\n";
    echo "</ol>\n";
    
    if (!$has_enhanced_schema) {
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107;'>\n";
        echo "<h5>⚠️ Note:</h5>\n";
        echo "<p>The enhanced database schema is not detected. To see all new features, run the enhanced database initialization:</p>\n";
        echo "<code>docker exec lagonoy_app php /var/www/html/init_enhanced_db.php</code>\n";
        echo "</div>\n";
    }

} catch (PDOException $e) {
    echo "<p style='color: red;'>Database connection error: " . $e->getMessage() . "</p>";
}
?>