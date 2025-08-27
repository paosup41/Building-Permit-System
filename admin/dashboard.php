<?php
// src/admin/dashboard.php
session_start();

// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=login");
    exit();
}

require_once 'includes/db_connect.php';

// Get user information
$full_name = $_SESSION["full_name"];
$role = $_SESSION["role"];

// Get counts for dashboard
try {
    // Total applications
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM applications");
    $total_applications = $stmt->fetch()['count'];
    
    // Applications by status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM applications GROUP BY status");
    $applications_by_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Recent applications
    $stmt = $pdo->query("
        SELECT a.id, a.application_number, a.status, a.created_at, p.project_name, u.full_name as applicant_name
        FROM applications a
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON p.applicant_id = u.id
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $recent_applications = $stmt->fetchAll();
} catch (PDOException $e) {
    $total_applications = 0;
    $applications_by_status = [];
    $recent_applications = [];
    $error = "Failed to load dashboard data.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Lagonoy Building Permit System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/styles.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="?path=admin/dashboard">Lagonoy Building Permit System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="?path=admin/dashboard">Dashboard</a>
                <a class="nav-link" href="?path=admin/applications">Applications</a>
                <?php if ($role == "admin" || $role == "assessor"): ?>
                    <a class="nav-link" href="?path=admin/review">For Review</a>
                <?php endif; ?>
                <a class="nav-link" href="?path=logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <h2>Admin Dashboard</h2>
                <p class="lead">Welcome, <?php echo htmlspecialchars($full_name); ?> (<?php echo ucfirst($role); ?>)!</p>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php else: ?>
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Application Statistics</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="stat-card bg-info">
                                                <div class="stat-number"><?php echo $total_applications; ?></div>
                                                <div class="stat-label">Total Applications</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-3">
                                            <div class="stat-card bg-warning">
                                                <div class="stat-number"><?php echo isset($applications_by_status['Submitted']) ? $applications_by_status['Submitted'] : 0; ?></div>
                                                <div class="stat-label">Submitted</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-3">
                                            <div class="stat-card bg-primary">
                                                <div class="stat-number"><?php echo isset($applications_by_status['For Review']) ? $applications_by_status['For Review'] : 0; ?></div>
                                                <div class="stat-label">For Review</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-3">
                                            <div class="stat-card bg-success">
                                                <div class="stat-number"><?php echo isset($applications_by_status['Approved']) ? $applications_by_status['Approved'] : 0; ?></div>
                                                <div class="stat-label">Approved</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Recent Applications</h5>
                                    <a href="?path=admin/applications" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Application Number</th>
                                                    <th>Project Name</th>
                                                    <th>Applicant</th>
                                                    <th>Status</th>
                                                    <th>Date Submitted</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($recent_applications)): ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center">No applications found</td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($recent_applications as $app): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($app['application_number']); ?></td>
                                                            <td><?php echo htmlspecialchars($app['project_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($app['applicant_name']); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php 
                                                                    switch ($app['status']) {
                                                                        case 'Draft': echo 'secondary'; break;
                                                                        case 'Submitted': echo 'info'; break;
                                                                        case 'For Review': echo 'warning'; break;
                                                                        case 'For Revision': echo 'danger'; break;
                                                                        case 'For Payment': echo 'warning'; break;
                                                                        case 'Paid': echo 'info'; break;
                                                                        case 'For Inspection': echo 'primary'; break;
                                                                        case 'Approved': echo 'success'; break;
                                                                        case 'Rejected': echo 'danger'; break;
                                                                        default: echo 'secondary';
                                                                    }
                                                                ?> application-status-badge">
                                                                    <?php echo htmlspecialchars($app['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M j, Y', strtotime($app['created_at'])); ?></td>
                                                            <td>
                                                                <a href="?path=admin/applications&action=view&id=<?php echo $app['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer mt-5 py-3 bg-light">
        <div class="container text-center">
            <span class="text-muted">Lagonoy Building Permit System &copy; 2025</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/scripts.js"></script>
</body>
</html>