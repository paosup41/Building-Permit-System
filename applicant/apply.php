<?php
// src/applicant/apply.php
session_start();

// Check if user is logged in
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "applicant") {
    header("Location: ?path=login");
    exit();
}

require_once 'includes/db_connect.php';

// Initialize variables
$project_name = $scope_of_work = $location_address = $lot_owner = "";
$floor_area_sqm = $number_of_storeys = $estimated_cost = "";
$errors = [];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $project_name = isset($_POST["project_name"]) ? trim($_POST["project_name"]) : "";
    $scope_of_work = isset($_POST["scope_of_work"]) ? trim($_POST["scope_of_work"]) : "";
    $location_address = isset($_POST["location_address"]) ? trim($_POST["location_address"]) : "";
    $lot_owner = isset($_POST["lot_owner"]) ? trim($_POST["lot_owner"]) : "";
    $floor_area_sqm = isset($_POST["floor_area_sqm"]) ? trim($_POST["floor_area_sqm"]) : "";
    $number_of_storeys = isset($_POST["number_of_storeys"]) ? trim($_POST["number_of_storeys"]) : "";
    $estimated_cost = isset($_POST["estimated_cost"]) ? trim($_POST["estimated_cost"]) : "";
    
    // Validate form data
    if (empty($project_name)) {
        $errors[] = "Project name is required";
    }
    
    if (empty($scope_of_work)) {
        $errors[] = "Scope of work is required";
    }
    
    if (empty($location_address)) {
        $errors[] = "Location address is required";
    }
    
    if (empty($lot_owner)) {
        $errors[] = "Lot owner is required";
    }
    
    if (empty($floor_area_sqm)) {
        $errors[] = "Floor area is required";
    } elseif (!is_numeric($floor_area_sqm) || $floor_area_sqm <= 0) {
        $errors[] = "Floor area must be a positive number";
    }
    
    if (empty($number_of_storeys)) {
        $errors[] = "Number of storeys is required";
    } elseif (!is_numeric($number_of_storeys) || $number_of_storeys <= 0) {
        $errors[] = "Number of storeys must be a positive integer";
    }
    
    if (empty($estimated_cost)) {
        $errors[] = "Estimated cost is required";
    } else {
        // Remove "PHP" prefix and commas for validation
        $clean_cost = preg_replace('/[^\d.]/', '', $estimated_cost);
        if (!is_numeric($clean_cost) || $clean_cost <= 0) {
            $errors[] = "Estimated cost must be a positive number";
        } else {
            $estimated_cost = $clean_cost;
        }
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Insert into projects table
            $stmt = $pdo->prepare("
                INSERT INTO projects (
                    applicant_id, project_name, scope_of_work, location_address, 
                    lot_owner, floor_area_sqm, number_of_storeys, estimated_cost
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION["user_id"], $project_name, $scope_of_work, $location_address,
                $lot_owner, $floor_area_sqm, $number_of_storeys, $estimated_cost
            ]);
            $project_id = $pdo->lastInsertId();
            
            // Generate application number (BP-YYYY-MM-XXXX)
            $year = date('Y');
            $month = date('m');
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM applications WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?");
            $stmt->execute([$year, $month]);
            $count = $stmt->fetch()['count'] + 1;
            $application_number = "BP-{$year}-{$month}-" . str_pad($count, 4, '0', STR_PAD_LEFT);
            
            // Insert into applications table
            $stmt = $pdo->prepare("
                INSERT INTO applications (application_number, project_id, status) 
                VALUES (?, ?, 'Draft')
            ");
            $stmt->execute([$application_number, $project_id]);
            $application_id = $pdo->lastInsertId();
            
            $pdo->commit();
            
            // Redirect to applications page
            header("Location: ?path=applications&created=1");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Failed to save application. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Application - Lagonoy Building Permit System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/styles.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="?path=home">Lagonoy Building Permit System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="?path=dashboard">Dashboard</a>
                <a class="nav-link" href="?path=apply">New Application</a>
                <a class="nav-link" href="?path=applications">My Applications</a>
                <a class="nav-link" href="?path=logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <h2>New Building Permit Application</h2>
                <p class="lead">Please fill out all required information for your application.</p>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-persistent">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Project Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?path=apply" class="needs-validation" novalidate>
                            <div class="application-form-section">
                                <h4>Project Details</h4>
                                <div class="mb-3">
                                    <label for="project_name" class="form-label">Project Name *</label>
                                    <input type="text" class="form-control" id="project_name" name="project_name" value="<?php echo htmlspecialchars($project_name); ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter a project name.
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="scope_of_work" class="form-label">Scope of Work *</label>
                                    <textarea class="form-control" id="scope_of_work" name="scope_of_work" rows="3" required><?php echo htmlspecialchars($scope_of_work); ?></textarea>
                                    <div class="invalid-feedback">
                                        Please describe the scope of work.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="application-form-section">
                                <h4>Location Information</h4>
                                <div class="mb-3">
                                    <label for="location_address" class="form-label">Location Address *</label>
                                    <textarea class="form-control" id="location_address" name="location_address" rows="3" required><?php echo htmlspecialchars($location_address); ?></textarea>
                                    <div class="invalid-feedback">
                                        Please enter the location address.
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="lot_owner" class="form-label">Lot Owner *</label>
                                    <input type="text" class="form-control" id="lot_owner" name="lot_owner" value="<?php echo htmlspecialchars($lot_owner); ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter the lot owner's name.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="application-form-section">
                                <h4>Project Specifications</h4>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="floor_area_sqm" class="form-label">Floor Area (sqm) *</label>
                                            <input type="number" class="form-control" id="floor_area_sqm" name="floor_area_sqm" step="0.01" value="<?php echo htmlspecialchars($floor_area_sqm); ?>" required oninput="formatNumber(this)">
                                            <div class="invalid-feedback">
                                                Please enter a valid floor area.
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="number_of_storeys" class="form-label">Number of Storeys *</label>
                                            <input type="number" class="form-control" id="number_of_storeys" name="number_of_storeys" value="<?php echo htmlspecialchars($number_of_storeys); ?>" required>
                                            <div class="invalid-feedback">
                                                Please enter the number of storeys.
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="estimated_cost" class="form-label">Estimated Cost (PHP) *</label>
                                            <input type="text" class="form-control" id="estimated_cost" name="estimated_cost" value="<?php echo htmlspecialchars($estimated_cost); ?>" required data-currency>
                                            <div class="invalid-feedback">
                                                Please enter a valid estimated cost.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="?path=dashboard" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    Save Application
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer mt-5 py-3 bg-light">
        <div class="container text-center">
            <span class="text-muted">Lagonoy Building Permit System &copy; 2025</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/scripts.js"></script>
</body>
</html>