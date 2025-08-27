<?php
// src/admin/review_detail.php - Detailed Plan Review with Compliance Feedback
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

require_once 'includes/db_connect.php';
require_once 'includes/reviewer_assignment.php';

$reviewer_assignment = new ReviewerAssignment($pdo);
$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"];
$review_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'save_feedback':
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO compliance_feedback (plan_review_id, category, issue_description, code_reference, severity, suggested_action, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $review_id, $_POST['category'], $_POST['issue_description'],
                        $_POST['code_reference'], $_POST['severity'], $_POST['suggested_action'], $user_id
                    ]);
                    $message = "Feedback added successfully!";
                } catch (PDOException $e) {
                    $error = "Error saving feedback.";
                }
                break;
                
            case 'complete_review':
                try {
                    $stmt = $pdo->prepare("SELECT * FROM compliance_feedback WHERE plan_review_id = ? AND is_resolved = 0");
                    $stmt->execute([$review_id]);
                    $unresolved_feedback = $stmt->fetchAll();
                    
                    $review_status = $_POST['review_status'];
                    if ($review_status == 'Approved' && !empty($unresolved_feedback)) {
                        $error = "Cannot approve review with unresolved compliance issues.";
                    } else {
                        $compliance_items = isset($_POST['compliance_items']) ? $_POST['compliance_items'] : [];
                        $non_compliance_details = [];
                        
                        foreach ($unresolved_feedback as $feedback) {
                            $non_compliance_details[] = [
                                'category' => $feedback['category'],
                                'issue' => $feedback['issue_description'],
                                'code_reference' => $feedback['code_reference'],
                                'severity' => $feedback['severity'],
                                'action_required' => $feedback['suggested_action']
                            ];
                        }
                        
                        $success = $reviewer_assignment->completeReview(
                            $review_id, $review_status, $_POST['review_notes'], 
                            $compliance_items, $non_compliance_details
                        );
                        
                        if ($success) {
                            header("Location: ?path=admin/review&completed=1");
                            exit();
                        } else {
                            $error = "Error completing review.";
                        }
                    }
                } catch (PDOException $e) {
                    $error = "Error completing review.";
                }
                break;
        }
    }
}

// Get review details
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, pt.name as plan_type_name, pt.description as plan_type_description,
               a.application_number, p.project_name, u.full_name as applicant_name,
               reviewer.full_name as reviewer_name
        FROM plan_reviews pr
        JOIN plan_types pt ON pr.plan_type_id = pt.id
        JOIN applications a ON pr.application_id = a.id
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON p.applicant_id = u.id
        LEFT JOIN users reviewer ON pr.reviewer_id = reviewer.id
        WHERE pr.id = ?
    ");
    $stmt->execute([$review_id]);
    $review = $stmt->fetch();
    
    if (!$review || ($user_role != 'admin' && $review['reviewer_id'] != $user_id)) {
        header("Location: ?path=admin/review");
        exit();
    }
} catch (PDOException $e) {
    header("Location: ?path=admin/review");
    exit();
}

// Get existing feedback
$feedback_list = [];
try {
    $stmt = $pdo->prepare("
        SELECT cf.*, u.full_name as created_by_name
        FROM compliance_feedback cf
        JOIN users u ON cf.created_by = u.id
        WHERE cf.plan_review_id = ?
        ORDER BY cf.created_at DESC
    ");
    $stmt->execute([$review_id]);
    $feedback_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $feedback_list = [];
}

$compliance_categories = [
    'Structural Integrity' => 'Structural design standards and safety factors',
    'Fire Safety' => 'Fire protection systems and egress requirements',
    'Electrical Safety' => 'Electrical system design and code compliance',
    'Plumbing Systems' => 'Water supply and sanitation system compliance',
    'Zoning Compliance' => 'Land use and local zoning ordinance compliance',
    'Accessibility' => 'Accessibility standards and barrier-free design'
];

$code_references = [
    'PD 1096 - Section 301' => 'General Building Requirements',
    'PD 1096 - Section 401' => 'Structural Design Standards',
    'PD 1096 - Section 501' => 'Fire Safety Requirements',
    'Local Zoning Ordinance' => 'Municipal Land Use Regulations',
    'BP 344 (Accessibility Law)' => 'Accessibility Standards for PWDs'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan Review Detail - <?php echo htmlspecialchars($review['plan_type_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .compliance-item { padding: 15px; border-left: 4px solid #dee2e6; background-color: #f8f9fa; margin-bottom: 15px; }
        .compliance-item.critical { border-left-color: #dc3545; }
        .compliance-item.major { border-left-color: #fd7e14; }
        .compliance-item.minor { border-left-color: #ffc107; }
        .code-reference { font-family: monospace; background-color: #e9ecef; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="?path=admin/dashboard">Lagonoy Building Permit System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="?path=admin/review">Back to Reviews</a>
                <a class="nav-link" href="?path=logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- Review Header -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4><i class="bi bi-clipboard-check"></i> <?php echo htmlspecialchars($review['plan_type_name']); ?> Review</h4>
                <p class="mb-0"><?php echo htmlspecialchars($review['plan_type_description']); ?></p>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Application:</strong> <?php echo htmlspecialchars($review['application_number']); ?></p>
                        <p><strong>Project:</strong> <?php echo htmlspecialchars($review['project_name']); ?></p>
                        <p><strong>Applicant:</strong> <?php echo htmlspecialchars($review['applicant_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Status:</strong> 
                            <span class="badge bg-<?php 
                                switch ($review['status']) {
                                    case 'Pending': echo 'warning'; break;
                                    case 'In_Review': echo 'info'; break;
                                    case 'Approved': echo 'success'; break;
                                    case 'Rejected': echo 'danger'; break;
                                    default: echo 'secondary';
                                }
                            ?>"><?php echo htmlspecialchars($review['status']); ?></span>
                        </p>
                        <p><strong>Reviewer:</strong> <?php echo htmlspecialchars($review['reviewer_name'] ?? 'Not assigned'); ?></p>
                        <?php if ($review['due_date']): ?>
                            <p><strong>Due Date:</strong> 
                                <?php 
                                $due_date = new DateTime($review['due_date']);
                                $is_overdue = $due_date < new DateTime();
                                ?>
                                <span class="badge bg-<?php echo $is_overdue ? 'danger' : 'info'; ?>">
                                    <?php echo $due_date->format('M j, Y'); ?>
                                </span>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compliance Feedback Section -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-exclamation-triangle"></i> Compliance Feedback</h5>
                <?php if ($review['status'] == 'In_Review' && ($user_role == 'admin' || $review['reviewer_id'] == $user_id)): ?>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFeedbackModal">
                        <i class="bi bi-plus-circle"></i> Add Feedback
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($feedback_list)): ?>
                    <p class="text-muted">No compliance feedback recorded yet.</p>
                <?php else: ?>
                    <?php foreach ($feedback_list as $feedback): ?>
                        <div class="compliance-item <?php echo strtolower($feedback['severity']); ?>">
                            <h6>
                                <span class="badge bg-<?php 
                                    switch ($feedback['severity']) {
                                        case 'Critical': echo 'danger'; break;
                                        case 'Major': echo 'warning'; break;
                                        case 'Minor': echo 'info'; break;
                                        default: echo 'secondary';
                                    }
                                ?>"><?php echo htmlspecialchars($feedback['severity']); ?></span>
                                <?php echo htmlspecialchars($feedback['category']); ?>
                                <?php if ($feedback['is_resolved']): ?>
                                    <span class="badge bg-success">Resolved</span>
                                <?php endif; ?>
                            </h6>
                            <p><strong>Issue:</strong> <?php echo htmlspecialchars($feedback['issue_description']); ?></p>
                            <?php if ($feedback['code_reference']): ?>
                                <p><strong>Code Reference:</strong> <span class="code-reference"><?php echo htmlspecialchars($feedback['code_reference']); ?></span></p>
                            <?php endif; ?>
                            <p><strong>Required Action:</strong> <?php echo htmlspecialchars($feedback['suggested_action']); ?></p>
                            <small class="text-muted">
                                By <?php echo htmlspecialchars($feedback['created_by_name']); ?> 
                                on <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Review Completion -->
        <?php if ($review['status'] == 'In_Review' && ($user_role == 'admin' || $review['reviewer_id'] == $user_id)): ?>
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-check2-square"></i> Complete Review</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="complete_review">
                        
                        <div class="mb-3">
                            <label for="review_status" class="form-label">Review Decision</label>
                            <select class="form-select" id="review_status" name="review_status" required>
                                <option value="">Select decision...</option>
                                <option value="Approved">Approve - Complies with all requirements</option>
                                <option value="Revision_Required">Revision Required - Issues need to be addressed</option>
                                <option value="Rejected">Reject - Major non-compliance issues</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="review_notes" class="form-label">Review Notes</label>
                            <textarea class="form-control" id="review_notes" name="review_notes" rows="4" 
                                      placeholder="Provide detailed review notes and recommendations..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Compliance Checklist</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compliance_items[]" value="structural_integrity">
                                        <label class="form-check-label">Structural Integrity</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compliance_items[]" value="fire_safety">
                                        <label class="form-check-label">Fire Safety</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compliance_items[]" value="electrical_safety">
                                        <label class="form-check-label">Electrical Safety</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compliance_items[]" value="zoning_compliance">
                                        <label class="form-check-label">Zoning Compliance</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compliance_items[]" value="accessibility">
                                        <label class="form-check-label">Accessibility</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compliance_items[]" value="code_compliance">
                                        <label class="form-check-label">Building Code Compliance</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle"></i> Complete Review
                            </button>
                            <a href="?path=admin/review" class="btn btn-secondary">Back to Reviews</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Feedback Modal -->
    <div class="modal fade" id="addFeedbackModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Compliance Feedback</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="save_feedback">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Category</label>
                                    <select class="form-select" id="category" name="category" required>
                                        <?php foreach ($compliance_categories as $cat => $desc): ?>
                                            <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="severity" class="form-label">Severity</label>
                                    <select class="form-select" id="severity" name="severity" required>
                                        <option value="Critical">Critical</option>
                                        <option value="Major">Major</option>
                                        <option value="Minor">Minor</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="issue_description" class="form-label">Issue Description</label>
                            <textarea class="form-control" id="issue_description" name="issue_description" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="code_reference" class="form-label">Code Reference</label>
                            <select class="form-select" id="code_reference" name="code_reference">
                                <option value="">Select code reference...</option>
                                <?php foreach ($code_references as $code => $desc): ?>
                                    <option value="<?php echo $code; ?>"><?php echo $code; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="suggested_action" class="form-label">Required Action</label>
                            <textarea class="form-control" id="suggested_action" name="suggested_action" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Feedback</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>