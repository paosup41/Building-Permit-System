<?php
// src/auth/new_login.php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db_connect.php';

// Initialize variables
$username = $password = $department = "";
$errors = [];
$success = "";

// Check if user just registered
$registered = isset($_GET["registered"]) ? true : false;

// Check if user is already logged in
if (isset($_SESSION["user_id"])) {
    // Redirect based on user role
    if ($_SESSION["role"] == "applicant") {
        header("Location: ?path=dashboard");
    } else {
        header("Location: ?path=admin/overview");
    }
    exit();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";
    $department = isset($_POST["department"]) ? $_POST["department"] : "";
    
    // Validate form data
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if (empty($department)) {
        $errors[] = "Department is required";
    }
    
    // If no errors, check user credentials
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id, full_name, email, password, role FROM users WHERE email = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];
                
                // Redirect based on user role
                if ($user["role"] == "applicant") {
                    header("Location: ?path=dashboard");
                } else {
                    header("Location: ?path=admin/overview");
                }
                exit();
            } else {
                $errors[] = "Invalid username or password";
            }
        } catch (PDOException $e) {
            $errors[] = "Login failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Lagonoy Building Permit System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/theme.css" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-left">
            <img src="assets/images/lagonoy_logo.png" alt="Bayan ng Lagonoy Seal" class="login-logo" onerror="this.style.display='none'">
            <h1 class="login-title">LAGONOY BUILDING MANAGEMENT SYSTEM</h1>
            
            <?php if ($registered): ?>
                <div style="background-color: #F0FFF4; color: #38A169; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem; width: 100%; max-width: 350px;">
                    Registration successful! Please login with your credentials.
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div style="background-color: #fed7d7; color: #c53030; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem; width: 100%; max-width: 350px;">
                    <ul style="margin: 0; padding-left: 1.5rem;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="?path=auth/new_login" class="login-form">
                <div class="form-group">
                    <label for="username" class="form-label">Username *</label>
                    <input type="text" id="username" name="username" class="form-input" value="<?php echo htmlspecialchars($username); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="department" class="form-label">Select Department *</label>
                    <select id="department" name="department" class="form-select" required>
                        <option value="">Select Department</option>
                        <option value="obo" <?php echo ($department == "obo") ? "selected" : ""; ?>>Office of the Building Official</option>
                        <option value="division" <?php echo ($department == "division") ? "selected" : ""; ?>>Division Office</option>
                        <option value="bfp" <?php echo ($department == "bfp") ? "selected" : ""; ?>>Bureau of Fire Protection</option>
                        <option value="zoning" <?php echo ($department == "zoning") ? "selected" : ""; ?>>Zoning Division Department</option>
                    </select>
                </div>
                
                <button type="submit" class="login-button">LOGIN</button>
                
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="?path=auth/register" style="color: var(--primary-color); text-decoration: none;">Don't have an account? Register here</a>
                </div>
            </form>
        </div>
        <div class="login-right"></div>
    </div>
</body>
</html>