@echo off
rem Applies the pending migrations from the pulled commits, then re-runs the Module 2 measurement and concurrency checks. Output: tools\pull-check-run-log.txt
cd /d "%~dp0.."
set OUT=tools\pull-check-run-log.txt
echo Run check > %OUT%
echo Started: %DATE% %TIME% >> %OUT%
echo ===== MIGRATE ===== >> %OUT%
php artisan migrate --force >> %OUT% 2>&1
echo. >> %OUT%
echo ===== MIGRATION STATUS ===== >> %OUT%
php artisan migrate:status >> %OUT% 2>&1
echo. >> %OUT%
echo ===== PHPUNIT ===== >> %OUT%
php vendor\phpunit\phpunit\phpunit >> %OUT% 2>&1
echo. >> %OUT%
echo ===== MEASURE current data ===== >> %OUT%
php tools\measure-module2.php --runs=5 >> %OUT% 2>&1
echo. >> %OUT%
echo ===== MEASURE 500 rows ===== >> %OUT%
php tools\measure-module2.php --rows=500 --runs=5 --yes >> %OUT% 2>&1
echo. >> %OUT%
echo ===== MEASURE 5000 rows ===== >> %OUT%
php tools\measure-module2.php --rows=5000 --runs=5 --yes >> %OUT% 2>&1
echo. >> %OUT%
echo ===== CONCURRENCY 8 workers x 3 ===== >> %OUT%
php tools\concurrency-module2.php --workers=8 --each=3 --yes >> %OUT% 2>&1
echo. >> %OUT%
echo ===== CONCURRENCY 10 workers x 5 ===== >> %OUT%
php tools\concurrency-module2.php --workers=10 --each=5 --yes >> %OUT% 2>&1
echo. >> %OUT%
echo Finished: %DATE% %TIME% >> %OUT%
echo ALL DONE >> %OUT%
