@echo off
rem Builds an upload package for InfinityFree in C:\Users\dhooo\SQA-deploy (the project folder itself is not changed).
rem Output log: tools\deploy-build-log.txt
setlocal
set SRC=%~dp0..
for %%I in ("%SRC%") do set SRC=%%~fI
set OUTROOT=%USERPROFILE%\SQA-deploy
set DST=%OUTROOT%\htdocs
set LOG=%SRC%\tools\deploy-build-log.txt
echo Deploy build started %DATE% %TIME% > "%LOG%"

if exist "%OUTROOT%" rmdir /s /q "%OUTROOT%"
mkdir "%DST%"

echo ===== COPY PROJECT ===== >> "%LOG%"
robocopy "%SRC%" "%DST%" /E /NFL /NDL /NJH /NP /XD .git .github node_modules tests tools legacy docs .phpunit.cache vendor .vscode .idea /XF .env .env.* phpunit.xml *.sql *.log MODULE1_RECOVERY.md >> "%LOG%" 2>&1

echo ===== COMPOSER (production only, no optimized classmap) ===== >> "%LOG%"
cd /d "%DST%"
call composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts >> "%LOG%" 2>&1
call composer dump-autoload --no-dev --no-scripts >> "%LOG%" 2>&1

echo ===== CLEAN CACHES ===== >> "%LOG%"
del /q "%DST%\bootstrap\cache\*.php" 2>nul
del /q "%DST%\storage\framework\views\*" 2>nul
del /q "%DST%\storage\framework\sessions\*" 2>nul
del /q "%DST%\storage\framework\cache\data\*" 2>nul
for /d %%D in ("%DST%\storage\framework\cache\data\*") do rmdir /s /q "%%D"
del /q "%DST%\storage\logs\*" 2>nul
if not exist "%DST%\storage\framework\views" mkdir "%DST%\storage\framework\views"
if not exist "%DST%\storage\framework\sessions" mkdir "%DST%\storage\framework\sessions"
if not exist "%DST%\storage\framework\cache\data" mkdir "%DST%\storage\framework\cache\data"
if not exist "%DST%\storage\logs" mkdir "%DST%\storage\logs"
if not exist "%DST%\bootstrap\cache" mkdir "%DST%\bootstrap\cache"

echo ===== ROOT .htaccess (sends every request to public/) ===== >> "%LOG%"
(
echo RewriteEngine On
echo RewriteRule (.*^) /public/$1 [L]
) > "%DST%\.htaccess"
type "%DST%\.htaccess" >> "%LOG%"

echo ===== PRODUCTION .env (database values filled in later) ===== >> "%LOG%"
findstr /b "APP_KEY=" "%SRC%\.env" > "%TEMP%\sqa_key.txt"
(
echo APP_NAME="Suka Dessert"
echo APP_ENV=production
type "%TEMP%\sqa_key.txt"
echo APP_DEBUG=false
echo APP_URL=https://CHANGE-ME
echo APP_TIMEZONE=Asia/Kuala_Lumpur
echo LOG_CHANNEL=single
echo DB_CONNECTION=mysql
echo DB_HOST=CHANGE-ME
echo DB_PORT=3306
echo DB_DATABASE=CHANGE-ME
echo DB_USERNAME=CHANGE-ME
echo DB_PASSWORD=CHANGE-ME
echo SESSION_DRIVER=file
echo CACHE_STORE=file
echo QUEUE_CONNECTION=sync
) > "%DST%\.env"
del "%TEMP%\sqa_key.txt"
findstr /v /b "APP_KEY= DB_PASSWORD=" "%DST%\.env" >> "%LOG%"
findstr /b "APP_KEY=base64:" "%DST%\.env" >nul && echo APP_KEY copied: yes >> "%LOG%" || echo APP_KEY copied: NO >> "%LOG%"

echo ===== DATABASE EXPORT ===== >> "%LOG%"
for /f "tokens=2 delims==" %%A in ('findstr /b "DB_DATABASE=" "%SRC%\.env"') do set DBNAME=%%A
echo Local database: %DBNAME% >> "%LOG%"
"C:\xampp\mysql\bin\mysqldump.exe" -u root --single-transaction --skip-triggers --no-create-db --skip-add-locks --default-character-set=utf8mb4 %DBNAME% > "%OUTROOT%\database.sql" 2>> "%LOG%"
for %%F in ("%OUTROOT%\database.sql") do echo database.sql size: %%~zF bytes >> "%LOG%"

echo ===== FILE COUNT AND LARGE PHP FILES (over 1 MB) ===== >> "%LOG%"
powershell -NoProfile -Command "$f=Get-ChildItem -LiteralPath '%DST%' -Recurse -Force -File; 'files: ' + $f.Count; 'php over 1MB: ' + (($f | Where-Object { $_.Extension -eq '.php' -and $_.Length -gt 1MB } | ForEach-Object { $_.FullName }) -join ', ')" >> "%LOG%" 2>&1

echo ===== ZIP ===== >> "%LOG%"
tar -a -c -f "%OUTROOT%\htdocs.zip" -C "%DST%" . >> "%LOG%" 2>&1
for %%F in ("%OUTROOT%\htdocs.zip") do echo htdocs.zip size: %%~zF bytes >> "%LOG%"

echo Finished %DATE% %TIME% >> "%LOG%"
echo ALL DONE >> "%LOG%"
endlocal
