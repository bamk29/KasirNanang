# 🔍 Troubleshooting Guide - STB NanangStore

Panduan mengatasi masalah umum pada STB Server.

---

## 🔒 PERMISSION ISSUES

### Permission Denied Errors
Jika muncul error "Permission denied" atau "zsh: permission denied":

```bash
# Fix semua permissions folder Project
cd /srv/NanangStore
sudo chown -R www-data:www-data /srv/NanangStore
sudo chmod -R 775 /srv/NanangStore/storage
sudo chmod -R 775 /srv/NanangStore/bootstrap/cache
sudo chmod +x /srv/NanangStore/update.sh
```

### Git Permission Issues
Jika muncul error "dubious ownership in repository":

```bash
# Tambahkan folder ke safe directory git
git config --global --add safe.directory /srv/NanangStore

# Reset kepemilikan folder .git
cd /srv/NanangStore
sudo chown -R www-data:www-data .git
```

---

## 🌐 WEB SERVER ISSUES

### Website Down / 502 Bad Gateway
Biasanya karena PHP-FPM tidak berjalan.

```bash
# Cek status service
sudo systemctl status php8.3-fpm
sudo systemctl status nginx

# Restart service
sudo systemctl restart php8.3-fpm
sudo systemctl restart nginx
```

### 500 Internal Server Error
Cek error log Laravel untuk detail masalah.

```bash
# Lihat 50 baris terakhir log
tail -n 50 /srv/NanangStore/storage/logs/laravel.log

# Cek permission log file (sering jadi penyebab)
sudo chown www-data:www-data /srv/NanangStore/storage/logs/laravel.log
sudo chmod 664 /srv/NanangStore/storage/logs/laravel.log
```

---

## 💾 DATABASE ISSUES

### Database Connection Error
Jika aplikasi tidak bisa connect ke database:

```bash
# 1. Cek Service MariaDB
sudo systemctl status mariadb

# 2. Restart MariaDB
sudo systemctl restart mariadb

# 3. Test koneksi manual
mysql -u nanang -pnanang123 -e "SELECT 1;"
```

### Reset Database (Hati-hati!)
Jika database rusak dan ingin restore dari awal:

```bash
# Restore dari backup terakhir
cd /srv/NanangStore
php artisan db:restore --latest --force
```

---

## 🖨️ PRINTER ISSUES

### Printer Tidak Mencetak
1. Cek apakah kabel USB terhubung.
2. Cek apakah service printer berjalan.

```bash
# Cek status PM2
pm2 list
pm2 logs kasir-printer --lines 20

# Restart Printer Service
pm2 restart kasir-printer
```

### Printer Tidak Terdeteksi
Cek apakah sistem mendeteksi perangkat USB.

```bash
# Cek device USB
ls -l /dev/usb/lp*

# Test print manual (langsung ke hardware)
echo "TEST PRINT" > /dev/usb/lp0
```

---

## 🔄 UPDATE ISSUES

### Update Gagal / Error
Jika System Update gagal di tengah jalan:

```bash
cd /srv/NanangStore

# 1. Reset perubahan lokal
git reset --hard
git clean -fd

# 2. Pull ulang
git pull origin main

# 3. Jalankan permission fix
sudo chown -R www-data:www-data /srv/NanangStore
sudo chmod -R 775 /srv/NanangStore/storage
```

---

## 📝 LOG FILES LOCATION

Jika masalah belum teratasi, cek file log berikut:

| Log | Lokasi | Perintah Cek |
|-----|--------|--------------|
| **Laravel App** | `/srv/NanangStore/storage/logs/laravel.log` | `tail -f storage/logs/laravel.log` |
| **Nginx Error** | `/var/log/nginx/error.log` | `sudo tail -f /var/log/nginx/error.log` |
| **PHP-FPM** | `/var/log/php8.3-fpm.log` | `sudo tail -f /var/log/php8.3-fpm.log` |
| **Print Server** | PM2 Logs | `pm2 logs kasir-printer` |

---

**Butuh bantuan lebih lanjut?**
Hubungi developer atau cek dokumentasi Laravel/Armbian.
