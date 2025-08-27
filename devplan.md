Here is a well-structured database schema, user flow, and development plan for the Lagonoy Building Permit System using a PHP, JavaScript, and MySQL stack, ensuring it's compliant with Philippine regulations.

🗄️ Database Schema (MySQL)
This schema is designed to handle all the necessary information for a building permit application process, from initial submission to final approval, as required by the National Building Code of the Philippines (PD 1096).

SQL

-- Users Table: Stores both applicants and municipal staff
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL, -- Hashed password
  `role` ENUM('applicant', 'admin', 'assessor', 'inspector', 'approver') NOT NULL DEFAULT 'applicant',
  `contact_number` VARCHAR(20) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Projects Table: Holds specific details about the construction project
CREATE TABLE `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `applicant_id` INT NOT NULL,
  `project_name` VARCHAR(255) NOT NULL,
  `scope_of_work` TEXT NOT NULL,
  `location_address` TEXT NOT NULL,
  `lot_owner` VARCHAR(255) NOT NULL,
  `floor_area_sqm` DECIMAL(10,2) NOT NULL,
  `number_of_storeys` INT NOT NULL,
  `estimated_cost` DECIMAL(15,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`applicant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Applications Table: The main table tracking the status of each permit application
CREATE TABLE `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_number` VARCHAR(50) NOT NULL UNIQUE, -- e.g., BP-2025-08-0001
  `project_id` INT NOT NULL,
  `status` ENUM('Draft', 'Submitted', 'For Review', 'For Revision', 'For Payment', 'Paid', 'For Inspection', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft',
  `submitted_at` TIMESTAMP NULL,
  `approved_at` TIMESTAMP NULL,
  `remarks` TEXT NULL, -- Notes from municipal staff for revisions or rejection
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
);

-- Documents Table: Manages all required file uploads for an application
CREATE TABLE `application_documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `document_type` VARCHAR(255) NOT NULL, -- e.g., 'TCT', 'Tax Declaration', 'Architectural Plans'
  `file_path` VARCHAR(255) NOT NULL,
  `status` ENUM('Uploaded', 'Verified', 'Rejected') NOT NULL DEFAULT 'Uploaded',
  `rejection_reason` TEXT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
);

-- Payments Table: Tracks fees and official receipts
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `assessed_amount` DECIMAL(15,2) NOT NULL,
  `or_number` VARCHAR(100) NULL, -- Official Receipt Number
  `payment_date` DATE NULL,
  `proof_of_payment_path` VARCHAR(255) NULL,
  `status` ENUM('Pending', 'Paid', 'Verified') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
);

-- Inspections Table: Manages inspection scheduling and results
CREATE TABLE `inspections` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `inspector_id` INT NOT NULL,
  `scheduled_date` DATETIME NOT NULL,
  `status` ENUM('Scheduled', 'Completed', 'Passed', 'Failed') NOT NULL DEFAULT 'Scheduled',
  `remarks` TEXT NULL,
  `completed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`inspector_id`) REFERENCES `users`(`id`)
);
➡️ User Flow
This outlines the step-by-step journey for applicants and municipal staff.

1. Applicant Flow
Register/Login: The applicant creates an account or logs in.

Dashboard: Views a list of their past and current applications.

Start Application: Fills out a multi-page form with project details (Project Info, Owner Info, etc.).

Upload Documents: Uploads all required files (e.g., land title, tax declaration, blueprints).

Submit for Review: Submits the completed application. The status changes to 'Submitted'.

Receive Feedback: Gets email or in-app notifications if the application is 'For Revision' or has been assessed and is now 'For Payment'.

Settle Payment: Views the assessed fees, pays them at the municipal hall or designated bank, and uploads the proof of payment.

Await Inspection: Receives a notification for the scheduled site inspection.

Get Final Result: Is notified whether the application is 'Approved' or 'Rejected'.

Download Permit: If approved, downloads the digital copy of the Building Permit.

2. Municipal Staff Flow
Login: Staff logs in with their credentials and sees a dashboard based on their role.

Admin/Receiving Clerk (admin):

Sees all 'Submitted' applications.

Checks for document completeness. If okay, changes status to 'For Review'. If not, changes to 'For Revision' with notes.

Assessor (assessor):

Sees all 'For Review' applications.

Reviews technical details and plans.

Calculates all required fees and inputs them into the system.

Changes the status to 'For Payment'.

Treasurer/Cashier (admin or other role):

Verifies the uploaded proof of payment.

If valid, updates the payment status and changes the application status to 'For Inspection'.

Inspector (inspector):

Sees applications ready 'For Inspection'.

Schedules and conducts the site inspection.

Updates the inspection record with the result ('Passed' or 'Failed') and remarks.

Building Official (approver):

Sees all applications that have 'Passed' inspection.

Conducts the final review.

Approves or rejects the application. If approved, the status changes to 'Approved' and the system generates the permit.

💻 Development Phases
This phased approach breaks down the project into manageable milestones.

Phase 1: Foundation & Database Setup
Goal: Establish the core structure of the application.

Tasks:

Set up the project folder structure (/includes, /assets, /admin, etc.).

Write the PHP script for a secure database connection (db_connect.php).

Create all the database tables using the schema above.

Build a simple routing mechanism to handle different pages.

Phase 2: Applicant Core Functionality
Goal: Build the complete application submission process for the public.

Tasks:

Develop the user registration and login system using PHP sessions.

Create the multi-step PHP form for new applications.

Implement the file upload functionality with server-side validation.

Build the applicant dashboard to display application history and statuses.

Phase 3: Municipal Staff Workflow
Goal: Create the backend system for LGU staff to manage applications.

Tasks:

Build the secure login for staff members.

Implement role-based access control to show different dashboards for different roles.

Develop the interfaces for reviewing documents, assessing fees, verifying payments, and recording inspection results.

Create the functionality to update application statuses and add remarks.

Phase 4: Frontend & User Experience
Goal: Improve the user interface and add client-side interactivity.

Tasks:

Apply CSS for clean and responsive styling.

Use vanilla JavaScript for client-side form validation to provide instant feedback.

Implement AJAX (fetch() API) for small features like checking an email's availability or updating a status without a full page reload.

Develop an in-app notification system.

Phase 5: Final Features & Deployment
Goal: Add advanced features and prepare the system for launch.

Tasks:

Integrate a PHP library (like FPDF or TCPDF) to dynamically generate the official Building Permit as a PDF upon approval.

Implement security measures (e.g., protection against SQL injection, XSS).

Conduct thorough testing of all user flows.

Deploy the application to a web server.