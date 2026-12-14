@echo off
rem Reports capacity data, indexes and foreign keys (changes nothing). Output: tools\capacity-log.txt
cd /d "%~dp0.."
php tools\capacity-data.php > tools\capacity-log.txt 2>&1
echo ALL DONE >> tools\capacity-log.txt
