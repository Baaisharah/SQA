@echo off
rem Stops the test server on port 8090 and removes the temporary QA accounts and QA- test batches
cd /d "%~dp0.."
for /f "tokens=5" %%a in ('netstat -ano ^| findstr :8090 ^| findstr LISTENING') do taskkill /PID %%a /F >nul 2>&1
php tools\qa-clean.php > tools\qa-clean-log.txt 2>&1
echo Cleanup finished.
