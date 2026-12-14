@echo off
rem Runs the PHPUnit suite only. Output: tools\phpunit-log.txt
cd /d "%~dp0.."
git status --short > tools\phpunit-log.txt 2>&1
git branch --show-current >> tools\phpunit-log.txt 2>&1
php vendor\phpunit\phpunit\phpunit >> tools\phpunit-log.txt 2>&1
echo ALL DONE >> tools\phpunit-log.txt
