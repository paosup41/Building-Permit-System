<?php
// src/admin/applications.php
session_start();

// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=login");
    exit();
}

require_once 'includes/db_connect.php';

// Get user information
$role = $_SESSION["role"];

// Get all applications with filtering options
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

try {
    // Build query based on filters
    $sql = "
        SELECT a.id, a.application_number, a.status, a.created_at, p.project_name, u.full_name as applicant_name
        FROM applications a
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON p.applicant_id = u.id
    ";
    
    $params = [];
    
    if ($status_filter) {
        $sql .= " WHERE a.status = ?";
        $params[] = $status_filter;
    }
    
    $sql .= " ORDER BY a.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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
    <title>Applications - Lagonoy Building Permit System</title>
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
                <h2>Applications Management</h2>
                <p class="lead">View and manage building permit applications.</p>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Filter Applications</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="?path=admin/applications" class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="Draft" <?php echo $status_filter == 'Draft' ? 'selected' : ''; ?>>Draft</option>
                                        <option value="Submitted" <?php echo $status_filter == 'Submitted' ? 'selected' : ''; ?>>Submitted</option>
                                        <option value="For Review" <?php echo $status_filter == 'For Review' ? 'selected' : ''; ?>>For Review</option>
                                        <option value="For Revision" <?php echo $status_filter == 'For Revision' ? 'selected' : ''; ?>>For Revision</option>
                                        <option value="For Payment" <?php echo $status_filter == 'For Payment' ? 'selected' : ''; ?>>For Payment</option>
                                        <option value="Paid" <?php echo $status_filter == 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                        <option value="For Inspection" <?php echo $status_filter == 'For Inspection' ? 'selected' : ''; ?>>For Inspection</option>
                                        <option value="Approved" <?php echo $status_filter == 'Approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="Rejected" <?php echo $status_filter == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <div class="mb-3">
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="?path=admin/applications" class="btn btn-secondary">Clear</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Applications List</h5>
                        <div>
                            <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search applications..." onkeyup="filterTable('searchInput', 'applicationsTable')">
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php elseif (empty($applications)): ?>
                            <p>No applications found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped" id="applicationsTable">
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
                                        <?php foreach ($applications as $app): ?>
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
                                                    <a href="?path=admin/applications&action=view&id=<?php echo $app['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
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