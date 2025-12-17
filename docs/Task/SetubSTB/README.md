# STB Setup - Complete Guide

Panduan lengkap setup STB (Set-Top Box) sebagai production server untuk NanangStore.

---

## 📚 Daftar Dokumentasi

### 1. [System Preparation](1-SystemPrep.md)
- Update system packages
- Install essential tools
- Set timezone ke WIB
- Check IP address

### 2. [LEMP Stack Installation](2-LEMPStack.md)
- Install Nginx
- Install MariaDB
- Install PHP 8.3 + Extensions
- Install Composer
- Setup phpMyAdmin
- Configure Nginx (Port 80 & 8081)

### 3. [Node.js Print Server](3-NodePrinter.md)
- Install Node.js 20.x
- Setup printer server directory
- Install dependencies (express, node-thermal-printer, canvas, qrcode)
- Configure print-server.js
- Setup PM2 for auto-start
- Test printer functionality

### 4. [Deploy Laravel Application](4-DeployApp.md)
- Clone repository to /srv/NanangStore
- Install Composer dependencies
- Install NPM packages
- Build frontend assets (Vite)
- Setup database & restore backup
- Run migrations
- Configure .env
- Set permissions
- Test application

### 5. [Permissions & Maintenance](5-PermissionsAndMaintenance.md) ⭐ **NEW**
- Set file permissions (www-data)
- Configure Git for updates
- Database backup & restore commands
- System maintenance commands
- Troubleshooting guide
- Quick reference

---

## 🚀 Quick Start (Copy-Paste)

### Urutan Setup
```bash
# 1. System Prep
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl wget unzip nano htop
sudo timedatectl set-timezone Asia/Jakarta

# 2. LEMP Stack
sudo apt install -y nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-common php8.3-curl php8.3-xml php8.3-mbstring php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer

# 3. Node.js & Print Server
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo bash -
sudo apt install -y nodejs build-essential libcairo2-dev libpango1.0-dev libjpeg-dev libgif-dev librsvg2-dev
sudo npm install -g pm2

# 4. Deploy App
cd /srv
sudo git clone https://github.com/bamk29/NanangStore.git
cd NanangStore
sudo composer install --no-dev
sudo npm install
sudo npm run build

# 5. Permissions
sudo chown -R www-data:www-data /srv/NanangStore
sudo chmod -R 775 /srv/NanangStore/storage /srv/NanangStore/bootstrap/cache
git config --global --add safe.directory /srv/NanangStore
```

---

## 📋 Server Specifications

**Hardware:**
- Device: STB HG680P
- CPU: ARM Quad-Core
- RAM: 2GB
- Storage: 8GB eMMC

**Software:**
- OS: Armbian Linux 5.15 (ARM64)
- Web Server: Nginx 1.22
- Database: MariaDB 10.11
- PHP: 8.3-FPM
- Node.js: 20.x LTS

**Network:**
- IP: 192.168.18.101
- Ports: 80 (Laravel), 8081 (phpMyAdmin), 8000 (Print Server)

---

## 🔗 Access URLs

| Service | URL | Credentials |
|---------|-----|-------------|
| **Laravel App** | http://192.168.18.101 | Database users |
| **phpMyAdmin** | http://192.168.18.101:8081 | nanang / nanang123 |
| **Print Server** | http://192.168.18.101:8000 | API endpoint |

---

## 📁 Important Directories

```
/srv/NanangStore/                    # Main application
├── storage/app/backups/             # Database backups
├── storage/logs/                    # Application logs
├── public/                          # Web root
└── update.sh                        # Update script

/root/printer-server/                # Print server
└── print-server.js                  # Main script

/etc/nginx/sites-available/          # Nginx configs
├── nanangstore                      # Laravel config
└── phpmyadmin                       # phpMyAdmin config
```

---

## ⚙️ Services & Auto-Start

| Service | Command | Auto-Start |
|---------|---------|------------|
| Nginx | `systemctl status nginx` | ✅ Enabled |
| PHP-FPM | `systemctl status php8.3-fpm` | ✅ Enabled |
| MariaDB | `systemctl status mariadb` | ✅ Enabled |
| Print Server | `pm2 list` | ✅ Enabled (PM2) |

---

## 🛠️ Common Tasks

### Update Application
```bash
# Via Web UI
Login → System → System Update → Run Update

# Via SSH
cd /srv/NanangStore && bash update.sh
```

### Backup Database
```bash
# Via Web UI
Login → System → Database Backup → Create Backup

# Via SSH
cd /srv/NanangStore && sudo -u www-data php artisan db:backup
```

### Restart Services
```bash
sudo systemctl restart nginx php8.3-fpm mariadb
pm2 restart kasir-printer
```

### Clear Cache
```bash
cd /srv/NanangStore
php artisan optimize:clear
```

---

## 🐛 Troubleshooting

### Application Not Loading
```bash
# Check services
sudo systemctl status nginx php8.3-fpm mariadb

# Check logs
tail -50 /srv/NanangStore/storage/logs/laravel.log
sudo tail -50 /var/log/nginx/error.log

# Fix permissions
sudo chown -R www-data:www-data /srv/NanangStore
sudo chmod -R 775 /srv/NanangStore/storage
```

### Printer Not Working
```bash
# Check PM2
pm2 list
pm2 logs kasir-printer

# Check USB device
ls -l /dev/usb/lp*

# Restart print server
pm2 restart kasir-printer
```

### Git Update Failed
```bash
# Add safe directory
git config --global --add safe.directory /srv/NanangStore

# Stash changes
cd /srv/NanangStore
git stash
git pull origin main
```

---

## 📞 Support

**Documentation:** `/srv/NanangStore/docs/Task/SetubSTB/`

**Logs:**
- Laravel: `/srv/NanangStore/storage/logs/laravel.log`
- Nginx: `/var/log/nginx/error.log`
- Print Server: `pm2 logs kasir-printer`

---

## ✅ Setup Checklist

- [ ] System updated & timezone set
- [ ] LEMP stack installed
- [ ] phpMyAdmin accessible
- [ ] Laravel app deployed
- [ ] Database restored
- [ ] Frontend built (Vite)
- [ ] Print server running (PM2)
- [ ] Permissions configured
- [ ] Git configured for updates
- [ ] Backup directory created
- [ ] All services auto-start
- [ ] Test backup & restore
- [ ] Test system update
- [ ] Test printer
- [ ] Documentation reviewed

---

**Setup Complete!** 🎉

STB siap digunakan sebagai production server untuk NanangStore.

**Last Updated:** 2025-12-17
**Version:** 1.0
