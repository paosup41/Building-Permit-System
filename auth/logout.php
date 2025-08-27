<?php
// src/auth/logout.php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if session exists before trying to destroy it
if (isset($_SESSION)) {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
}

// Redirect to login page
header("Location: ?path=auth/new_login");
exit();
?>