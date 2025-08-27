<?php
// create_sample_users.php - Create sample specialized reviewer users for testing
require_once 'includes/db_connect.php';

try {
    // Sample specialized reviewer users
    $sample_users = [
        [
            'full_name' => 'Arch. Maria Santos',
            'email' => 'architect@lagonoy.gov.ph',
            'password' => password_hash('architect123', PASSWORD_DEFAULT),
            'role' => 'architect',
            'contact_number' => '09171234567',
            'license_number' => 'ARCH-12345',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Residential and Commercial Architecture'
        ],
        [
            'full_name' => 'Engr. Juan Dela Cruz',
            'email' => 'civil@lagonoy.gov.ph',
            'password' => password_hash('civil123', PASSWORD_DEFAULT),
            'role' => 'civil_engineer',
            'contact_number' => '09171234568',
            'license_number' => 'CE-67890',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Structural and Civil Engineering'
        ],
        [
            'full_name' => 'Engr. Pedro Reyes',
            'email' => 'electrical@lagonoy.gov.ph',
            'password' => password_hash('electrical123', PASSWORD_DEFAULT),
            'role' => 'electrical_engineer',
            'contact_number' => '09171234569',
            'license_number' => 'EE-11111',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Electrical Systems and Power Distribution'
        ],
        [
            'full_name' => 'Engr. Ana Garcia',
            'email' => 'plumbing@lagonoy.gov.ph',
            'password' => password_hash('plumbing123', PASSWORD_DEFAULT),
            'role' => 'plumbing_engineer',
            'contact_number' => '09171234570',
            'license_number' => 'PE-22222',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Plumbing and Sanitation Systems'
        ],
        [
            'full_name' => 'FSO. Roberto Cruz',
            'email' => 'firesafety@lagonoy.gov.ph',
            'password' => password_hash('fire123', PASSWORD_DEFAULT),
            'role' => 'fire_safety_officer',
            'contact_number' => '09171234571',
            'license_number' => 'FSO-33333',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Fire Protection and Safety Systems'
        ],
        [
            'full_name' => 'ZO. Carmen Lopez',
            'email' => 'zoning@lagonoy.gov.ph',
            'password' => password_hash('zoning123', PASSWORD_DEFAULT),
            'role' => 'zoning_officer',
            'contact_number' => '09171234572',
            'license_number' => 'ZO-44444',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Land Use Planning and Zoning Compliance'
        ],
        [
            'full_name' => 'BFP Officer Jose Martinez',
            'email' => 'bfp@lagonoy.gov.ph',
            'password' => password_hash('bfp123', PASSWORD_DEFAULT),
            'role' => 'bfp_officer',
            'contact_number' => '09171234573',
            'license_number' => 'BFP-55555',
            'license_expiry' => '2025-12-31',
            'specialization' => 'Bureau of Fire Protection Clearance and Compliance'
        ],
        [
            'full_name' => 'Sample Applicant',
            'email' => 'applicant@test.com',
            'password' => password_hash('applicant123', PASSWORD_DEFAULT),
            'role' => 'applicant',
            'contact_number' => '09171234574',
            'license_number' => null,
            'license_expiry' => null,
            'specialization' => null
        ]
    ];

    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, password, role, contact_number, license_number, license_expiry, specialization, is_active) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
    ");

    echo "<h2>Creating Sample Users...</h2>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Name</th><th>Email</th><th>Role</th><th>Password</th><th>Status</th></tr>\n";

    foreach ($sample_users as $user) {
        try {
            $stmt->execute([
                $user['full_name'],
                $user['email'],
                $user['password'],
                $user['role'],
                $user['contact_number'],
                $user['license_number'],
                $user['license_expiry'],
                $user['specialization']
            ]);
            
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
    echo "<br><h3>Sample Users Created Successfully!</h3>\n";
    echo "<h4>How to Test the New System:</h4>\n";
    echo "<ol>\n";
    echo "<li><strong>Access the application:</strong> <a href='http://localhost:8080' target='_blank'>http://localhost:8080</a></li>\n";
    echo "<li><strong>Login as Admin:</strong> Use your existing admin credentials to manage plan types</li>\n";
    echo "<li><strong>Login as Specialized Reviewers:</strong> Use the credentials above to test the review workflow</li>\n";
    echo "<li><strong>Login as Applicant:</strong> Use applicant@test.com / applicant123 to submit applications</li>\n";
    echo "</ol>\n";
    
    echo "<h4>Testing the New Features:</h4>\n";
    echo "<ul>\n";
    echo "<li><strong>Plan Types Management:</strong> Admin → Plan Types (configure review workflow)</li>\n";
    echo "<li><strong>Enhanced Reviews:</strong> Admin → Reviews (initialize and assign reviews)</li>\n";
    echo "<li><strong>Specialized Review:</strong> Login as reviewer → See assigned reviews</li>\n";
    echo "<li><strong>Detailed Feedback:</strong> Reviewers can provide specific compliance feedback</li>\n";
    echo "</ul>\n";

} catch (PDOException $e) {
    echo "<p style='color: red;'>Database connection error: " . $e->getMessage() . "</p>";
}
?>