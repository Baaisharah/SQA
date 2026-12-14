@echo off
rem Pulls the latest changes and re-checks Module 2 (tests, measurements, concurrency). Output: tools\pull-check-log.txt
cd /d "%~dp0.."
set OUT=tools\pull-check-log.txt
echo Suka Dessert - pull and check > %OUT%
echo Started: %DATE% %TIME% >> %OUT%
echo. >> %OUT%
echo ===== GIT: CURRENT BRANCH AND STATUS BEFORE ===== >> %OUT%
git branch --show-current >> %OUT% 2>&1
git status --short --branch >> %OUT% 2>&1
echo. >> %OUT%
echo ===== GIT FETCH ===== >> %OUT%
git fetch origin >> %OUT% 2>&1
echo. >> %OUT%
echo ===== GIT PULL (fast-forward only) ===== >> %OUT%
git pull --ff-only >> %OUT% 2>&1
echo. >> %OUT%
echo ===== GIT STATE AFTER ===== >> %OUT%
git log --oneline --decorate -8 >> %OUT% 2>&1
echo --- origin/main --- >> %OUT%
git log --oneline -3 origin/main >> %OUT% 2>&1
echo --- ahead/behind origin/main (left=this branch, right=main) --- >> %OUT%
git rev-list --left-right --count HEAD...origin/main >> %OUT% 2>&1
git status --short --branch >> %OUT% 2>&1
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
echo ===== CONCURRENCY 8 workers x 3 ===== >> %OUT%
php tools\concurrency-module2.php --workers=8 --each=3 --yes >> %OUT% 2>&1
echo. >> %OUT%
echo Finished: %DATE% %TIME% >> %OUT%
echo ALL DONE >> %OUT%
echo Finished. Results saved in %OUT%. You can close this window.
pause
