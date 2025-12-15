@echo off
echo Starting System Update...

echo [Checking Internet Connection...]
ping -n 1 8.8.8.8 >nul
if errorlevel 1 (
    echo [ERROR] No Internet Connection. Update Aborted.
    pause
    exit /b
)
echo [Internet Connection OK]

echo [1/5] Pulling latest changes from git...
git pull origin main

echo [2/5] Installing PHP dependencies...
call composer install --no-interaction --prefer-dist --optimize-autoloader

echo [3/5] Migrating database...
php artisan migrate --force

echo [4/5] Building frontend assets...
call npm install
call npm run build

echo [5/5] Clearing caches...
php artisan optimize:clear

echo Update Completed Successfully!
pause
