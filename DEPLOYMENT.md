# Bake&Bite — Deployment Guide

Dokumen ini menjelaskan cara men-deploy Bake&Bite ke hosting Linux (VPS, shared
hosting dengan SSH, atau layanan PaaS yang mendukung PHP). Aplikasi dibuat dengan
**Laravel 13** dan membutuhkan **PHP >= 8.3** (lihat `composer.json`).

---

## 1. Kebutuhan Server

| Komponen | Versi / Catatan |
| --- | --- |
| PHP | >= 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`, `ctype`, `tokenizer`, `xml`, `curl` |
| Database | MySQL 8 / MariaDB 10.4+ (aplikasi juga bisa memakai SQLite untuk skala kecil) |
| Web server | Nginx atau Apache, document root **`public/`** |
| Node.js | >= 20 (hanya diperlukan saat build asset; tidak perlu di server produksi bila asset di-build di CI) |
| Composer | 2.x |

---

## 2. Langkah Deployment

```bash
# 1. Ambil kode
git clone <repo> bakebite && cd bakebite

# 2. Dependensi PHP tanpa paket development
composer install --no-dev --optimize-autoloader

# 3. Konfigurasi environment
cp .env.example .env
php artisan key:generate
```

Edit `.env` dan sesuaikan **minimal** nilai berikut:

```dotenv
APP_NAME="Bake&Bite"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bakebite
DB_USERNAME=bakebite
DB_PASSWORD=<password-kuat>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true   # wajib bila memakai HTTPS
LOG_LEVEL=error

# Rekening toko untuk transfer bank manual (ganti placeholder)
BANK_NAME="Bank Contoh (Placeholder)"
BANK_ACCOUNT_HOLDER="Bake&Bite (Placeholder)"
BANK_ACCOUNT_NUMBER="0000000000"
PAYMENT_PROOF_DISK=local
```

> **Jangan pernah** meng-commit file `.env`. File tersebut sudah masuk `.gitignore`.

```bash
# 4. Migrasi database (JANGAN pakai migrate:fresh / db:wipe di produksi)
php artisan migrate --force

# 5. Symlink storage agar gambar produk/kategori dapat diakses publik
php artisan storage:link

# 6. Buat akun administrator pertama (password diminta interaktif, tidak tersimpan)
php artisan admin:create

# 7. Build asset frontend (jalankan di mesin build / CI, lalu unggah public/build)
npm ci
npm run build

# 8. Optimasi produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Bila kode berubah di kemudian hari, jalankan ulang:

```bash
php artisan optimize:clear
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

---

## 3. Permission Direktori

Web server (mis. `www-data`) harus dapat menulis ke:

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

Direktori lain sebaiknya read-only untuk web server.

Bukti transfer pelanggan disimpan di `storage/app/private/payment-proofs` dan
**tidak** boleh di-symlink ke `public/`. Pastikan direktori tersebut ikut masuk
proses backup bersama database. Jangan menghapusnya saat deployment agar bukti
pembayaran lama tetap dapat diaudit.

---

## 4. Konfigurasi Web Server (Nginx)

```nginx
server {
    listen 80;
    server_name domain-anda.com;
    root /var/www/bakebite/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 5. Akun Administrator

Aplikasi **tidak** lagi membuat akun admin dengan kredensial yang bisa ditebak.

- **Produksi:** gunakan `php artisan admin:create` (password minimal 12 karakter,
  diminta secara tersembunyi).
- **Development/staging:** isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env`, lalu
  `php artisan db:seed --class=AdminUserSeeder`. Seeder ini otomatis **dilewati**
  ketika `APP_ENV=production`.

Hak akses admin tidak dapat diberikan lewat form registrasi publik: kolom
`is_admin` tidak termasuk `$fillable` pada model `User`.

---

## 6. Yang Tidak Boleh Dilakukan di Produksi

- `php artisan migrate:fresh`, `migrate:refresh`, atau `db:wipe`
- `php artisan db:seed` tanpa memeriksa seeder (seeder demo membuat akun contoh)
- Menjalankan dengan `APP_DEBUG=true`
- Menghapus `public/storage` tanpa membuat ulang symlink

---

## 7. Verifikasi Setelah Deploy

```bash
php artisan migrate:status     # semua migrasi "Ran"
php artisan route:list         # 44 route terdaftar
php artisan about              # environment & cache terdeteksi benar
curl -I https://domain-anda.com/up   # health check 200
```

Lalu lanjutkan dengan **Manual Testing Checklist** pada laporan Phase 1.
