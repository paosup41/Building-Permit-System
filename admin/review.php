<?php
// src/admin/review.php - Enhanced Review System with Specialized Plan Review
session_start();

// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=login");
    exit();
}

require_once 'includes/db_connect.php';
require_once 'includes/reviewer_assignment.php';

$reviewer_assignment = new ReviewerAssignment($pdo);
$user_role = $_SESSION["role"];
$user_id = $_SESSION["user_id"];

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'assign_reviewer':
                if ($user_role == 'admin') {
                    $success = $reviewer_assignment->assignReviewer($_POST['plan_review_id'], $_POST['reviewer_id']);
                    $message = $success ? "Reviewer assigned successfully!" : "Error assigning reviewer.";
                }
                break;
                
            case 'start_review':
                $result = $reviewer_assignment->startReview($_POST['plan_review_id'], $user_id);
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
                break;
                
            case 'complete_review':
                $compliance_items = isset($_POST['compliance_items']) ? $_POST['compliance_items'] : null;
                $non_compliance = isset($_POST['non_compliance']) ? $_POST['non_compliance'] : null;
                
                $success = $reviewer_assignment->completeReview(
                    $_POST['plan_review_id'],
                    $_POST['review_status'],
                    $_POST['review_notes'],
                    $compliance_items,
                    $non_compliance
                );
                $message = $success ? "Review completed successfully!" : "Error completing review.";
                break;
                
            case 'initialize_reviews':
                if ($user_role == 'admin') {
                    $success = $reviewer_assignment->initializePlanReviews($_POST['application_id']);
                    if ($success) {
                        $reviewer_assignment->autoAssignReviewers($_POST['application_id']);
                        $message = "Plan reviews initialized and reviewers assigned!";
                    } else {
                        $error = "Error initializing plan reviews.";
                    }
                }
                break;
        }
    }
}

// Get applications for review based on user role
if ($user_role == 'admin' || $user_role == 'assessor') {
    // Admin and assessors can see all applications
    $sql = "
        SELECT DISTINCT a.id, a.application_number, a.status, a.created_at, a.submitted_at,
               p.project_name, u.full_name as applicant_name,
               COUNT(pr.id) as total_plan_reviews,
               SUM(CASE WHEN pr.status = 'Approved' THEN 1 ELSE 0 END) as approved_reviews,
               SUM(CASE WHEN pr.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_reviews,
               SUM(CASE WHEN pr.status = 'Revision_Required' THEN 1 ELSE 0 END) as revision_reviews
        FROM applications a
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON p.applicant_id = u.id
        LEFT JOIN plan_reviews pr ON a.id = pr.application_id
        WHERE a.status IN ('Submitted', 'Plan_Review', 'For_Revision')
        GROUP BY a.id
        ORDER BY a.submitted_at DESC
    ";
    $stmt = $pdo->query($sql);
} else {
    // Specialized reviewers see only their assigned reviews
    $sql = "
        SELECT DISTINCT a.id, a.application_number, a.status, a.created_at, a.submitted_at,
               p.project_name, u.full_name as applicant_name,
               pr.id as plan_review_id, pr.status as review_status, pr.assigned_at, pr.due_date,
               pt.name as plan_type_name, pt.sequence_order
        FROM applications a
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON p.applicant_id = u.id
        JOIN plan_reviews pr ON a.id = pr.application_id
        JOIN plan_types pt ON pr.plan_type_id = pt.id
        WHERE pr.reviewer_id = ? AND pr.status IN ('Pending', 'In_Review')
        ORDER BY pr.due_date ASC, pt.sequence_order ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
}

$applications = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Review System - Lagonoy Building Permit System</title>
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
                <a class="nav-link active" href="?path=admin/review">Reviews</a>
                <?php if ($user_role == "admin"): ?>
                    <a class="nav-link" href="?path=admin/plan_types">Plan Types</a>
                    <a class="nav-link" href="?path=admin/users">Users</a>
                <?php endif; ?>
                <a class="nav-link" href="?path=logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>Enhanced Review System</h2>
                        <p class="lead text-muted">
                            <?php if ($user_role == 'admin' || $user_role == 'assessor'): ?>
                                Manage building permit application reviews with specialized plan routing
                            <?php else: ?>
                                Your assigned plan reviews
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <?php if ($user_role == 'admin' || $user_role == 'assessor'): ?>
                                Applications for Review
                            <?php else: ?>
                                My Assigned Reviews
                            <?php endif; ?>
                        </h5>
                        <div>
                            <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search applications..." onkeyup="filterTable('searchInput', 'applicationsTable')">
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($applications)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-clipboard-check text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted">
                                    <?php if ($user_role == 'admin' || $user_role == 'assessor'): ?>
                                        No applications require review at this time.
                                    <?php else: ?>
                                        No reviews assigned to you at this time.
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped" id="applicationsTable">
                                    <thead>
                                        <tr>
                                            <th>Application #</th>
                                            <th>Project Name</th>
                                            <th>Applicant</th>
                                            <?php if ($user_role == 'admin' || $user_role == 'assessor'): ?>
                                                <th>Status</th>
                                                <th>Review Progress</th>
                                            <?php else: ?>
                                                <th>Plan Type</th>
                                                <th>Review Status</th>
                                                <th>Due Date</th>
                                            <?php endif; ?>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($applications as $app): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($app['application_number']); ?></td>
                                                <td><?php echo htmlspecialchars($app['project_name']); ?></td>
                                                <td><?php echo htmlspecialchars($app['applicant_name']); ?></td>
                                                <?php if ($user_role == 'admin' || $user_role == 'assessor'): ?>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            switch ($app['status']) {
                                                                case 'Submitted': echo 'info'; break;
                                                                case 'Plan_Review': echo 'warning'; break;
                                                                case 'For_Revision': echo 'danger'; break;
                                                                default: echo 'secondary';
                                                            }
                                                        ?>">
                                                            <?php echo htmlspecialchars($app['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (isset($app['total_plan_reviews']) && $app['total_plan_reviews'] > 0): ?>
                                                            <div class="progress" style="height: 20px;">
                                                                <div class="progress-bar bg-success" role="progressbar" 
                                                                     style="width: <?php echo ($app['approved_reviews'] / $app['total_plan_reviews']) * 100; ?>%">
                                                                    <?php echo $app['approved_reviews']; ?> Approved
                                                                </div>
                                                                <?php if ($app['rejected_reviews'] > 0): ?>
                                                                    <div class="progress-bar bg-danger" role="progressbar" 
                                                                         style="width: <?php echo ($app['rejected_reviews'] / $app['total_plan_reviews']) * 100; ?>%">
                                                                        <?php echo $app['rejected_reviews']; ?> Rejected
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            <small class="text-muted"><?php echo $app['approved_reviews']; ?>/<?php echo $app['total_plan_reviews']; ?> completed</small>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Not initialized</span>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php else: ?>
                                                    <td>
                                                        <span class="badge bg-primary"><?php echo htmlspecialchars($app['plan_type_name']); ?></span>
                                                        <small class="d-block text-muted">Sequence: <?php echo $app['sequence_order']; ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            switch ($app['review_status']) {
                                                                case 'Pending': echo 'warning'; break;
                                                                case 'In_Review': echo 'info'; break;
                                                                case 'Approved': echo 'success'; break;
                                                                case 'Rejected': echo 'danger'; break;
                                                                default: echo 'secondary';
                                                            }
                                                        ?>">
                                                            <?php echo htmlspecialchars($app['review_status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($app['due_date']): ?>
                                                            <?php 
                                                            $due_date = new DateTime($app['due_date']);
                                                            $now = new DateTime();
                                                            $is_overdue = $due_date < $now;
                                                            ?>
                                                            <span class="badge bg-<?php echo $is_overdue ? 'danger' : 'info'; ?>">
                                                                <?php echo $due_date->format('M j, Y'); ?>
                                                            </span>
                                                            <?php if ($is_overdue): ?>
                                                                <small class="d-block text-danger">OVERDUE</small>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endif; ?>
                                                <td>
                                                    <?php if ($user_role == 'admin' || $user_role == 'assessor'): ?>
                                                        <a href="?path=admin/review&action=view&id=<?php echo $app['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-eye"></i> View Details
                                                        </a>
                                                        <?php if (!isset($app['total_plan_reviews']) || $app['total_plan_reviews'] == 0): ?>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="action" value="initialize_reviews">
                                                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-success">
                                                                    <i class="bi bi-play-circle"></i> Initialize Reviews
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <?php if ($app['review_status'] == 'Pending'): ?>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="action" value="start_review">
                                                                <input type="hidden" name="plan_review_id" value="<?php echo $app['plan_review_id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-primary">
                                                                    <i class="bi bi-play-fill"></i> Start Review
                                                                </button>
                                                            </form>
                                                        <?php elseif ($app['review_status'] == 'In_Review'): ?>
                                                            <a href="?path=admin/review&action=review_detail&id=<?php echo $app['plan_review_id']; ?>" class="btn btn-sm btn-warning">
                                                                <i class="bi bi-pencil-square"></i> Continue Review
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="?path=admin/review&action=view_review&id=<?php echo $app['plan_review_id']; ?>" class="btn btn-sm btn-outline-secondary">
                                                                <i class="bi bi-eye"></i> View Review
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Compliance Information -->
                <div class="mt-4">
                    <div class="card bg-light">
                        <div class="card-header">
                            <h6><i class="bi bi-info-circle"></i> National Building Code Compliance</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Sequential Review Process:</h6>
                                    <ul class="small">
                                        <li>Zoning compliance verification</li>
                                        <li>Architectural plan review</li>
                                        <li>Civil/structural engineering review</li>
                                        <li>Electrical systems review</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Specialized Reviewers:</h6>
                                    <ul class="small">
                                        <li>Licensed professionals for each plan type</li>
                                        <li>Bureau of Fire Protection integration</li>
                                        <li>Turnaround time limits enforced</li>
                                        <li>Detailed feedback mechanisms</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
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