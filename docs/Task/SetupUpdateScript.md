# Setup Update Script untuk STB/Server

Dokumentasi ini menjelaskan cara setup dan menggunakan script `update.sh` untuk deployment otomatis di STB (Set-Top Box) atau server Linux.

## Prasyarat

Sebelum menggunakan script ini, pastikan server sudah terinstall:
- Git
- PHP (versi sesuai requirement Laravel)
- Composer
- Node.js & NPM
- Web server (Apache/Nginx) dengan user `www-data`

## Struktur Folder di Server

```
/srv/
└── NanangStore/          # Project directory (sesuaikan dengan konfigurasi)
    ├── app/
    ├── bootstrap/
    │   └── cache/        # Harus writable oleh www-data
    ├── storage/          # Harus writable oleh www-data
    ├── update.sh         # Script update
    └── ... (file project lainnya)
```

## Langkah-Langkah Setup

### 1. Clone Repository ke Server

```bash
# SSH ke server STB
ssh user@server-ip

# Buat folder project
sudo mkdir -p /srv/NanangStore
sudo chown $USER:$USER /srv/NanangStore

# Clone repository
cd /srv
git clone https://github.com/username/NanangStore.git NanangStore
cd NanangStore
```

### 2. Konfigurasi File `.env`

```bash
# Copy template .env
cp .env.example .env

# Edit konfigurasi database dan app
nano .env
```

Pastikan konfigurasi berikut sudah benar:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://your-server-domain

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nanangstore
DB_USERNAME=root
DB_PASSWORD=your-password
```

### 3. Setup Permissions untuk Script

```bash
# Buat script executable
chmod +x update.sh

# Set ownership ke user yang akan menjalankan
sudo chown $USER:$USER update.sh
```

### 4. Setup Folder Permission

```bash
# Set permission untuk storage dan cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### 5. Setup Initial Project

```bash
# Install dependencies
composer install --no-interaction --prefer-dist --optimize-autoloader

# Generate app key
php artisan key:generate

# Run migrations
php artisan migrate --force

# Build frontend
npm install
npm run build

# Cache config
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Cara Menggunakan Update Script

### Manual Update (SSH ke server)

```bash
# SSH ke server
ssh user@server-ip

# Navigate ke project directory
cd /srv/NanangStore

# Jalankan update script
./update.sh
```

### Automated Update (via Cron Job)

Setup cron untuk auto-update setiap hari jam 3 pagi:

```bash
# Edit crontab
crontab -e

# Tambahkan line berikut:
0 3 * * * cd /srv/NanangStore && ./update.sh >> /var/log/nanangstore-update.log 2>&1
```

### Remote Trigger via SSH

Dari komputer lokal, trigger update tanpa login interaktif:

```bash
ssh user@server-ip "cd /srv/NanangStore && ./update.sh"
```

## Apa yang Dilakukan Script

Script `update.sh` melakukan langkah-langkah berikut secara otomatis:

1. **Check Internet Connection** - Memastikan server terkoneksi internet
2. **Git Pull** - Mengambil perubahan terbaru dari repository
3. **Composer Install** - Install/update PHP dependencies
4. **Database Migration** - Jalankan migration baru (jika ada)
5. **NPM Build** - Build frontend assets
6. **Clear Cache** - Clear dan rebuild cache Laravel
7. **Set Permissions** - Set permission storage dan cache

## Troubleshooting

### Permission Denied

```bash
# Jika error permission denied saat menjalankan script:
chmod +x update.sh
```

### Git Pull Failed

```bash
# Jika ada perubahan lokal yang conflict:
git stash
./update.sh
```

### Composer/NPM Error

```bash
# Clear composer cache
composer clear-cache

# Clear npm cache
npm cache clean --force
```

### Web Server Permission

```bash
# Jika setelah update aplikasi error karena permission:
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### Check Log

```bash
# Lihat log update (jika menggunakan cron)
tail -f /var/log/nanangstore-update.log
```

## Kustomisasi Script

### Mengubah Project Directory

Edit baris 4 di `update.sh`:
```bash
PROJECT_DIR="/srv/NanangStore"  # Ubah sesuai lokasi project
```

### Mengubah Git Branch

Edit baris 25 di `update.sh`:
```bash
git pull origin main  # Ubah 'main' ke branch lain jika perlu
```

## Security Notes

- **Jangan** commit file `.env` ke repository
- Gunakan **SSH key** untuk autentikasi git, bukan password
- Set permission script hanya readable oleh owner: `chmod 700 update.sh`
- Untuk production, disable SSH root login
- Gunakan firewall untuk restrict akses server

## Setup SSH Key untuk Git (Optional)

Untuk auto-pull tanpa password:

```bash
# Generate SSH key di server
ssh-keygen -t ed25519 -C "server@nanangstore"

# Copy public key
cat ~/.ssh/id_ed25519.pub

# Add public key ke GitHub/GitLab SSH Keys
# Settings > SSH Keys > Add New Key
```

## Monitoring

### Setup Notification (Optional)

Tambahkan notifikasi Telegram/Email saat update berhasil/gagal dengan memodifikasi script `update.sh`.
