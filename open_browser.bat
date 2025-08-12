@echo off
echo Opening Absen Mandiri in browser...

echo.
echo Available URLs:
echo 1. Login Page: http://localhost/Absen%%20Mandiri/login.php
echo 2. Test Connection: http://localhost/Absen%%20Mandiri/test_connection.php
echo 3. Test Login: http://localhost/Absen%%20Mandiri/test_login.php
echo.

echo Opening login page...
start "" "http://localhost/Absen%20Mandiri/login.php"

echo.
echo Login Credentials:
echo Admin: admin / admin123
echo User: user / user123
echo.
pause 