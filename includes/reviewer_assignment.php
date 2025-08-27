<?php
// src/includes/reviewer_assignment.php - Specialized Reviewer Assignment System

require_once 'db_connect.php';

class ReviewerAssignment {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Initialize plan reviews for a new application
     */
    public function initializePlanReviews($application_id) {
        try {
            // Get all active plan types ordered by sequence
            $stmt = $this->pdo->prepare("SELECT * FROM plan_types WHERE is_active = 1 ORDER BY sequence_order");
            $stmt->execute();
            $plan_types = $stmt->fetchAll();
            
            // Create plan review records for each plan type
            foreach ($plan_types as $plan_type) {
                $due_date = date('Y-m-d H:i:s', strtotime('+' . $plan_type['max_review_days'] . ' days'));
                
                $stmt = $this->pdo->prepare("
                    INSERT INTO plan_reviews (application_id, plan_type_id, due_date, status) 
                    VALUES (?, ?, ?, 'Pending')
                ");
                $stmt->execute([$application_id, $plan_type['id'], $due_date]);
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Error initializing plan reviews: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Auto-assign reviewers based on availability and expertise
     */
    public function autoAssignReviewers($application_id) {
        try {
            // Get pending plan reviews for this application
            $stmt = $this->pdo->prepare("
                SELECT pr.*, pt.required_reviewer_role 
                FROM plan_reviews pr 
                JOIN plan_types pt ON pr.plan_type_id = pt.id 
                WHERE pr.application_id = ? AND pr.status = 'Pending' AND pr.reviewer_id IS NULL
                ORDER BY pt.sequence_order
            ");
            $stmt->execute([$application_id]);
            $pending_reviews = $stmt->fetchAll();
            
            foreach ($pending_reviews as $review) {
                $reviewer = $this->findBestReviewer($review['required_reviewer_role']);
                
                if ($reviewer) {
                    $this->assignReviewer($review['id'], $reviewer['id']);
                }
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Error auto-assigning reviewers: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Find the best available reviewer for a specific role
     */
    private function findBestReviewer($required_role) {
        try {
            // Find active users with the required role, ordered by workload
            $stmt = $this->pdo->prepare("
                SELECT u.*, 
                       COUNT(pr.id) as current_workload,
                       COUNT(CASE WHEN pr.status = 'In_Review' AND pr.due_date < NOW() THEN 1 END) as overdue_count
                FROM users u 
                LEFT JOIN plan_reviews pr ON u.id = pr.reviewer_id AND pr.status IN ('Pending', 'In_Review')
                WHERE u.role = ? AND u.is_active = 1
                GROUP BY u.id
                ORDER BY overdue_count ASC, current_workload ASC, u.created_at ASC
                LIMIT 1
            ");
            $stmt->execute([$required_role]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error finding best reviewer: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Manually assign a reviewer to a plan review
     */
    public function assignReviewer($plan_review_id, $reviewer_id) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE plan_reviews 
                SET reviewer_id = ?, assigned_at = NOW(), status = 'Pending'
                WHERE id = ?
            ");
            $stmt->execute([$reviewer_id, $plan_review_id]);
            
            // Create workflow tracking entry
            $this->createWorkflowEntry($plan_review_id, $reviewer_id);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error assigning reviewer: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Start a plan review
     */
    public function startReview($plan_review_id, $reviewer_id) {
        try {
            // Check if this reviewer is authorized for this review
            $stmt = $this->pdo->prepare("
                SELECT pr.*, pt.required_reviewer_role, pt.sequence_order
                FROM plan_reviews pr 
                JOIN plan_types pt ON pr.plan_type_id = pt.id 
                WHERE pr.id = ? AND pr.reviewer_id = ?
            ");
            $stmt->execute([$plan_review_id, $reviewer_id]);
            $review = $stmt->fetch();
            
            if (!$review) {
                return ['success' => false, 'message' => 'Review not found or not assigned to you.'];
            }
            
            // Check if previous reviews in sequence are completed (sequential workflow)
            if ($this->isSequentialWorkflowEnabled()) {
                $can_start = $this->canStartReview($review['application_id'], $review['sequence_order']);
                if (!$can_start) {
                    return ['success' => false, 'message' => 'Cannot start review. Previous reviews must be completed first.'];
                }
            }
            
            // Start the review
            $stmt = $this->pdo->prepare("
                UPDATE plan_reviews 
                SET status = 'In_Review', started_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$plan_review_id]);
            
            return ['success' => true, 'message' => 'Review started successfully.'];
        } catch (PDOException $e) {
            error_log("Error starting review: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error starting review.'];
        }
    }
    
    /**
     * Complete a plan review
     */
    public function completeReview($plan_review_id, $status, $review_notes, $compliance_items = null, $non_compliance_details = null) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE plan_reviews 
                SET status = ?, completed_at = NOW(), review_notes = ?, 
                    compliance_items = ?, non_compliance_details = ?
                WHERE id = ?
            ");
            $stmt->execute([$status, $review_notes, 
                           $compliance_items ? json_encode($compliance_items) : null,
                           $non_compliance_details ? json_encode($non_compliance_details) : null,
                           $plan_review_id]);
            
            // If this was the last review in sequence, update application status
            $this->checkAndUpdateApplicationStatus($plan_review_id);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error completing review: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if sequential workflow is enabled
     */
    private function isSequentialWorkflowEnabled() {
        try {
            $stmt = $this->pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'sequential_review_enforced'");
            $stmt->execute();
            $result = $stmt->fetch();
            return $result && $result['setting_value'] === 'true';
        } catch (PDOException $e) {
            return true; // Default to enabled
        }
    }
    
    /**
     * Check if a review can be started based on sequential workflow
     */
    private function canStartReview($application_id, $sequence_order) {
        try {
            // If this is the first review (sequence_order 1), it can always start
            if ($sequence_order <= 1) {
                return true;
            }
            
            // Check if all previous reviews are completed
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as pending_count
                FROM plan_reviews pr 
                JOIN plan_types pt ON pr.plan_type_id = pt.id 
                WHERE pr.application_id = ? 
                AND pt.sequence_order < ? 
                AND pr.status NOT IN ('Approved', 'Rejected')
            ");
            $stmt->execute([$application_id, $sequence_order]);
            $result = $stmt->fetch();
            
            return $result['pending_count'] == 0;
        } catch (PDOException $e) {
            error_log("Error checking review sequence: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check and update application status based on review progress
     */
    private function checkAndUpdateApplicationStatus($plan_review_id) {
        try {
            // Get application ID from plan review
            $stmt = $this->pdo->prepare("SELECT application_id FROM plan_reviews WHERE id = ?");
            $stmt->execute([$plan_review_id]);
            $result = $stmt->fetch();
            
            if (!$result) return;
            
            $application_id = $result['application_id'];
            
            // Check status of all plan reviews for this application
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_reviews,
                    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
                    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
                    SUM(CASE WHEN status = 'Revision_Required' THEN 1 ELSE 0 END) as revision_count
                FROM plan_reviews 
                WHERE application_id = ?
            ");
            $stmt->execute([$application_id]);
            $status_summary = $stmt->fetch();
            
            $new_status = '';
            
            if ($status_summary['rejected_count'] > 0 || $status_summary['revision_count'] > 0) {
                $new_status = 'For_Revision';
            } elseif ($status_summary['approved_count'] == $status_summary['total_reviews']) {
                $new_status = 'For_Payment'; // All reviews approved, ready for payment
            } else {
                $new_status = 'Plan_Review'; // Still in review process
            }
            
            // Update application status
            if ($new_status) {
                $stmt = $this->pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $application_id]);
            }
            
        } catch (PDOException $e) {
            error_log("Error updating application status: " . $e->getMessage());
        }
    }
    
    /**
     * Create workflow tracking entry
     */
    private function createWorkflowEntry($plan_review_id, $reviewer_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT pr.application_id, pt.name as stage_name, pt.sequence_order
                FROM plan_reviews pr 
                JOIN plan_types pt ON pr.plan_type_id = pt.id 
                WHERE pr.id = ?
            ");
            $stmt->execute([$plan_review_id]);
            $review_info = $stmt->fetch();
            
            if ($review_info) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO workflow_tracking (application_id, stage_name, stage_order, assigned_to, status) 
                    VALUES (?, ?, ?, ?, 'Pending')
                ");
                $stmt->execute([
                    $review_info['application_id'],
                    $review_info['stage_name'],
                    $review_info['sequence_order'],
                    $reviewer_id
                ]);
            }
        } catch (PDOException $e) {
            error_log("Error creating workflow entry: " . $e->getMessage());
        }
    }
    
    /**
     * Get available reviewers for a specific role
     */
    public function getAvailableReviewers($required_role) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.*, 
                       COUNT(pr.id) as current_workload,
                       u.license_number,
                       u.license_expiry
                FROM users u 
                LEFT JOIN plan_reviews pr ON u.id = pr.reviewer_id AND pr.status IN ('Pending', 'In_Review')
                WHERE u.role = ? AND u.is_active = 1
                AND (u.license_expiry IS NULL OR u.license_expiry > CURDATE())
                GROUP BY u.id
                ORDER BY current_workload ASC, u.full_name ASC
            ");
            $stmt->execute([$required_role]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting available reviewers: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get reviewer workload statistics
     */
    public function getReviewerWorkload($reviewer_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_assigned,
                    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status = 'In_Review' THEN 1 ELSE 0 END) as in_review_count,
                    SUM(CASE WHEN status = 'In_Review' AND due_date < NOW() THEN 1 ELSE 0 END) as overdue_count,
                    AVG(CASE WHEN completed_at IS NOT NULL THEN DATEDIFF(completed_at, assigned_at) END) as avg_completion_days
                FROM plan_reviews 
                WHERE reviewer_id = ?
            ");
            $stmt->execute([$reviewer_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error getting reviewer workload: " . $e->getMessage());
            return null;
        }
    }
}
?>