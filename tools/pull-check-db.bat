@echo off
rem Checks the MySQL connection and which migrations are pending (nothing is changed). Output: tools\pull-check-db-log.txt
cd /d "%~dp0.."
set OUT=tools\pull-check-db-log.txt
echo DB check > %OUT%
echo Started: %DATE% %TIME% >> %OUT%
echo ===== MIGRATION STATUS ===== >> %OUT%
php artisan migrate:status >> %OUT% 2>&1
echo. >> %OUT%
echo ===== MIGRATE --PRETEND (SQL that would run, nothing executed) ===== >> %OUT%
php artisan migrate --pretend >> %OUT% 2>&1
echo. >> %OUT%
echo Finished: %DATE% %TIME% >> %OUT%
echo ALL DONE >> %OUT%
