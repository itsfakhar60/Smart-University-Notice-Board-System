@echo off
setlocal ENABLEDELAYEDEXPANSION

rem Paths
set PHP_EXE=C:\xampp\php\php.exe
set SCRIPT=C:\xampp\htdocs\notice\cron\activate_notices.php
set LOG=C:\xampp\htdocs\notice\logs\cron.log
set STARTIN=C:\xampp\htdocs\notice

rem Ensure log directory exists
if not exist "C:\xampp\htdocs\notice\logs" mkdir "C:\xampp\htdocs\notice\logs"

rem Timestamp
for /f "tokens=1-3 delims=/:. " %%a in ("%date% %time%") do set TS=%date% %time%
echo [!TS!] Starting activator >> "%LOG%"

rem Run PHP script with explicit start-in and timezone; capture stdout and stderr
pushd "%STARTIN%"
"%PHP_EXE%" -d date.timezone=Asia/Karachi -f "%SCRIPT%" >> "%LOG%" 2>&1
set EXITCODE=%ERRORLEVEL%
popd

echo [!TS!] Finished activator with exit code %EXITCODE% >> "%LOG%"

endlocal
