#!/bin/bash

# Configuration
PROJECT_DIR="/srv/NanangStore" # Adjust this if testing locally

echo "Starting System Update for STB Server..."

# Check Internet
echo "[Checking Internet Connection...]"
if ! ping -c 1 8.8.8.8 &> /dev/null; then
    echo "[ERROR] No Internet Connection. Update Aborted."
    exit 1
fi
echo "[Internet Connection OK]"

# Navigate to project directory
# If not on server, use current dir
if [ -d "$PROJECT_DIR" ]; then
    cd $PROJECT_DIR || exit
fi

# Git Reset & Pull
echo "[1/5] Pulling latest changes from git..."
git reset --hard
git pull origin main

# Composer
echo "[2/5] Installing PHP dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader

# Migrations
echo "[3/5] Running Database Migrations..."
php artisan migrate --force

# Frontend
echo "[4/5] Building Frontend Assets..."
npm install
npm run build

# Clear Cache
echo "[5/5] Clearing System Cache..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Permissions logic (Critical for Linux/STB)
echo "[Setting Permissions...]"
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

echo "System Updated Successfully!"
