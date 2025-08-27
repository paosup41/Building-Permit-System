<?php
// src/pages/dashboard.php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

require_once 'includes/db_connect.php';

// Get user information
$user_id = $_SESSION["user_id"];
$full_name = $_SESSION["full_name"];

// Get applications for this user
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.application_number, a.status, a.created_at, p.project_name 
        FROM applications a 
        JOIN projects p ON a.project_id = p.id 
        WHERE p.applicant_id = ? 
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $applications = $stmt->fetchAll();
} catch (PDOException $e) {
    $applications = [];
    $error = "Failed to load applications.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Lagonoy Building Permit System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/theme.css" rel="stylesheet">
</head>
<body>
    <!-- Applicant Header -->
    <div style="background-color: white; padding: 1rem 2rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center;">
            <img src="assets/images/lagonoy_logo.png" alt="Lagonoy Logo" style="width: 40px; height: 40px; margin-right: 1rem;" onerror="this.style.display='none'">
            <h2 style="margin: 0; color: var(--text-primary);">Lagonoy Building Permit System</h2>
        </div>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <a href="?path=dashboard" style="text-decoration: none; color: var(--primary-color); font-weight: 600;">Dashboard</a>
            <a href="?path=applicant/new_apply" style="text-decoration: none; color: var(--text-primary);">New Application</a>
            <a href="?path=applicant/applications" style="text-decoration: none; color: var(--text-primary);">My Applications</a>
            <a href="?path=auth/logout" style="text-decoration: none; color: var(--text-primary);"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div style="padding: 2rem; max-width: 1200px; margin: 0 auto;">
        <h1 style="margin-bottom: 2rem; color: var(--text-primary);">Welcome, <?php echo htmlspecialchars($full_name); ?>!</h1>
        <p style="font-size: 1.125rem; color: var(--text-secondary); margin-bottom: 2rem;">This is your application dashboard.</p>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <div style="background-color: white; border-radius: var(--border-radius); box-shadow: var(--card-shadow); padding: 1.5rem;">
                <h3 style="margin-top: 0; color: var(--text-primary);">Start New Application</h3>
                <p style="color: var(--text-secondary);">Begin a new building permit application.</p>
                <a href="?path=applicant/new_apply" class="nav-button next" style="text-decoration: none; display: inline-block; margin-top: 1rem;">
                    Start Application
                </a>
            </div>
            
            <div style="background-color: white; border-radius: var(--border-radius); box-shadow: var(--card-shadow); padding: 1.5rem;">
                <h3 style="margin-top: 0; color: var(--text-primary);">View Applications</h3>
                <p style="color: var(--text-secondary);">Check the status of your submitted applications.</p>
                <a href="?path=applicant/applications" class="nav-button next" style="text-decoration: none; display: inline-block; margin-top: 1rem;">
                    View Applications
                </a>
            </div>
        </div>
        
        <div style="background-color: white; border-radius: var(--border-radius); box-shadow: var(--card-shadow); padding: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3 style="margin: 0; color: var(--text-primary);">Recent Applications</h3>
                <a href="?path=applicant/applications" style="text-decoration: none; color: var(--primary-color); font-size: 0.875rem;">View All</a>
            </div>
            
            <?php if (isset($error)): ?>
                <div style="background-color: #fed7d7; color: #c53030; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php elseif (empty($applications)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 2rem;">You haven't submitted any applications yet.</p>
                <div style="text-align: center;">
                    <a href="?path=applicant/new_apply" class="nav-button next" style="text-decoration: none;">
                        Start your first application
                    </a>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead class="table-header">
                        <tr>
                            <th class="th">Application Number</th>
                            <th class="th">Project Name</th>
                            <th class="th">Status</th>
                            <th class="th">Date Submitted</th>
                            <th class="th">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr class="tr">
                                <td class="td"><?php echo htmlspecialchars($app['application_number']); ?></td>
                                <td class="td"><?php echo htmlspecialchars($app['project_name']); ?></td>
                                <td class="td">
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $app['status'])); ?>">
                                        <?php echo htmlspecialchars($app['status']); ?>
                                    </span>
                                </td>
                                <td class="td"><?php echo date('M j, Y', strtotime($app['created_at'])); ?></td>
                                <td class="td">
                                    <a href="?path=applicant/applications&action=view&id=<?php echo $app['id']; ?>" 
                                       style="color: var(--primary-color); text-decoration: none; font-size: 0.875rem;">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>