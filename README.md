# Lagonoy Building Permit System

A web-based application for processing building permits in compliance with Philippine regulations, specifically the National Building Code of the Philippines (PD 1096).

## Project Overview

This system streamlines the process of applying for building permits in Lagonoy, making it easier for residents and businesses to obtain the necessary permits for construction projects. The system implements a simplified workflow with multiple user roles: Applicants and various staff members (Admin, Assessor, Inspector, Approver).

## Features

- Online application submission with multi-step wizard form
- Document upload and management system
- Real-time application status tracking
- Payment processing integration
- Inspection scheduling and result recording
- Digital permit issuance
- Role-based access control
- Enhanced review system with specialized plan routing
- Compliance feedback system
- User management interface

## Technology Stack

- **Backend**: PHP 8.1+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML, CSS, JavaScript with modern UI/UX design
- **Server**: Apache (via XAMPP)
- **Development Environment**: XAMPP

## System Requirements

- XAMPP (Apache, MySQL, PHP 8.1+)
- Web browser (Chrome, Firefox, Safari, Edge)
- Minimum 2GB RAM
- 500MB free disk space

## 🚀 Quick Installation

### Option 1: Automated Installation (Recommended)

1. **Download and Install XAMPP:**
   - Download from: https://www.apachefriends.org/download.html
   - Install with Apache, MySQL, and PHP components

2. **Run the Installation Script:**
   - Double-click `install.bat` in the project folder
   - Follow the on-screen instructions
   - The script will automatically:
     - Copy files to XAMPP directory
     - Create necessary folders
     - Guide you through database setup

3. **Complete Database Setup:**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create database: `permit_system`
   - Initialize tables: http://localhost/permit-system/init_db.php
   - Create sample data: http://localhost/permit-system/init_sample_data.php

4. **Access the Application:**
   - Open: http://localhost/permit-system/

### Option 2: Manual Installation

1. **Install XAMPP and Start Services:**
   - Open XAMPP Control Panel
   - Start **Apache** and **MySQL** services

2. **Copy Project Files:**
   - Copy all project files to: `C:\xampp\htdocs\permit-system\`

3. **Create Database:**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create new database: `permit_system`
   - Collation: `utf8mb4_general_ci`

4. **Initialize Database:**
   - Access: http://localhost/permit-system/init_db.php
   - This will create all necessary tables

5. **Initialize Sample Data (Optional):**
   - Access: http://localhost/permit-system/init_sample_data.php
   - Creates test users and sample applications

6. **Access the Application:**
   - Open: http://localhost/permit-system/

## User Roles and Credentials

After initializing sample data, you can use the following credentials:

- **Admin**: admin@example.com / password123
- **Assessor**: assessor@example.com / password123
- **Inspector**: inspector@example.com / password123
- **Approver**: approver@example.com / password123
- **Applicant**: applicant@example.com / password123

**Access URL:** http://localhost/permit-system/

## 🔧 Troubleshooting

### Common Issues

1. **"Database connection failed"**
   - Ensure XAMPP MySQL service is running
   - Check database name is `permit_system`
   - Verify database exists in phpMyAdmin

2. **"Page not found" or 404 errors**
   - Check file paths in browser URL
   - Ensure all files are in `C:\xampp\htdocs\permit-system\`
   - Verify Apache service is running

3. **PHP errors or blank pages**
   - Check XAMPP PHP version (recommended: 8.1+)
   - Enable error reporting in php.ini if needed
   - Check Apache error logs in XAMPP

4. **File upload issues**
   - Check `upload_max_filesize` in php.ini
   - Ensure `uploads` folder has write permissions
   - Verify `uploads` directory exists

### XAMPP Control Panel Issues

1. **Port conflicts (Apache)**
   - Change Apache port from 80 to 8080 in XAMPP config
   - Access via: `http://localhost:8080/permit-system/`

2. **MySQL port conflicts**
   - Change MySQL port from 3306 to 3307 in XAMPP config
   - No code changes needed

## 📊 Database Schema

The system uses the following tables:

1. `users` - Stores all user types (applicants and staff)
2. `projects` - Holds specific details about construction projects
3. `applications` - Main table tracking permit application status
4. `application_documents` - Manages required file uploads
5. `payments` - Tracks fees and official receipts
6. `inspections` - Manages inspection scheduling and results
7. `plan_types` - Different types of building plans (enhanced schema)
8. `plan_reviews` - Specialized plan review workflow
9. `compliance_feedback` - Detailed compliance feedback system

## 👥 User Flows

### Applicant Flow
1. Register/Login
2. Dashboard (view past and current applications)
3. Start Application (multi-page form with project details)
4. Upload Documents
5. Submit for Review
6. Receive Feedback
7. Settle Payment
8. Await Inspection
9. Get Final Result
10. Download Permit

### Staff Flow (Admin, Assessor, Inspector, Approver)
1. Login
2. Dashboard with overview statistics
3. Manage applications through records page
4. View and manage schedules
5. Manage users (admin only)
6. Review and update application statuses
7. Provide specialized feedback

## 🎨 Features

### Login Screen
- Split-screen layout with image
- Bayan ng Lagonoy seal/logo
- Department selection dropdown
- Clean, modern form design

### Admin Interface
- Two-column layout with sidebar
- Branding with logo and department name
- Navigation menu with icons
- Content header with user greeting
- Responsive design for mobile devices

### Application System
- Wizard-based application form
- Owner and property information sections
- Construction details
- Document upload management
- Status tracking and notifications

## 📝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a pull request

## 📜 License

This project is licensed under the MIT License.

## 📞 Contact

For any questions or issues, please open an issue in the repository.

---

**Lagonoy Building Permit System** - Streamlining permit applications for the Municipality of Lagonoy, Camarines Sur, Philippines.
- ✅ Created admin layout with sidebar navigation
- ✅ Implemented wizard-based application form
- ✅ Built dashboard pages (overview, records, schedules)
- ✅ Added responsive design for all screen sizes

### Phase 6: Simplification and Refinement
- ✅ Made new login page the default page
- ✅ Simplified user roles to only Applicant and Admin
- ✅ Created user management page for admins
- ✅ Updated registration to only allow two roles
- ✅ Removed unused pages and consolidated functionality
- ✅ Implemented proper navigation between pages

## Database Schema

The system uses the following tables:

1. `users` - Stores both applicants and admin users
2. `projects` - Holds specific details about the construction project
3. `applications` - The main table tracking the status of each permit application
4. `application_documents` - Manages all required file uploads for an application
5. `payments` - Tracks fees and official receipts
6. `inspections` - Manages inspection scheduling and results

## User Flows

### Applicant Flow
1. Register/Login
2. Dashboard (view past and current applications)
3. Start Application (multi-page form with project details)
4. Upload Documents
5. Submit for Review
6. Receive Feedback
7. Settle Payment
8. Await Inspection
9. Get Final Result
10. Download Permit

### Admin Flow
1. Login
2. Dashboard with overview statistics
3. Manage applications through records page
4. View and manage schedules
5. Manage users (add/delete)
6. Review and update application statuses

## New Features Based on Design

### Login Screen
- Split-screen layout with image on the right
- Bayan ng Lagonoy seal/logo
- Department selection dropdown
- Clean, modern form design

### Admin Layout
- Two-column layout with sidebar on the left
- Branding with logo and department name
- Navigation menu with icons (Overview, Records, Schedules, Users)
- Content header with user greeting and search bar
- Responsive design for mobile devices

### Dashboard Pages
- Overview page with statistics and summary cards
- All Records page with tabbed interface
- Schedules page with calendar view
- User Management page for admin accounts
- Data tables with status indicators

### Application Form
- Wizard-based form with 3 steps
- Owner Information section
- Property Information section
- Construction details section
- Navigation between steps
- Form validation and submission

## Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a pull request

## License

This project is licensed under the MIT License.

## Contact

For any questions or issues, please open an issue in the repository.
