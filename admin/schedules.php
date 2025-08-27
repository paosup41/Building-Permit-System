<?php
// src/admin/schedules.php
// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

// Set page variables
$page_title = "Schedules";
$current_page = "schedules";

// Build content
ob_start();
?>
<div class="stat-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3>March 2024</h3>
        <div>
            <button style="background: none; border: none; color: var(--text-primary); cursor: pointer; margin-right: 10px;">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button style="background: none; border: none; color: var(--text-primary); cursor: pointer;">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; margin-bottom: 10px;">
        <?php
        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        foreach ($days as $day) {
            echo "<div style='text-align: center; font-weight: 600; padding: 10px 0;'>$day</div>";
        }
        
        // Generate calendar days
        for ($i = 1; $i <= 31; $i++) {
            $isEvent = in_array($i, [7, 26, 28]);
            $eventClass = $isEvent ? 'style="background-color: var(--primary-color); color: white;"' : '';
            echo "<div class='calendar-day' $eventClass>";
            echo "<div style='text-align: center; padding: 10px 0;'>" . $i . "</div>";
            if ($isEvent) {
                echo "<div style='font-size: 0.7rem; text-align: center;'>";
                if ($i == 7) echo "Meeting";
                if ($i == 26) echo "Building Evaluation";
                if ($i == 28) echo "Inspection";
                echo "</div>";
            }
            echo "</div>";
        }
        ?>
    </div>
</div>

<style>
.calendar-day {
    min-height: 80px;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    padding: 5px;
}
</style>
<?php
$content = ob_get_clean();

// Include layout
include 'layout.php';
?>