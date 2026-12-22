@echo off
cd /d "%~dp0"
title HasilSegar POC
docker info >nul 2>&1
if not errorlevel 1 goto docker_ready
echo Docker Desktop is not running. Please open it, wait until it says it is running, then try again.
goto failed
:docker_ready
if not exist .env powershell -NoProfile -Command "(Get-Content .env.example) -replace '^DEMO_MODE=false', 'DEMO_MODE=true' | Set-Content -Encoding ascii .env"
if not exist vendor call composer install || goto failed
findstr /r /c:"^APP_KEY=base64" .env >nul || php artisan key:generate || goto failed
if not exist node_modules call npm install || goto failed
if not exist public\build\manifest.json call npm run build || goto failed
echo Starting the database...
docker compose up -d --wait || goto failed
php artisan migrate --force || goto failed
php artisan app:seed-if-empty || goto failed
echo.
echo HasilSegar is running at http://localhost:8000
echo Keep this window open. Press Ctrl+C to stop.
if not "%1"=="--no-browser" start "" http://localhost:8000
call npx concurrently -k -n app,scheduler "php artisan serve --port=8000" "php artisan schedule:work"
exit /b 0
:failed
echo.
echo HasilSegar could not start. The message above says why.
if not "%1"=="--no-browser" pause
exit /b 1
