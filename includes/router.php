<?php
// src/includes/router.php
// Simple routing mechanism

// Start session for all pages (only if not already started)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Get the requested path (default to new login page)
$path = isset($_GET['path']) ? $_GET['path'] : 'auth/new_login';

// Define routes
$routes = [
    // Public pages
    'home' => 'pages/home.php',
    '404' => 'pages/404.php',
    
    // Authentication
    'auth/new_login' => 'auth/new_login.php',
    'auth/login' => 'auth/new_login.php', // Redirect old login to new login
    'auth/register' => 'auth/register.php',
    'auth/logout' => 'auth/logout.php',
    
    // Applicant pages
    'dashboard' => 'pages/dashboard.php',
    'applicant/new_apply' => 'applicant/new_apply.php',
    'applicant/apply' => 'applicant/apply.php',
    'applicant/applications' => 'applicant/applications.php',
    
    // Admin pages
    'admin/dashboard' => 'admin/overview.php', // Redirect old admin dashboard to new overview
    'admin/overview' => 'admin/overview.php',
    'admin/records' => 'admin/records.php',
    'admin/schedules' => 'admin/schedules.php',
    'admin/applications' => 'admin/records.php', // Redirect to records page
    'admin/review' => 'admin/review.php', // Enhanced review page
    'admin/review_detail' => 'admin/review_detail.php', // Detailed review interface
    'admin/plan_types' => 'admin/plan_types.php', // Plan type management
    'admin/users' => 'admin/users.php' // New user management page
];

// Check if user is already logged in and redirect to appropriate dashboard
if (isset($_SESSION["user_id"])) {
    // If user is accessing login page but already logged in, redirect to dashboard
    if ($path == 'auth/new_login' || $path == 'auth/login') {
        if ($_SESSION["role"] == "applicant") {
            header("Location: ?path=dashboard");
            exit();
        } else {
            header("Location: ?path=admin/overview");
            exit();
        }
    }
} else {
    // If user is not logged in and trying to access protected pages, redirect to login
    $protected_paths = [
        'dashboard',
        'applicant/new_apply',
        'applicant/apply',
        'applicant/applications',
        'admin/dashboard',
        'admin/overview',
        'admin/records',
        'admin/schedules',
        'admin/applications',
        'admin/review',
        'admin/review_detail',
        'admin/plan_types',
        'admin/users'
    ];
    
    $path_parts = explode('/', $path);
    $base_path = $path_parts[0];
    
    if (in_array($path, $protected_paths) || in_array($base_path, ['admin', 'applicant'])) {
        header("Location: ?path=auth/new_login");
        exit();
    }
}

// Check if the requested path exists in our routes
if (array_key_exists($path, $routes)) {
    $file = $routes[$path];
    
    // Check if the file exists
    if (file_exists($file)) {
        require_once $file;
    } else {
        // Fallback to 404 page
        require_once 'pages/404.php';
    }
} else {
    // Fallback to 404 page
    require_once 'pages/404.php';
}
?>