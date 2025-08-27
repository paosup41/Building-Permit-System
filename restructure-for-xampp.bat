@echo off
echo =====================================
echo XAMPP Project Restructure Script
echo Moving all src contents to root directory
echo =====================================
echo.

REM Check if src directory exists
if not exist "src" (
    echo ERROR: src directory not found
    echo This script must be run from the project root directory
    pause
    exit /b 1
)

echo Moving files and directories from src to root...

REM Move all directories
if exist "src\admin" (
    if exist "admin" rmdir /s /q "admin"
    move "src\admin" "admin"
    echo Moved: admin directory
)

if exist "src\applicant" (
    if exist "applicant" rmdir /s /q "applicant"
    move "src\applicant" "applicant"
    echo Moved: applicant directory
)

if exist "src\assets" (
    if exist "assets" rmdir /s /q "assets"
    move "src\assets" "assets"
    echo Moved: assets directory
)

if exist "src\auth" (
    if exist "auth" rmdir /s /q "auth"
    move "src\auth" "auth"
    echo Moved: auth directory
)

if exist "src\includes" (
    if exist "includes" rmdir /s /q "includes"
    move "src\includes" "includes"
    echo Moved: includes directory
)

if exist "src\pages" (
    if exist "pages" rmdir /s /q "pages"
    move "src\pages" "pages"
    echo Moved: pages directory
)

REM Move all PHP files
for %%f in (src\*.php) do (
    if exist "%%~nxf" del "%%~nxf"
    move "%%f" "."
    echo Moved: %%~nxf
)

REM Remove empty src directory
if exist "src" (
    rmdir "src" 2>nul
    if exist "src" (
        echo WARNING: src directory not empty, could not remove
    ) else (
        echo Removed: empty src directory
    )
)

echo.
echo =====================================
echo Project restructure completed!
echo =====================================
echo.
echo New structure optimized for XAMPP:
echo - All application files are now in the root directory
echo - Copy this entire folder to C:\xampp\htdocs\permit-system\
echo - No more src subfolder needed
echo.
echo Next steps:
echo 1. Run install-xampp.bat to complete XAMPP setup
echo 2. Create database in phpMyAdmin
echo 3. Initialize database with init_db.php
echo.
pause