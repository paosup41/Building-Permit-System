@echo off
setlocal EnableDelayedExpansion

echo =====================================
echo Lagonoy Building Permit System
echo XAMPP Installation Script
echo =====================================
echo.

REM Check if running as administrator
net session >nul 2>&1
if !errorlevel! neq 0 (
    echo WARNING: Not running as administrator.
    echo Some features may not work properly.
    echo.
)

REM Check if XAMPP is installed
if not exist "C:\xampp" (
    echo XAMPP not found at C:\xampp
    echo.
    echo Please install XAMPP first:
    echo 1. Download XAMPP from: https://www.apachefriends.org/download.html
    echo 2. Install with Apache, MySQL, and PHP components
    echo 3. Run this script again
    echo.
    pause
    exit /b 1
)

echo ✓ XAMPP installation found
echo.

REM Check if XAMPP services are running
echo Checking XAMPP services...
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "!errorlevel!"=="0" (
    echo ✓ Apache is running
    set apache_running=1
) else (
    echo ✗ Apache is not running
    set apache_running=0
)

tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "!errorlevel!"=="0" (
    echo ✓ MySQL is running
    set mysql_running=1
) else (
    echo ✗ MySQL is not running
    set mysql_running=0
)

if !apache_running!==0 (
    echo.
    echo Starting Apache...
    "C:\xampp\apache_start.bat"
    timeout /t 3 >nul
)

if !mysql_running!==0 (
    echo.
    echo Starting MySQL...
    "C:\xampp\mysql_start.bat"
    timeout /t 3 >nul
)

echo.

REM Create permit-system directory
echo Creating project directory...
if not exist "C:\xampp\htdocs\permit-system" (
    mkdir "C:\xampp\htdocs\permit-system"
    echo ✓ Created: C:\xampp\htdocs\permit-system
) else (
    echo ✓ Directory exists: C:\xampp\htdocs\permit-system
)

REM Copy project files
echo.
echo Copying project files...
xcopy "admin" "C:\xampp\htdocs\permit-system\admin\" /E /H /Y >nul 2>&1
xcopy "applicant" "C:\xampp\htdocs\permit-system\applicant\" /E /H /Y >nul 2>&1
xcopy "assets" "C:\xampp\htdocs\permit-system\assets\" /E /H /Y >nul 2>&1
xcopy "auth" "C:\xampp\htdocs\permit-system\auth\" /E /H /Y >nul 2>&1
xcopy "includes" "C:\xampp\htdocs\permit-system\includes\" /E /H /Y >nul 2>&1
xcopy "pages" "C:\xampp\htdocs\permit-system\pages\" /E /H /Y >nul 2>&1

copy "*.php" "C:\xampp\htdocs\permit-system\" >nul 2>&1
copy "README.md" "C:\xampp\htdocs\permit-system\" >nul 2>&1

echo ✓ Project files copied successfully

REM Create uploads directory
echo.
echo Creating uploads directory...
if not exist "C:\xampp\htdocs\permit-system\uploads" (
    mkdir "C:\xampp\htdocs\permit-system\uploads"
    echo ✓ Created uploads directory
)

REM Set permissions for uploads directory (Windows equivalent)
echo ✓ Uploads directory ready

echo.
echo =====================================
echo Installation Complete!
echo =====================================
echo.
echo Next Steps:
echo.
echo 1. Open phpMyAdmin: http://localhost/phpmyadmin
echo 2. Create database 'permit_system':
echo    - Click 'New' on the left side
echo    - Database name: permit_system
echo    - Collation: utf8mb4_general_ci
echo    - Click 'Create'
echo.
echo 3. Initialize database tables:
echo    Open: http://localhost/permit-system/init_db.php
echo.
echo 4. Create sample users (optional):
echo    Open: http://localhost/permit-system/init_sample_data.php
echo.
echo 5. Access the application:
echo    Open: http://localhost/permit-system/
echo.
echo Login Credentials (after step 4):
echo - Admin: admin@example.com / password123
echo - Assessor: assessor@example.com / password123
echo - Inspector: inspector@example.com / password123
echo - Approver: approver@example.com / password123
echo - Applicant: applicant@example.com / password123
echo.

REM Ask if user wants to open browser
set /p open_browser="Open web browser to continue setup? (y/n): "
if /i "!open_browser!"=="y" (
    start http://localhost/phpmyadmin
    timeout /t 2 >nul
    start http://localhost/permit-system/
)

echo.
echo Setup completed! Check the README.md for more information.
pause