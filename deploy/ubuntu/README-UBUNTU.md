# Panduan Deployment Ubuntu Server — Opstik Laporan TIK (Laravel)

Panduan praktis untuk menjalankan aplikasi **Laporan Kegiatan Opstik TIK** di **Ubuntu Server 22.04 / 24.04 LTS** dengan Nginx, PHP-FPM (upload tanpa batas ukuran), MySQL + phpMyAdmin, `storage:link`, dan Ollama AI lokal.

---

## 1. Instalasi Paket Sistem

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server unzip curl git \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-sqlite3 \
  php8.3-xml php8.3-zip php8.3-gd php8.3-imagick php8.3-mbstring \
  php8.3-curl php8.3-bcmath php8.3-intl php8.3-fileinfo webp
```

> **Catatan:** Jika menggunakan PHP 8.4, ganti `php8.3` menjadi `php8.4` pada perintah instalasi, path `conf.d`, dan socket `php8.4-fpm.sock` di `nginx-opstik.conf`.

Instal **Composer** dan **Node.js (LTS)**:

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

---

## 2. Setup Database MySQL & phpMyAdmin (`laporan_tik`)

Masuk ke MySQL dan buat database serta user aplikasi:

```bash
sudo mysql
```

```sql
CREATE DATABASE laporan_tik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'opstik_user'@'localhost' IDENTIFIED BY 'GantiPasswordKuat123!';
GRANT ALL PRIVILEGES ON laporan_tik.* TO 'opstik_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Opsional: Instal phpMyAdmin

```bash
sudo apt install -y phpmyadmin
```

- Saat ditanya web server, lewati (`Cancel`) jika memakai Nginx, lalu aktifkan blok `location /phpmyadmin` yang ada di `deploy/ubuntu/nginx-opstik.conf` dan reload Nginx.
- Database `laporan_tik` kini dapat dikelola langsung dari `http://<server-ip>/phpmyadmin`.

---

## 3. Deploy Kode Laravel & Storage Link

Letakkan kode project di `/var/www/laporan-tik`:

```bash
sudo mkdir -p /var/www/laporan-tik
sudo chown -R $USER:www-data /var/www/laporan-tik
cd /var/www/laporan-tik
# git clone / salin seluruh file project ke /var/www/laporan-tik
```

Instal dependensi PHP & build asset frontend:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Konfigurasi `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan nilai `.env` untuk produksi MySQL + Ollama lokal:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://laporan-tik.local

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laporan_tik
DB_USERNAME=opstik_user
DB_PASSWORD=GantiPasswordKuat123!

FILESYSTEM_DISK=public

AI_DRIVER=auto
OLLAMA_URL=http://127.0.0.1:11434
OLLAMA_MODEL=qwen2.5:3b
OLLAMA_TIMEOUT=4.0
```

Jalankan migrasi, seeder awal, dan buat symbolic link storage:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

### Jika Mengganti Aplikasi Lama dengan Database `laporan_tik` yang Sudah Ada

Aplikasi Laravel ini membaca langsung tabel bawaan (`laporan`, `agenda`, `users`, `log_aktivitas`) dan migrasinya bersifat **non-destruktif** (hanya menambahkan kolom baru seperti `visibility`, `user_id`, dan `is_private` tanpa menghapus data lama):

1. **Backup dulu** database `laporan_tik` dari phpMyAdmin / `mysqldump` sebelum upgrade (untuk berjaga-jaga).
2. Arahkan `.env` ke database `laporan_tik` yang sudah ada.
3. Salin folder `uploads/` dari aplikasi lama ke `public/uploads/` agar seluruh foto evidence & bukti permintaan lama langsung tampil dan bisa diekspor ke Word.
4. Jalankan **hanya** `php artisan migrate --force` (**JANGAN** jalankan `migrate:fresh`). Semua data laporan lama otomatis terbaca sebagai laporan `Tim Opstik` (`visibility = 'team'`), dan akun lama tetap utuh.
5. Jika ingin menambahkan akun default baru tanpa mengubah password akun yang sudah ada, boleh jalankan `php artisan db:seed --force`.

Pastikan izin folder `storage/` dan `bootstrap/cache/` dimiliki `www-data` (atau jalankan skrip [`setup-permissions.sh`](./setup-permissions.sh)):

```bash
chmod +x deploy/ubuntu/setup-permissions.sh
sudo ./deploy/ubuntu/setup-permissions.sh /var/www/laporan-tik
```

Atau secara manual:

```bash
sudo chown -R www-data:www-data /var/www/laporan-tik/storage /var/www/laporan-tik/bootstrap/cache
sudo chmod -R 775 /var/www/laporan-tik/storage /var/www/laporan-tik/bootstrap/cache
```

Optimasi cache Laravel untuk produksi:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 4. Konfigurasi PHP-FPM (Upload Unlimited)

Salin [`php-opstik-uploads.ini`](./php-opstik-uploads.ini) agar PHP-FPM dan CLI tidak membatasi ukuran upload (`evidence[]` & `bukti_permintaan`):

```bash
sudo cp deploy/ubuntu/php-opstik-uploads.ini /etc/php/8.3/fpm/conf.d/99-opstik-uploads.ini
sudo cp deploy/ubuntu/php-opstik-uploads.ini /etc/php/8.3/cli/conf.d/99-opstik-uploads.ini
sudo systemctl restart php8.3-fpm
```

Parameter aktif di `php-opstik-uploads.ini`:
- `upload_max_filesize = 0` (tanpa batas per file)
- `post_max_size = 0` (tanpa batas total request POST)
- `max_file_uploads = 100`
- `memory_limit = 512M`
- `max_execution_time = 300`, `max_input_time = 300`

Verifikasi konfigurasi PHP:

```bash
php -i | grep -E "upload_max_filesize|post_max_size|max_file_uploads|memory_limit"
```

---

## 5. Konfigurasi Nginx (`client_max_body_size 0;`)

Salin [`nginx-opstik.conf`](./nginx-opstik.conf) dan aktifkan virtual host:

```bash
sudo cp deploy/ubuntu/nginx-opstik.conf /etc/nginx/sites-available/laporan-tik
sudo ln -sf /etc/nginx/sites-available/laporan-tik /etc/nginx/sites-enabled/laporan-tik
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

Pastikan `server_name` di `/etc/nginx/sites-available/laporan-tik` sesuai domain/IP server Anda. Jika memakai HTTPS internal atau publik, jalankan Certbot setelah DNS aktif:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d laporan-tik.domainanda.go.id
```

### Jika Memakai Domain Reverse Proxy atau Mengganti Port Server

Jika aplikasi diakses lewat domain (misal `http://lto.perpusnas.go.id` atau `https://lto.perpusnas.go.id`) yang meneruskan (*reverse proxy*) ke port internal (mis. `:3000` atau `:8080`), atau setelah mengganti port Nginx:

1. Pastikan blok `proxy_pass` Nginx meneruskan header host asli beserta port & skema:
   ```nginx
   proxy_set_header Host $http_host;
   proxy_set_header X-Real-IP $remote_addr;
   proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
   proxy_set_header X-Forwarded-Proto $scheme;
   proxy_set_header X-Forwarded-Host $http_host;
   proxy_set_header X-Forwarded-Port $server_port;
   ```
2. Sesuaikan `APP_URL` di `.env` agar cocok dengan URL aktif (misal `APP_URL=http://lto.perpusnas.go.id` atau `http://192.168.40.104:3000`) dan biarkan `SESSION_DOMAIN=null`.
3. Bersihkan cache config/route/view setelah mengubah `.env` atau port:
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 6. Setup AI Lokal dengan Ollama (`qwen2.5:3b`)

Fitur rekomendasi `uraian` (`app/Services/AiDescriptionService.php`) berjalan **100% lokal** tanpa API key cloud:

```bash
curl -fsSL https://ollama.com/install.sh | sh
sudo systemctl enable --now ollama
ollama pull qwen2.5:3b
```

Verifikasi Ollama berjalan di `127.0.0.1:11434`:

```bash
curl -s http://127.0.0.1:11434/api/tags
```

> Jika service Ollama sedang berhenti atau tidak diinstal di server tertentu (mis. RAM terbatas), `AI_DRIVER=auto` otomatis beralih ke **PHP Local Semantic Recommender + Historical Matcher** tanpa error atau delay panjang. Untuk memaksa mode PHP murni tanpa memanggil Ollama, set `AI_DRIVER=local` di `.env`.

---

## 7. Checklist Verifikasi Pasca-Deploy

1. Cek status layanan: `sudo systemctl status nginx php8.3-fpm mysql ollama`
2. Cek symlink storage: `ls -la /var/www/laporan-tik/public/storage` (mengarah ke `../storage/app/public`)
3. Uji upload foto `evidence[]` berukuran besar melalui form tambah laporan
4. Uji export `.docx` (`WordExportService`) dan pastikan gambar dari `storage/app/public/evidence/...` masuk ke dokumen
5. Uji tombol rekomendasi AI lokal di form laporan dan cek response JSON mengembalikan 4 pilihan `uraian` (`source: "ollama"` jika Ollama aktif, atau `"local"` jika fallback)
