@echo off
cd /d "%~dp0"
echo This deletes everything in the local HasilSegar database, including accounts
echo you registered, and loads the demo data again.
choice /m "Continue"
if errorlevel 2 exit /b 0
docker compose up -d --wait || goto failed
php artisan migrate:fresh --seed --force || goto failed
echo Demo data is ready. Log in again in the browser.
if not "%1"=="--no-pause" pause
exit /b 0
:failed
echo Reset failed. The message above says why. Is Docker Desktop running?
if not "%1"=="--no-pause" pause
exit /b 1
