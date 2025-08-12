@echo off
echo ========================================
echo    ABSEN MANDIRI - LOCAL DEPLOYMENT
echo ========================================

echo.
echo Step 1: Checking XAMPP Services...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo ✅ MySQL is running
) else (
    echo ❌ MySQL is not running
    echo Please start MySQL in XAMPP Control Panel
    pause
    exit /b 1
)

tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo ✅ Apache is running
) else (
    echo ❌ Apache is not running
    echo Please start Apache in XAMPP Control Panel
    pause
    exit /b 1
)

echo.
echo Step 2: Testing Database...
php test_app.php
if %ERRORLEVEL% NEQ 0 (
    echo ❌ Database test failed
    pause
    exit /b 1
)

echo.
echo Step 3: Opening Application...
echo.
echo Available URLs:
echo 1. Login Page: http://localhost/Absen%%20Mandiri/login.php
echo 2. Test App: http://localhost/Absen%%20Mandiri/test_app.php
echo 3. Test Connection: http://localhost/Absen%%20Mandiri/test_connection.php
echo.
echo Login Credentials:
echo - Admin: admin / admin123
echo - User: user / user123
echo.

start "" "http://localhost/Absen%20Mandiri/login.php"

echo ✅ Application deployed successfully!
echo.
echo If you see any errors:
echo 1. Make sure XAMPP services are running (green status)
echo 2. Run: php fix_login.php
echo 3. Check error.log for details
echo.
pause 