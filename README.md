# Bake&Bite

Website toko roti (e-commerce) berbasis Laravel 13 / PHP 8.3. Proyek mata kuliah
Pemrograman Web.

## Fitur Saat Ini

- Registrasi & login pelanggan
- Katalog produk per kategori + halaman detail produk
- Keranjang belanja berbasis session
- Checkout dengan validasi stok dan snapshot harga
- Pembayaran COD dan transfer bank manual (unggah bukti + verifikasi admin)
- Riwayat pesanan pelanggan + bukti transaksi yang dapat dicetak
- Panel admin untuk mengelola produk, kategori, pesanan, dan verifikasi pembayaran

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

### Konfigurasi rekening transfer bank

Pembayaran transfer bank dilakukan manual di luar aplikasi (ATM/mobile banking).
Isi rekening toko melalui `.env`; jangan menaruh rekening atau kredensial asli di
dalam source code:

```dotenv
BANK_NAME="Bank Contoh (Placeholder)"
BANK_ACCOUNT_HOLDER="Bake&Bite (Placeholder)"
BANK_ACCOUNT_NUMBER="0000000000"
```

Nilai di atas adalah placeholder. Ganti dengan rekening toko yang sebenarnya,
lalu jalankan `php artisan config:clear` (atau `php artisan config:cache` di
produksi).

Bukti transfer pelanggan disimpan secara privat di
`storage/app/private/payment-proofs` (disk `local`). File tidak disajikan lewat
URL publik; hanya pemilik pesanan dan admin yang dapat membukanya melalui route
terautentikasi. Format yang diterima: JPG, JPEG, PNG, maksimal 2 MB.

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
