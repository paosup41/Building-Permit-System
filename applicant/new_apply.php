<?php
// src/applicant/new_apply.php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "applicant") {
    header("Location: ?path=auth/new_login");
    exit();
}

require_once 'includes/db_connect.php';

// Initialize variables for form data
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$max_steps = 3;
$errors = [];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Save form data to session
    foreach ($_POST as $key => $value) {
        // Handle array values (checkboxes)
        if (is_array($value)) {
            $_SESSION['form_data'][$key] = $value;
        } else {
            $_SESSION['form_data'][$key] = trim($value);
        }
    }
    
    // Handle navigation
    if (isset($_POST['next']) && $step < $max_steps) {
        // Validate current step before moving to next
        if (validateStep($step, $_POST, $errors)) {
            header("Location: ?path=applicant/new_apply&step=" . ($step + 1));
            exit();
        }
    } elseif (isset($_POST['prev']) && $step > 1) {
        header("Location: ?path=applicant/new_apply&step=" . ($step - 1));
        exit();
    } elseif (isset($_POST['submit'])) {
        // Validate all steps before final submission
        $all_valid = true;
        for ($i = 1; $i <= $max_steps; $i++) {
            if (!validateStep($i, $_SESSION['form_data'], $step_errors)) {
                $all_valid = false;
                // Collect all errors
                $errors = array_merge($errors, $step_errors);
            }
        }
        
        // If all steps are valid, process final submission
        if ($all_valid) {
            try {
                $pdo->beginTransaction();
                
                // Get form data
                $form_data = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : [];
                
                // Insert into projects table
                $stmt = $pdo->prepare("
                    INSERT INTO projects (
                        applicant_id, project_name, scope_of_work, location_address, 
                        lot_owner, floor_area_sqm, number_of_storeys, estimated_cost
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                // Map form data to database fields
                $project_data = [
                    $_SESSION["user_id"],
                    isset($form_data['project_description']) ? $form_data['project_description'] : 'Zoning Permit Application',
                    isset($form_data['project_description']) ? $form_data['project_description'] : '',
                    isset($form_data['work_site_address']) ? $form_data['work_site_address'] : '',
                    isset($form_data['owner_first_name']) ? $form_data['owner_first_name'] . ' ' . ($form_data['owner_last_name'] ?? '') : '',
                    0, // floor_area_sqm
                    0, // number_of_storeys
                    0  // estimated_cost
                ];
                
                $stmt->execute($project_data);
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
                    VALUES (?, ?, 'Submitted')
                ");
                $stmt->execute([$application_number, $project_id]);
                
                $pdo->commit();
                
                // Clear form data from session
                unset($_SESSION['form_data']);
                
                // Redirect to applications page
                header("Location: ?path=applicant/applications&created=1");
                exit();
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = "Failed to save application. Please try again.";
            }
        }
    }
}

// Get saved form data
$form_data = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : [];

// Function to validate each step
function validateStep($step, $data, &$errors) {
    $errors = [];
    $valid = true;
    
    switch ($step) {
        case 1: // Owner Information
            if (empty($data['owner_first_name'])) {
                $errors[] = "First name is required";
                $valid = false;
            }
            if (empty($data['owner_last_name'])) {
                $errors[] = "Last name is required";
                $valid = false;
            }
            if (empty($data['owner_email']) || !filter_var($data['owner_email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Valid email address is required";
                $valid = false;
            }
            if (empty($data['owner_mobile_number'])) {
                $errors[] = "Mobile number is required";
                $valid = false;
            }
            break;
            
        case 2: // Property Information
            if (empty($data['work_site_address'])) {
                $errors[] = "Work site address is required";
                $valid = false;
            }
            if (empty($data['municipality'])) {
                $errors[] = "Municipality is required";
                $valid = false;
            }
            break;
            
        case 3: // Construction
            // At least one construction item should be selected
            $has_construction = false;
            if (!empty($data['structure_type_1']) && is_array($data['structure_type_1'])) {
                $has_construction = true;
            }
            if (!empty($data['swimming_pool']) && is_array($data['swimming_pool'])) {
                $has_construction = true;
            }
            if (!empty($data['erect_sign'])) {
                $has_construction = true;
            }
            if (!empty($data['sign_copy_change'])) {
                $has_construction = true;
            }
            
            if (!$has_construction) {
                $errors[] = "At least one construction item must be selected";
                $valid = false;
            }
            break;
    }
    
    return $valid;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application for Zoning Permit - Lagonoy Building Permit System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/theme.css" rel="stylesheet">
</head>
<body>
    <!-- Admin Header (simplified for applicant) -->
    <div style="background-color: white; padding: 1rem 2rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center;">
            <img src="assets/images/lagonoy_logo.png" alt="Lagonoy Logo" style="width: 40px; height: 40px; margin-right: 1rem;" onerror="this.style.display='none'">
            <h2 style="margin: 0; color: var(--text-primary);">Lagonoy Building Permit System</h2>
        </div>
        <div style="display: flex; align-items: center;">
            <a href="?path=applicant/applications" style="margin-right: 1rem; text-decoration: none; color: var(--text-primary);">My Applications</a>
            <a href="?path=auth/logout" style="text-decoration: none; color: var(--text-primary);"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div style="padding: 2rem; max-width: 1200px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 2rem; color: var(--text-primary);">Application for Zoning Permit</h1>
        
        <!-- Display errors if any -->
        <?php if (!empty($errors)): ?>
            <div style="background-color: #fed7d7; color: #c53030; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;">
                <strong>Please correct the following errors:</strong>
                <ul style="margin: 0.5rem 0 0 1.5rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <!-- Wizard Steps -->
        <div class="wizard-steps">
            <?php for ($i = 1; $i <= $max_steps; $i++): ?>
                <div class="step <?php echo ($i == $step) ? 'active' : ''; ?>">
                    <div class="step-number"><?php echo $i; ?></div>
                    <div class="step-label">
                        <?php 
                        $step_names = [
                            1 => "Owner Information",
                            2 => "Property Information",
                            3 => "Construction"
                        ];
                        echo $step_names[$i];
                        ?>
                    </div>
                </div>
                <?php if ($i < $max_steps): ?>
                    <div class="step-connector"></div>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
        
        <!-- Wizard Content -->
        <div class="form-wizard">
            <form method="POST" action="?path=applicant/new_apply&step=<?php echo $step; ?>">
                <div class="wizard-content">
                    <?php if ($step == 1): ?>
                        <!-- Step 1: Owner Information -->
                        <div class="form-section">
                            <h3 class="section-title">Owner Information</h3>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Residence Type</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="residence_type" value="residential" <?php echo (isset($form_data['residence_type']) && $form_data['residence_type'] == 'residential') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Residential
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="residence_type" value="non-residential" <?php echo (isset($form_data['residence_type']) && $form_data['residence_type'] == 'non-residential') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Non-Residential
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="owner_first_name" class="field-label">First Name *</label>
                                    <input type="text" id="owner_first_name" name="owner_first_name" class="form-input" value="<?php echo isset($form_data['owner_first_name']) ? htmlspecialchars($form_data['owner_first_name']) : ''; ?>" required>
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_middle_name" class="field-label">Middle Name</label>
                                    <input type="text" id="owner_middle_name" name="owner_middle_name" class="form-input" value="<?php echo isset($form_data['owner_middle_name']) ? htmlspecialchars($form_data['owner_middle_name']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_last_name" class="field-label">Last Name *</label>
                                    <input type="text" id="owner_last_name" name="owner_last_name" class="form-input" value="<?php echo isset($form_data['owner_last_name']) ? htmlspecialchars($form_data['owner_last_name']) : ''; ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="owner_suffix" class="field-label">Suffix</label>
                                    <input type="text" id="owner_suffix" name="owner_suffix" class="form-input" value="<?php echo isset($form_data['owner_suffix']) ? htmlspecialchars($form_data['owner_suffix']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_country" class="field-label">Country</label>
                                    <input type="text" id="owner_country" name="owner_country" class="form-input" value="<?php echo isset($form_data['owner_country']) ? htmlspecialchars($form_data['owner_country']) : 'PHILIPPINES'; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="owner_province" class="field-label">Province</label>
                                    <input type="text" id="owner_province" name="owner_province" class="form-input" value="<?php echo isset($form_data['owner_province']) ? htmlspecialchars($form_data['owner_province']) : 'CAMARINES SUR'; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_city" class="field-label">City/Municipality</label>
                                    <input type="text" id="owner_city" name="owner_city" class="form-input" value="<?php echo isset($form_data['owner_city']) ? htmlspecialchars($form_data['owner_city']) : 'LAGONOY'; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="owner_street" class="field-label">Street</label>
                                    <input type="text" id="owner_street" name="owner_street" class="form-input" value="<?php echo isset($form_data['owner_street']) ? htmlspecialchars($form_data['owner_street']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_barangay" class="field-label">Barangay</label>
                                    <input type="text" id="owner_barangay" name="owner_barangay" class="form-input" value="<?php echo isset($form_data['owner_barangay']) ? htmlspecialchars($form_data['owner_barangay']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_zip_code" class="field-label">Zip Code</label>
                                    <input type="text" id="owner_zip_code" name="owner_zip_code" class="form-input" value="<?php echo isset($form_data['owner_zip_code']) ? htmlspecialchars($form_data['owner_zip_code']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="owner_mobile_number" class="field-label">Owner's Mobile Number *</label>
                                    <input type="text" id="owner_mobile_number" name="owner_mobile_number" class="form-input" value="<?php echo isset($form_data['owner_mobile_number']) ? htmlspecialchars($form_data['owner_mobile_number']) : ''; ?>" required>
                                </div>
                                
                                <div class="form-field">
                                    <label for="owner_email" class="field-label">Email Address *</label>
                                    <input type="email" id="owner_email" name="owner_email" class="form-input" value="<?php echo isset($form_data['owner_email']) ? htmlspecialchars($form_data['owner_email']) : ''; ?>" required>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($step == 2): ?>
                        <!-- Step 2: Property Information -->
                        <div class="form-section">
                            <h3 class="section-title">Property Information</h3>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="municipality" class="field-label">Municipality *</label>
                                    <input type="text" id="municipality" name="municipality" class="form-input" value="<?php echo isset($form_data['municipality']) ? htmlspecialchars($form_data['municipality']) : ''; ?>" required>
                                </div>
                                
                                <div class="form-field">
                                    <label for="development" class="field-label">Development</label>
                                    <input type="text" id="development" name="development" class="form-input" value="<?php echo isset($form_data['development']) ? htmlspecialchars($form_data['development']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="lot" class="field-label">Lot</label>
                                    <input type="text" id="lot" name="lot" class="form-input" value="<?php echo isset($form_data['lot']) ? htmlspecialchars($form_data['lot']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="section" class="field-label">Section</label>
                                    <input type="text" id="section" name="section" class="form-input" value="<?php echo isset($form_data['section']) ? htmlspecialchars($form_data['section']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="work_site_address" class="field-label">Proposed Work Site Address *</label>
                                    <input type="text" id="work_site_address" name="work_site_address" class="form-input" value="<?php echo isset($form_data['work_site_address']) ? htmlspecialchars($form_data['work_site_address']) : ''; ?>" required>
                                </div>
                                
                                <div class="form-field">
                                    <label for="tax_parcel_id" class="field-label">Tax Parcel ID</label>
                                    <input type="text" id="tax_parcel_id" name="tax_parcel_id" class="form-input" value="<?php echo isset($form_data['tax_parcel_id']) ? htmlspecialchars($form_data['tax_parcel_id']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="lot_width" class="field-label">Lot Width</label>
                                    <input type="text" id="lot_width" name="lot_width" class="form-input" value="<?php echo isset($form_data['lot_width']) ? htmlspecialchars($form_data['lot_width']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="lot_depth" class="field-label">Lot Depth</label>
                                    <input type="text" id="lot_depth" name="lot_depth" class="form-input" value="<?php echo isset($form_data['lot_depth']) ? htmlspecialchars($form_data['lot_depth']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="lot_size" class="field-label">Lot Size (Acres or Sq.ft.)</label>
                                    <input type="text" id="lot_size" name="lot_size" class="form-input" value="<?php echo isset($form_data['lot_size']) ? htmlspecialchars($form_data['lot_size']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Property within Floodplain</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="in_floodplain" value="yes" <?php echo (isset($form_data['in_floodplain']) && $form_data['in_floodplain'] == 'yes') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Yes
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="in_floodplain" value="no" <?php echo (isset($form_data['in_floodplain']) && $form_data['in_floodplain'] == 'no') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            No
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-field">
                                    <label for="market_value" class="field-label">If Yes, Market Value of Property</label>
                                    <input type="text" id="market_value" name="market_value" class="form-input" value="<?php echo isset($form_data['market_value']) ? htmlspecialchars($form_data['market_value']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Do you have an elevation certificate</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="has_elevation_cert" value="yes" <?php echo (isset($form_data['has_elevation_cert']) && $form_data['has_elevation_cert'] == 'yes') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Yes
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="has_elevation_cert" value="no" <?php echo (isset($form_data['has_elevation_cert']) && $form_data['has_elevation_cert'] == 'no') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            No
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-field">
                                    <label class="field-label">Property located in Historic District</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="in_historic_district" value="yes" <?php echo (isset($form_data['in_historic_district']) && $form_data['in_historic_district'] == 'yes') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Yes
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="in_historic_district" value="no" <?php echo (isset($form_data['in_historic_district']) && $form_data['in_historic_district'] == 'no') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            No
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($step == 3): ?>
                        <!-- Step 3: Construction -->
                        <div class="form-section">
                            <h3 class="section-title">Construction</h3>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Erect a Structure</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="checkbox" name="structure_type_1[]" value="principal" <?php echo (isset($form_data['structure_type_1']) && is_array($form_data['structure_type_1']) && in_array('principal', $form_data['structure_type_1'])) ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Principal
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="checkbox" name="structure_type_1[]" value="accessory" <?php echo (isset($form_data['structure_type_1']) && is_array($form_data['structure_type_1']) && in_array('accessory', $form_data['structure_type_1'])) ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Accessory
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-field">
                                    <label for="structure_size_1" class="field-label">Size (length, width and height) i.e. 20' L, 15' W, 12' H)</label>
                                    <input type="text" id="structure_size_1" name="structure_size_1" class="form-input" value="<?php echo isset($form_data['structure_size_1']) ? htmlspecialchars($form_data['structure_size_1']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="height" class="field-label">Height</label>
                                    <input type="text" id="height" name="height" class="form-input" value="<?php echo isset($form_data['height']) ? htmlspecialchars($form_data['height']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Install a Swimming Pool</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="checkbox" name="swimming_pool[]" value="principal" <?php echo (isset($form_data['swimming_pool']) && is_array($form_data['swimming_pool']) && in_array('principal', $form_data['swimming_pool'])) ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Principal
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="checkbox" name="swimming_pool[]" value="accessory" <?php echo (isset($form_data['swimming_pool']) && is_array($form_data['swimming_pool']) && in_array('accessory', $form_data['swimming_pool'])) ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Accessory
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Erect a Sign (Provide sign proof along with plot plan)</label>
                                    <input type="checkbox" name="erect_sign" value="yes" <?php echo (isset($form_data['erect_sign']) && $form_data['erect_sign'] == 'yes') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                </div>
                                
                                <div class="form-field">
                                    <label class="field-label">Sign Copy Change (Provide sign proof)</label>
                                    <input type="checkbox" name="sign_copy_change" value="yes" <?php echo (isset($form_data['sign_copy_change']) && $form_data['sign_copy_change'] == 'yes') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Type</label>
                                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="sign_type" value="wall-mounted" <?php echo (isset($form_data['sign_type']) && $form_data['sign_type'] == 'wall-mounted') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Wall Mounted
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="sign_type" value="ground" <?php echo (isset($form_data['sign_type']) && $form_data['sign_type'] == 'ground') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Ground
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="sign_type" value="roof" <?php echo (isset($form_data['sign_type']) && $form_data['sign_type'] == 'roof') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Roof
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="sign_type" value="other" <?php echo (isset($form_data['sign_type']) && $form_data['sign_type'] == 'other') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Other (Please Specify)
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-field">
                                    <label for="other_sign_type" class="field-label">Other (Please Specify)</label>
                                    <input type="text" id="other_sign_type" name="other_sign_type" class="form-input" value="<?php echo isset($form_data['other_sign_type']) ? htmlspecialchars($form_data['other_sign_type']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="sign_height" class="field-label">Height (distance from top of sign to ground) (feet)</label>
                                    <input type="text" id="sign_height" name="sign_height" class="form-input" value="<?php echo isset($form_data['sign_height']) ? htmlspecialchars($form_data['sign_height']) : ''; ?>">
                                </div>
                                
                                <div class="form-field">
                                    <label for="sign_size" class="field-label">Size (length and height of sign face) i.e. 6' L X 18" H)</label>
                                    <input type="text" id="sign_size" name="sign_size" class="form-input" value="<?php echo isset($form_data['sign_size']) ? htmlspecialchars($form_data['sign_size']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="project_description" class="field-label">PROJECT DESCRIPTION Provide a narrative which explains the proposed project based upon the items checked in the previous section (III)</label>
                                    <textarea id="project_description" name="project_description" class="form-input" rows="4"><?php echo isset($form_data['project_description']) ? htmlspecialchars($form_data['project_description']) : ''; ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-field">
                                    <label class="field-label">Sewage Disposal</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="sewage_disposal" value="public-sewer" <?php echo (isset($form_data['sewage_disposal']) && $form_data['sewage_disposal'] == 'public-sewer') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Public Sewer
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="sewage_disposal" value="on-lot" <?php echo (isset($form_data['sewage_disposal']) && $form_data['sewage_disposal'] == 'on-lot') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            On-Lot
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-field">
                                    <label class="field-label">Water Supply</label>
                                    <div style="display: flex; gap: 1rem;">
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="water_supply" value="public-sewer" <?php echo (isset($form_data['water_supply']) && $form_data['water_supply'] == 'public-sewer') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            Public Sewer
                                        </label>
                                        <label style="display: flex; align-items: center;">
                                            <input type="radio" name="water_supply" value="on-lot" <?php echo (isset($form_data['water_supply']) && $form_data['water_supply'] == 'on-lot') ? 'checked' : ''; ?> style="margin-right: 0.5rem;">
                                            On-Lot
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="wizard-navigation">
                    <?php if ($step > 1): ?>
                        <button type="submit" name="prev" class="nav-button prev">Previous</button>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>
                    
                    <?php if ($step < $max_steps): ?>
                        <button type="submit" name="next" class="nav-button next">Next</button>
                    <?php else: ?>
                        <button type="submit" name="submit" class="nav-button submit">Submit Application</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</body>
</html>