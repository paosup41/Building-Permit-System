<?php
// src/admin/records.php
// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

require_once 'includes/db_connect.php';

// Set page variables
$page_title = "All Records";
$current_page = "records";

// Build content
ob_start();
?>
<div class="tabs">
    <div class="tab active">All</div>
    <div class="tab">Pending</div>
    <div class="tab">Approved</div>
    <div class="tab">Disapproved</div>
    <div class="tab">Subject for Resubmission</div>
</div>

<div class="stat-card">
    <table class="data-table">
        <thead class="table-header">
            <tr>
                <th class="th">Application No.</th>
                <th class="th">Project Location</th>
                <th class="th">Project Reg. Evaluation</th>
                <th class="th">Evaluations</th>
                <th class="th">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            try {
                $stmt = $pdo->query("
                    SELECT a.id, a.application_number, a.status, p.location_address
                    FROM applications a
                    JOIN projects p ON a.project_id = p.id
                    ORDER BY a.created_at DESC
                ");
                $applications = $stmt->fetchAll();
                
                if (empty($applications)) {
                    echo "<tr><td colspan='5' class='td'>No applications found</td></tr>";
                } else {
                    foreach ($applications as $app) {
                        echo "<tr class='tr'>";
                        echo "<td class='td'>" . htmlspecialchars($app['application_number']) . "</td>";
                        echo "<td class='td'>" . htmlspecialchars(substr($app['location_address'], 0, 20)) . "...</td>";
                        echo "<td class='td'><span class='status-badge status-" . strtolower(str_replace(' ', '-', $app['status'])) . "'>" . htmlspecialchars($app['status']) . "</span></td>";
                        echo "<td class='td'>";
                        // Evaluation steps mockup
                        for ($i = 1; $i <= 9; $i++) {
                            $status = ($i <= 3) ? 'complete' : (($i == 4) ? 'issue' : 'pending');
                            $icon = ($status == 'complete') ? 'fa-check-circle' : (($status == 'issue') ? 'fa-exclamation-circle' : 'fa-clock');
                            $color = ($status == 'complete') ? 'green' : (($status == 'issue') ? 'orange' : 'gray');
                            echo "<i class='fas $icon' style='color: $color; margin-right: 5px;'></i>";
                        }
                        echo "</td>";
                        echo "<td class='td'>";
                        echo "<button style='background: none; border: none; color: var(--primary-color); cursor: pointer; margin-right: 10px;'><i class='fas fa-edit'></i></button>";
                        echo "<button style='background: none; border: none; color: var(--secondary-color); cursor: pointer;'><i class='fas fa-trash'></i></button>";
                        echo "</td>";
                        echo "</tr>";
                    }
                }
            } catch (PDOException $e) {
                echo "<tr><td colspan='5' class='td'>Error loading applications</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script>
// Tab switching functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            tabs.forEach(t => t.classList.remove('active'));
            // Add active class to clicked tab
            this.classList.add('active');
        });
    });
});
</script>
<?php
$content = ob_get_clean();

// Include layout
include 'layout.php';
?>