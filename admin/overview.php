<?php
// src/admin/overview.php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

require_once 'includes/db_connect.php';

// Get user information
$full_name = $_SESSION["full_name"];
$email = $_SESSION["email"];
$role = $_SESSION["role"];

// Extract first name for greeting
$name_parts = explode(" ", $full_name);
$first_name = $name_parts[0];

// Get counts for dashboard
$errors = [];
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
    $errors[] = "Failed to load dashboard data.";
}

// Set page variables
$page_title = "Overview";
$current_page = "overview";

// Build content
ob_start();
?>

<?php if (!empty($errors)): ?>
    <div style="background-color: #fed7d7; color: #c53030; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;">
        <ul style="margin: 0; padding-left: 1.5rem;">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="stat-card">
    <div class="stat-title">Total Registered Building Establishment</div>
    <div class="stat-value"><?php echo number_format($total_applications); ?></div>
</div>

<div class="summary-cards">
    <div class="summary-card">
        <div class="summary-count"><?php echo isset($applications_by_status['Submitted']) ? $applications_by_status['Submitted'] : 0; ?></div>
        <div class="summary-label">Pending Evaluation</div>
    </div>
    <div class="summary-card">
        <div class="summary-count"><?php echo isset($applications_by_status['Approved']) ? $applications_by_status['Approved'] : 0; ?></div>
        <div class="summary-label">Approved</div>
    </div>
    <div class="summary-card">
        <div class="summary-count"><?php echo isset($applications_by_status['Rejected']) ? $applications_by_status['Rejected'] : 0; ?></div>
        <div class="summary-label">Disapproved</div>
    </div>
    <div class="summary-card">
        <div class="summary-count"><?php echo isset($applications_by_status['For Revision']) ? $applications_by_status['For Revision'] : 0; ?></div>
        <div class="summary-label">Subject for Resubmission</div>
    </div>
</div>

<div class="stat-card">
    <h3>Recent Applications</h3>
    <table class="data-table">
        <thead class="table-header">
            <tr>
                <th class="th">Application Number</th>
                <th class="th">Project Name</th>
                <th class="th">Applicant</th>
                <th class="th">Status</th>
                <th class="th">Date Submitted</th>
                <th class="th">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recent_applications)): ?>
                <tr>
                    <td colspan="6" class="td" style="text-align: center;">No applications found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($recent_applications as $app): ?>
                    <tr class="tr">
                        <td class="td"><?php echo htmlspecialchars($app['application_number']); ?></td>
                        <td class="td"><?php echo htmlspecialchars($app['project_name']); ?></td>
                        <td class="td"><?php echo htmlspecialchars($app['applicant_name']); ?></td>
                        <td class="td">
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $app['status'])); ?>">
                                <?php echo htmlspecialchars($app['status']); ?>
                            </span>
                        </td>
                        <td class="td"><?php echo date('M j, Y', strtotime($app['created_at'])); ?></td>
                        <td class="td">
                            <a href="?path=admin/records&action=view&id=<?php echo $app['id']; ?>" class="nav-button next" style="padding: 0.25rem 0.5rem; text-decoration: none; font-size: 0.875rem;">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.stat-card {
    background-color: white;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.stat-title {
    font-size: 0.875rem;
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
}

.summary-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.summary-card {
    background-color: white;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    padding: 1rem;
    text-align: center;
}

.summary-count {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: var(--primary-color);
}

.summary-label {
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.status-badge {
    padding: 0.25rem 0.5rem;
    border-radius: var(--border-radius);
    font-size: 0.75rem;
    font-weight: 500;
}

.status-draft {
    background-color: #EBF8FF;
    color: #3182CE;
}

.status-submitted {
    background-color: #EBF8FF;
    color: #3182CE;
}

.status-approved {
    background-color: #F0FFF4;
    color: #38A169;
}

.status-rejected {
    background-color: #FEF3F2;
    color: #E53E3E;
}

.status-for-revision {
    background-color: #FFFAF0;
    color: #DD6B20;
}
</style>

<?php
$content = ob_get_clean();

// Include layout
include 'layout.php';
?>