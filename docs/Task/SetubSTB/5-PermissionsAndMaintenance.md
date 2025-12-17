# 5. Permissions & Maintenance - STB Setup

## 📋 Overview
Panduan lengkap untuk setup permissions, Git configuration, dan maintenance commands untuk STB NanangStore.

---

## 🔐 PERMISSIONS SETUP

### 1. Set Ownership ke www-data
```bash
# Set semua file ke www-data (user web server)
sudo chown -R www-data:www-data /srv/NanangStore

# Verify
ls -la /srv/NanangStore/ | head -10
```

### 2. Set Permissions untuk Storage & Cache
```bash
# Storage folder (logs, cache, backups)
sudo chmod -R 775 /srv/NanangStore/storage
sudo chmod -R 775 /srv/NanangStore/bootstrap/cache

# Verify
ls -la /srv/NanangStore/storage
```

### 3. Buat Backup Directory
```bash
# Buat folder backup
sudo mkdir -p /srv/NanangStore/storage/app/backups

# Set permissions
sudo chown -R www-data:www-data /srv/NanangStore/storage/app/backups
sudo chmod -R 775 /srv/NanangStore/storage/app/backups

# Verify
ls -la /srv/NanangStore/storage/app/
```

---

## 🔧 GIT CONFIGURATION

### 1. Add Safe Directory
```bash
# Tambahkan /srv/NanangStore ke safe directory
git config --global --add safe.directory /srv/NanangStore
```

### 2. Set Git User
```bash
cd /srv/NanangStore

# Set user info
git config user.name "STB Server"
git config user.email "stb@nanangstore.local"

# Enable credential storage
git config --global credential.helper store

# Verify
git config --list | grep -E 'user|safe'
```

### 3. Make update.sh Executable
```bash
cd /srv/NanangStore

# Set executable permission
chmod +x update.sh

# Verify
ls -la update.sh
```

---

## 🔄 SYSTEM UPDATE COMMANDS

### Manual Update (via SSH)
```bash
cd /srv/NanangStore

# 1. Stash local changes
git stash

# 2. Pull latest code
git pull origin main

# 3. Install dependencies
composer install --no-dev --optimize-autoloader
npm install

# 4. Build frontend
npm run build

# 5. Run migrations
php artisan migrate --force

# 6. Clear & cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Fix permissions
sudo chown -R www-data:www-data /srv/NanangStore
sudo chmod -R 775 /srv/NanangStore/storage
sudo chmod -R 775 /srv/NanangStore/bootstrap/cache

echo "Update complete!"
```

### Quick Update (One-liner)
```bash
cd /srv/NanangStore && git stash && git pull origin main && composer install --no-dev && npm install && npm run build && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && sudo chown -R www-data:www-data /srv/NanangStore && echo "Update complete!"
```

---

## 💾 DATABASE BACKUP & RESTORE

### Manual Backup
```bash
cd /srv/NanangStore

# Create backup via artisan
sudo -u www-data php artisan db:backup

# Or manual mysqldump
mysqldump -u nanang -pnanang123 nanangstore > /srv/NanangStore/storage/app/backups/manual_backup_$(date +%Y%m%d_%H%M%S).sql

# Verify
ls -lh /srv/NanangStore/storage/app/backups/
```

### Manual Restore
```bash
cd /srv/NanangStore

# List available backups
ls -lh storage/app/backups/

# Restore from backup file
mysql -u nanang -pnanang123 nanangstore < storage/app/backups/backup_YYYYMMDD_HHMMSS.sql

# Or via artisan (jika ada backup_id)
php artisan db:restore {backup_id} --force
```

### Backup to External Location
```bash
# Backup ke USB atau network drive
mysqldump -u nanang -pnanang123 nanangstore | gzip > /mnt/usb/nanangstore_backup_$(date +%Y%m%d).sql.gz

# Restore dari compressed backup
gunzip < /mnt/usb/nanangstore_backup_YYYYMMDD.sql.gz | mysql -u nanang -pnanang123 nanangstore
```

---

## 🧹 MAINTENANCE COMMANDS

### Clear All Caches
```bash
cd /srv/NanangStore

# Clear semua cache
php artisan optimize:clear

# Atau manual satu-satu
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

### Clear Logs
```bash
# Kosongkan log file
echo "" > /srv/NanangStore/storage/logs/laravel.log

# Atau hapus semua log
rm -f /srv/NanangStore/storage/logs/*.log
```

### Check Disk Space
```bash
# Cek disk usage
df -h /srv

# Cek folder size
du -sh /srv/NanangStore
du -sh /srv/NanangStore/storage/app/backups
```

### Restart Services
```bash
# Restart Nginx
sudo systemctl restart nginx

# Restart PHP-FPM
sudo systemctl restart php8.3-fpm

# Restart MariaDB
sudo systemctl restart mariadb

# Restart Print Server
pm2 restart kasir-printer

# Restart all
sudo systemctl restart nginx php8.3-fpm mariadb && pm2 restart kasir-printer
```

---

## 🖨️ PRINT SERVER MAINTENANCE

### Check PM2 Status
```bash
# List all PM2 processes
pm2 list

# Show logs
pm2 logs kasir-printer

# Show logs (last 50 lines)
pm2 logs kasir-printer --lines 50

# Monitor
pm2 monit
```

### Restart Print Server
```bash
# Restart
pm2 restart kasir-printer

# Stop
pm2 stop kasir-printer

# Start
pm2 start kasir-printer

# Delete and re-add
pm2 delete kasir-printer
pm2 start /root/printer-server/print-server.js --name kasir-printer
pm2 save
```

### Test Printer Connection
```bash
# Check USB printer device
ls -l /dev/usb/lp*

# Test direct print
echo "TEST PRINT" > /dev/usb/lp0

# Test via print server
curl -X POST http://localhost:8000/print \
  -H "Content-Type: application/json" \
  -d '{"printType":"transaction","headerType":"store","dateTime":"2025-12-17 13:00","cashier":"Test","invoiceNumber":"TEST-001","items":[],"totalAmount":"0","paidAmount":"0","changeAmount":"0"}'
```

---

## 🔍 TROUBLESHOOTING

### Permission Denied Errors
```bash
# Fix semua permissions
cd /srv/NanangStore
sudo chown -R www-data:www-data .
sudo chmod -R 775 storage bootstrap/cache
sudo chmod +x update.sh
```

### Git Permission Issues
```bash
# Add safe directory
git config --global --add safe.directory /srv/NanangStore

# Reset git ownership
cd /srv/NanangStore
sudo chown -R www-data:www-data .git
```

### Database Connection Issues
```bash
# Test database connection
mysql -u nanang -pnanang123 -e "SELECT 1;"

# Check MariaDB status
sudo systemctl status mariadb

# Restart MariaDB
sudo systemctl restart mariadb
```

### Web Server Issues
```bash
# Check Nginx config
sudo nginx -t

# Check PHP-FPM status
sudo systemctl status php8.3-fpm

# View error logs
sudo tail -50 /var/log/nginx/error.log
tail -50 /srv/NanangStore/storage/logs/laravel.log
```

---

## 📝 QUICK REFERENCE

### Essential Paths
```
Application:     /srv/NanangStore
Backups:         /srv/NanangStore/storage/app/backups
Logs:            /srv/NanangStore/storage/logs
Print Server:    /root/printer-server
Nginx Config:    /etc/nginx/sites-available/nanangstore
```

### Essential Commands
```bash
# Update aplikasi
cd /srv/NanangStore && bash update.sh

# Backup database
sudo -u www-data php artisan db:backup

# Clear cache
php artisan optimize:clear

# Restart services
sudo systemctl restart nginx php8.3-fpm mariadb
pm2 restart kasir-printer

# Check status
sudo systemctl status nginx php8.3-fpm mariadb
pm2 list
```

### Database Credentials
```
Host:     localhost
Port:     3306
Database: nanangstore
User:     nanang
Password: nanang123
```

---

## ✅ POST-SETUP CHECKLIST

- [ ] Permissions set (www-data owner, 775 storage)
- [ ] Git configured (safe.directory, user info)
- [ ] Backup directory created
- [ ] update.sh executable
- [ ] Test backup command
- [ ] Test update via web UI
- [ ] Test printer via web UI
- [ ] All services auto-start enabled
- [ ] Documentation reviewed

---

**Setup Complete!** 🎉

Semua perintah di atas bisa langsung copy-paste untuk maintenance STB.
