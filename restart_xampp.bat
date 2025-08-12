@echo off
echo Restarting XAMPP Services...

echo Stopping existing services...
taskkill /f /im mysqld.exe 2>nul
taskkill /f /im httpd.exe 2>nul
taskkill /f /im apache.exe 2>nul

echo Waiting 3 seconds...
timeout /t 3 /nobreak >nul

echo Starting XAMPP Control Panel...
start "" "C:\xampp\xampp-control.exe"

echo.
echo Please:
echo 1. Start Apache service
echo 2. Start MySQL service
echo 3. Wait for both services to show green status
echo 4. Then run: php fix_login.php
echo.
pause 