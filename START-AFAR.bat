@echo off
title AFAR - Start Servers
echo ============================================
echo   AFAR - Annual Faculty Appraisal ^& Review
echo   Starting Apache and MySQL...
echo ============================================
echo.

REM ---- Start MySQL if not already running ----
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I "mysqld.exe" >NUL
if errorlevel 1 (
    echo [1/2] Starting MySQL...
    start "AFAR MySQL" /min "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini"
    timeout /t 5 /nobreak >NUL
) else (
    echo [1/2] MySQL already running.
)

REM ---- Start Apache if not already running ----
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I "httpd.exe" >NUL
if errorlevel 1 (
    echo [2/2] Starting Apache...
    start "AFAR Apache" /min "C:\xampp\apache\bin\httpd.exe" -f "C:\xampp\apache\conf\httpd.conf"
    timeout /t 4 /nobreak >NUL
) else (
    echo [2/2] Apache already running.
)

echo.
echo Opening AFAR in your browser...
start "" "http://localhost/com-erp/public"
echo.
echo Done. You can close this window.
timeout /t 5 /nobreak >NUL
exit
