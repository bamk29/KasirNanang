#!/bin/bash

# Define the project directory
PROJECT_DIR="/srv/NanangStore"

echo "Starting System Update for STB Server..."

echo "[Checking Internet Connection...]"
if ! ping -c 1 8.8.8.8 &> /dev/null; then
    echo "[ERROR] No Internet Connection. Update Aborted."
    exit 1
fi
echo "[Internet Connection OK]"

# Navigate to project directory
cd $PROJECT_DIR || exit

echo "[1/9] Pulling latest changes from git..."
git pull origin main

echo "[2/9] Installing PHP dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader

echo "[3/9] Migrating database..."
php artisan migrate --force

echo "[4/9] Building frontend assets..."
npm install
npm run build

echo "[5/9] Clearing caches..."
php artisan optimize:clear

echo "[6/9] Caching configuration..."
php artisan config:cache

echo "[7/9] Caching routes..."
php artisan route:cache

echo "[8/9] Caching views..."
php artisan view:cache

echo "[9/9] Fixing permissions..."
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

echo "Update Completed Successfully!"
