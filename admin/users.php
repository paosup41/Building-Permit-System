<?php
// src/admin/users.php
// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

require_once 'includes/db_connect.php';

// Handle user actions
$errors = [];
$success = "";

// Delete user
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    
    // Prevent deleting the current user
    if ($user_id == $_SESSION["user_id"]) {
        $errors[] = "You cannot delete your own account.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin' OR (id = ? AND role = 'admin' AND (SELECT COUNT(*) FROM users WHERE role = 'admin') > 1)");
            $stmt->execute([$user_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "User deleted successfully.";
            } else {
                $errors[] = "Could not delete user. You must have at least one admin account.";
            }
        } catch (PDOException $e) {
            $errors[] = "Error deleting user: " . $e->getMessage();
        }
    }
}

// Get all users
try {
    $stmt = $pdo->query("SELECT id, full_name, email, role, contact_number, created_at FROM users ORDER BY role, full_name");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    $errors[] = "Error loading users: " . $e->getMessage();
}

// Set page variables
$page_title = "User Management";
$current_page = "users";

// Build content
ob_start();
?>
<div class="stat-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3>User Management</h3>
        <a href="?path=auth/register" class="nav-button next" style="text-decoration: none;">
            <i class="fas fa-plus"></i> Add New User
        </a>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div style="background-color: #fed7d7; color: #c53030; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;">
            <ul style="margin: 0; padding-left: 1.5rem;">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div style="background-color: #F0FFF4; color: #38A169; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <table class="data-table">
        <thead class="table-header">
            <tr>
                <th class="th">Name</th>
                <th class="th">Email</th>
                <th class="th">Role</th>
                <th class="th">Contact Number</th>
                <th class="th">Created At</th>
                <th class="th">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="6" class="td">No users found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <tr class="tr">
                        <td class="td"><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td class="td"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="td">
                            <span class="status-badge status-<?php echo strtolower($user['role']); ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td class="td"><?php echo htmlspecialchars($user['contact_number'] ?? 'N/A'); ?></td>
                        <td class="td"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td class="td">
                            <?php if ($user['id'] != $_SESSION["user_id"]): ?>
                                <a href="?path=admin/users&action=delete&id=<?php echo $user['id']; ?>" 
                                   class="nav-button prev" 
                                   style="padding: 0.25rem 0.5rem; text-decoration: none; font-size: 0.875rem;"
                                   onclick="return confirm('Are you sure you want to delete this user?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            <?php else: ?>
                                <span style="color: var(--text-secondary); font-size: 0.875rem;">Current User</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.status-badge {
    padding: 0.25rem 0.5rem;
    border-radius: var(--border-radius);
    font-size: 0.75rem;
    font-weight: 500;
}

.status-applicant {
    background-color: #EBF8FF;
    color: #3182CE;
}

.status-admin {
    background-color: #F0FFF4;
    color: #38A169;
}
</style>
<?php
$content = ob_get_clean();

// Include layout
include 'layout.php';
?>