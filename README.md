# Bake&Bite

Website toko roti (e-commerce) berbasis Laravel 13 / PHP 8.3. Proyek mata kuliah
Pemrograman Web.

## Fitur Saat Ini

- Registrasi & login pelanggan
- Katalog produk per kategori + halaman detail produk
- Keranjang belanja berbasis session
- Checkout dengan validasi stok dan snapshot harga
- Panel admin untuk mengelola produk & kategori

## Setup Development

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run dev
```

Jalankan server:

```bash
php artisan serve
```

### Membuat akun administrator

```bash
php artisan admin:create
```

Alternatif untuk development: isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env`,
lalu jalankan `php artisan db:seed --class=AdminUserSeeder`.

## Menjalankan Test

```bash
php artisan test
```

Test menggunakan SQLite in-memory (lihat `phpunit.xml`), sehingga membutuhkan
ekstensi `pdo_sqlite`. Untuk menjalankan terhadap MySQL:

```bash
DB_CONNECTION=mysql DB_DATABASE=bakebite_test php artisan test
```

## Deployment

Lihat [DEPLOYMENT.md](DEPLOYMENT.md) untuk panduan lengkap deployment ke Linux.
