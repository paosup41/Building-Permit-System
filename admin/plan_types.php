<?php
// src/admin/plan_types.php - Plan Type Management System
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ?path=login");
    exit();
}

require_once 'includes/db_connect.php';

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                try {
                    $stmt = $pdo->prepare("INSERT INTO plan_types (name, description, required_reviewer_role, sequence_order, max_review_days) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['description'],
                        $_POST['required_reviewer_role'],
                        $_POST['sequence_order'],
                        $_POST['max_review_days']
                    ]);
                    $message = "Plan type added successfully!";
                } catch (PDOException $e) {
                    $error = "Error adding plan type: " . $e->getMessage();
                }
                break;
                
            case 'update':
                try {
                    $stmt = $pdo->prepare("UPDATE plan_types SET name=?, description=?, required_reviewer_role=?, sequence_order=?, max_review_days=?, is_active=? WHERE id=?");
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['description'],
                        $_POST['required_reviewer_role'],
                        $_POST['sequence_order'],
                        $_POST['max_review_days'],
                        isset($_POST['is_active']) ? 1 : 0,
                        $_POST['id']
                    ]);
                    $message = "Plan type updated successfully!";
                } catch (PDOException $e) {
                    $error = "Error updating plan type: " . $e->getMessage();
                }
                break;
                
            case 'delete':
                try {
                    $stmt = $pdo->prepare("UPDATE plan_types SET is_active = 0 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Plan type deactivated successfully!";
                } catch (PDOException $e) {
                    $error = "Error deactivating plan type: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get plan types
try {
    $stmt = $pdo->query("SELECT * FROM plan_types ORDER BY sequence_order, name");
    $plan_types = $stmt->fetchAll();
} catch (PDOException $e) {
    $plan_types = [];
    $error = "Failed to load plan types.";
}

// Get available reviewer roles
$reviewer_roles = [
    'architect' => 'Licensed Architect',
    'civil_engineer' => 'Civil/Structural Engineer',
    'electrical_engineer' => 'Electrical Engineer',
    'plumbing_engineer' => 'Plumbing Engineer',
    'mechanical_engineer' => 'Mechanical Engineer',
    'fire_safety_officer' => 'Fire Safety Officer',
    'zoning_officer' => 'Zoning Officer',
    'bfp_officer' => 'BFP Officer',
    'admin' => 'Administrator',
    'assessor' => 'Assessor'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan Type Management - Lagonoy Building Permit System</title>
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
                <a class="nav-link" href="?path=admin/review">For Review</a>
                <a class="nav-link active" href="?path=admin/plan_types">Plan Types</a>
                <a class="nav-link" href="?path=admin/users">Users</a>
                <a class="nav-link" href="?path=logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Plan Type Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPlanTypeModal">
                        <i class="bi bi-plus-circle"></i> Add Plan Type
                    </button>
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
                    <div class="card-header">
                        <h5 class="card-title mb-0">Building Plan Types Configuration</h5>
                        <small class="text-muted">Manage different types of building plans and their review requirements according to the National Building Code of the Philippines</small>
                    </div>
                    <div class="card-body">
                        <?php if (empty($plan_types)): ?>
                            <p>No plan types configured. Add plan types to begin specialized review workflow.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Plan Type</th>
                                            <th>Description</th>
                                            <th>Required Reviewer</th>
                                            <th>Max Review Days</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($plan_types as $plan): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo $plan['sequence_order']; ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($plan['name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($plan['description']); ?></td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo $reviewer_roles[$plan['required_reviewer_role']] ?? $plan['required_reviewer_role']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-warning text-dark"><?php echo $plan['max_review_days']; ?> days</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $plan['is_active'] ? 'success' : 'danger'; ?>">
                                                        <?php echo $plan['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="editPlanType(<?php echo htmlspecialchars(json_encode($plan)); ?>)">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </button>
                                                    <?php if ($plan['is_active']): ?>
                                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to deactivate this plan type?')">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $plan['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="bi bi-x-circle"></i> Deactivate
                                                            </button>
                                                        </form>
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

                <div class="mt-4">
                    <div class="card">
                        <div class="card-header">
                            <h6>Compliance Information</h6>
                        </div>
                        <div class="card-body">
                            <p><strong>National Building Code of the Philippines (PD 1096) Compliance:</strong></p>
                            <ul>
                                <li>Each plan type requires review by qualified licensed professionals</li>
                                <li>Sequential review ensures proper evaluation by specialists</li>
                                <li>Turnaround time limits ensure timely processing</li>
                                <li>BFP integration ensures fire safety compliance</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Plan Type Modal -->
    <div class="modal fade" id="addPlanTypeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Plan Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Plan Type Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="required_reviewer_role" class="form-label">Required Reviewer Role</label>
                                    <select class="form-select" id="required_reviewer_role" name="required_reviewer_role" required>
                                        <?php foreach ($reviewer_roles as $role => $label): ?>
                                            <option value="<?php echo $role; ?>"><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="sequence_order" class="form-label">Review Order</label>
                                    <input type="number" class="form-control" id="sequence_order" name="sequence_order" min="1" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="max_review_days" class="form-label">Max Review Days</label>
                                    <input type="number" class="form-control" id="max_review_days" name="max_review_days" min="1" max="30" value="5" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Plan Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Plan Type Modal -->
    <div class="modal fade" id="editPlanTypeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Plan Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Plan Type Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_required_reviewer_role" class="form-label">Required Reviewer Role</label>
                                    <select class="form-select" id="edit_required_reviewer_role" name="required_reviewer_role" required>
                                        <?php foreach ($reviewer_roles as $role => $label): ?>
                                            <option value="<?php echo $role; ?>"><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="edit_sequence_order" class="form-label">Review Order</label>
                                    <input type="number" class="form-control" id="edit_sequence_order" name="sequence_order" min="1" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="edit_max_review_days" class="form-label">Max Review Days</label>
                                    <input type="number" class="form-control" id="edit_max_review_days" name="max_review_days" min="1" max="30" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active">
                                <label class="form-check-label" for="edit_is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Plan Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer mt-5 py-3 bg-light">
        <div class="container text-center">
            <span class="text-muted">Lagonoy Building Permit System &copy; 2025</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editPlanType(planType) {
            document.getElementById('edit_id').value = planType.id;
            document.getElementById('edit_name').value = planType.name;
            document.getElementById('edit_description').value = planType.description;
            document.getElementById('edit_required_reviewer_role').value = planType.required_reviewer_role;
            document.getElementById('edit_sequence_order').value = planType.sequence_order;
            document.getElementById('edit_max_review_days').value = planType.max_review_days;
            document.getElementById('edit_is_active').checked = planType.is_active == 1;
            
            new bootstrap.Modal(document.getElementById('editPlanTypeModal')).show();
        }
    </script>
</body>
</html>