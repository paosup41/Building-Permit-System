<?php
// src/auth/register.php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db_connect.php';

// Initialize variables
$full_name = $email = $contact_number = $password = $confirm_password = "";
$errors = [];
$success = "";

// Check if user just registered
$registered = isset($_GET["registered"]) ? true : false;

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $full_name = isset($_POST["full_name"]) ? trim($_POST["full_name"]) : "";
    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $contact_number = isset($_POST["contact_number"]) ? trim($_POST["contact_number"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";
    $confirm_password = isset($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";
    $role = isset($_POST["role"]) ? $_POST["role"] : "applicant"; // Default to applicant
    
    // Validate form data
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Validate role (only allow applicant or admin)
    if ($role !== "applicant" && $role !== "admin") {
        $errors[] = "Invalid role";
    }
    
    // Check if email already exists (only if no other errors)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already exists";
            }
        } catch (PDOException $e) {
            $errors[] = "Registration failed. Please try again.";
        }
    }
    
    // If no errors, insert user into database
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, contact_number, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $email, $hashed_password, $contact_number, $role]);
            
            $success = "Registration successful! Please login with your credentials.";
        } catch (PDOException $e) {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Lagonoy Building Permit System</title>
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
            
            <?php if ($success): ?>
                <div style="background-color: #F0FFF4; color: #38A169; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem; width: 100%; max-width: 350px;">
                    <?php echo htmlspecialchars($success); ?>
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
            
            <form method="POST" action="?path=auth/register" class="login-form">
                <div class="form-group">
                    <label for="full_name" class="form-label">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" value="<?php echo htmlspecialchars($full_name); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-input" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="contact_number" class="form-label">Contact Number</label>
                    <input type="text" id="contact_number" name="contact_number" class="form-input" value="<?php echo htmlspecialchars($contact_number); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="role" class="form-label">Role *</label>
                    <select id="role" name="role" class="form-select" required>
                        <option value="applicant" <?php echo (!isset($_POST['role']) || $_POST['role'] == 'applicant') ? 'selected' : ''; ?>>Applicant</option>
                        <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                
                <button type="submit" class="login-button">REGISTER</button>
                
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="?path=auth/new_login" style="color: var(--primary-color); text-decoration: none;">Already have an account? Login here</a>
                </div>
            </form>
        </div>
        <div class="login-right"></div>
    </div>
</body>
</html>