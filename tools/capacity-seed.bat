@echo off
rem Adds 500 labelled capacity suppliers, raw materials and purchase orders. Output: tools\capacity-log.txt
cd /d "%~dp0.."
php tools\capacity-data.php --seed --yes > tools\capacity-log.txt 2>&1
echo ALL DONE >> tools\capacity-log.txt
