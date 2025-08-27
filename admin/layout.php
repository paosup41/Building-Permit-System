<?php
// src/admin/layout.php
// Check if user is logged in and is admin staff
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] == "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

// Get user information
$full_name = isset($_SESSION["full_name"]) ? $_SESSION["full_name"] : "User";
$email = isset($_SESSION["email"]) ? $_SESSION["email"] : "";
$role = isset($_SESSION["role"]) ? $_SESSION["role"] : "";

// Extract first name for greeting
$name_parts = explode(" ", $full_name);
$first_name = $name_parts[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Admin Dashboard'; ?> - Lagonoy Building Permit System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/theme.css" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <img src="assets/images/lagonoy_logo.png" alt="Lagonoy Logo" class="sidebar-logo" onerror="this.style.display='none'">
            <div class="sidebar-department">Zoning Division Department</div>
            
            <nav class="sidebar-nav">
                <a href="?path=admin/overview" class="nav-item <?php echo ($current_page == 'overview') ? 'active' : ''; ?>">
                    <i class="fas fa-home nav-icon"></i>
                    <span>Overview</span>
                </a>
                <a href="?path=admin/records" class="nav-item <?php echo ($current_page == 'records') ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt nav-icon"></i>
                    <span>All Records</span>
                </a>
                <a href="?path=admin/schedules" class="nav-item <?php echo ($current_page == 'schedules') ? 'active' : ''; ?>">
                    <i class="fas fa-calendar nav-icon"></i>
                    <span>Schedules</span>
                </a>
                <a href="?path=admin/users" class="nav-item <?php echo ($current_page == 'users') ? 'active' : ''; ?>">
                    <i class="fas fa-users nav-icon"></i>
                    <span>Users</span>
                </a>
            </nav>
            
            <div class="sidebar-logout">
                <a href="?path=auth/logout" class="logout-button">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Content Header -->
            <div class="content-header">
                <div class="greeting">
                    <img src="assets/images/avatar.png" alt="User Avatar" class="user-avatar" onerror="this.style.display='none'">
                    <div class="greeting-text">
                        <div class="greeting-name">Good Morning!</div>
                        <div class="greeting-message"><?php echo htmlspecialchars($first_name); ?> V.</div>
                    </div>
                </div>
                <input type="text" class="search-bar" placeholder="Search Applicant Records">
            </div>
            
            <!-- Content Body -->
            <div class="content-body">
                <?php echo $content; ?>
            </div>
        </div>
    </div>
</body>
</html>