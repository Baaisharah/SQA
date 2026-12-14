@echo off
rem Removes the labelled capacity test rows added by capacity-seed.bat. Output: tools\capacity-log.txt
cd /d "%~dp0.."
php tools\capacity-data.php --remove --yes > tools\capacity-log.txt 2>&1
echo ALL DONE >> tools\capacity-log.txt
