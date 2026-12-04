# Bake&Bite — Website Toko Roti

Bake&Bite adalah aplikasi website e-commerce toko roti yang dikembangkan menggunakan **Laravel 13** dan **PHP 8.3** sebagai proyek mata kuliah Pemrograman Web.

Aplikasi ini dirancang untuk membantu pelanggan melihat katalog produk, melakukan pemesanan secara online, memilih metode pembayaran, serta memantau status pesanan. Di sisi lain, administrator dapat mengelola produk, kategori, pesanan, dan proses verifikasi pembayaran.

Sistem pembayaran yang tersedia terdiri dari **Cash on Delivery (COD)** dan **transfer bank manual**. Untuk transfer bank, pelanggan dapat mengunggah bukti pembayaran yang selanjutnya diperiksa dan diverifikasi oleh administrator.

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Alur Penggunaan Website](#alur-penggunaan-website)
- [Alur Pemesanan dan Pembayaran](#alur-pemesanan-dan-pembayaran)
- [Status Pesanan dan Pembayaran](#status-pesanan-dan-pembayaran)
- [Panduan Instalasi](#panduan-instalasi)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Membuat Akun Administrator](#membuat-akun-administrator)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Menjalankan Pengujian](#menjalankan-pengujian)
- [Struktur Hak Akses](#struktur-hak-akses)
- [Keamanan dan Batasan Sistem](#keamanan-dan-batasan-sistem)
- [Informasi Pengembangan](#informasi-pengembangan)

---

## Fitur Utama

### 1. Fitur Pelanggan

| Fitur | Keterangan |
|---|---|
| Beranda | Menampilkan informasi toko dan produk pilihan. |
| Katalog Produk | Menampilkan daftar produk roti yang tersedia. |
| Kategori Produk | Memudahkan pelanggan menemukan produk berdasarkan kategori. |
| Detail Produk | Menampilkan informasi produk, harga, stok, dan gambar. |
| Pencarian Produk | Mencari produk berdasarkan nama atau kata kunci. |
| Keranjang Belanja | Menambahkan, mengubah jumlah, dan menghapus produk dari keranjang. |
| Registrasi dan Login | Membuat akun dan masuk ke dalam sistem. |
| Checkout | Membuat pesanan dengan mengisi informasi pelanggan dan pengiriman. |
| Pilihan Pembayaran | Memilih pembayaran COD atau transfer bank manual. |
| Riwayat Pesanan | Melihat daftar pesanan yang pernah dibuat. |
| Detail Pesanan | Melihat rincian produk, jumlah, harga, dan status pesanan. |
| Bukti Transaksi | Melihat dan mencetak bukti transaksi. |
| Unggah Bukti Transfer | Mengunggah bukti pembayaran untuk diverifikasi administrator. |

### 2. Fitur Administrator

Administrator memiliki akses khusus untuk mengelola operasional website melalui halaman dashboard admin.

| Fitur | Keterangan |
|---|---|
| Dashboard Admin | Menampilkan ringkasan data dan informasi pesanan. |
| Manajemen Produk | Menambahkan, melihat, mengubah, dan menghapus produk. |
| Manajemen Kategori | Mengelola kategori produk. |
| Manajemen Pesanan | Melihat dan mengelola pesanan pelanggan. |
| Filter Pesanan | Memudahkan pencarian pesanan berdasarkan status. |
| Detail Pesanan | Melihat informasi pelanggan, produk, dan total transaksi. |
| Pembaruan Status Pesanan | Mengubah status pesanan sesuai proses pemesanan. |
| Verifikasi Transfer | Memeriksa bukti transfer dan mengonfirmasi atau menolak pembayaran. |
| Penolakan Pembayaran | Memberikan alasan ketika bukti pembayaran tidak dapat diverifikasi. |
| Konfirmasi Pembayaran COD | Menandai pembayaran COD sebagai lunas setelah uang diterima. |
| Filter Pembayaran | Menampilkan pesanan berdasarkan status pembayarannya. |

---

## Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP 8.3 | Bahasa pemrograman backend. |
| Laravel 13 | Framework utama aplikasi. |
| MySQL / MariaDB | Sistem manajemen basis data. |
| Blade | Template engine untuk tampilan website. |
| HTML, CSS, JavaScript | Pengembangan antarmuka website. |
| Vite | Pengelolaan dan proses build aset frontend. |
| Node.js dan NPM | Pengelolaan dependency frontend. |
| Composer | Pengelolaan dependency PHP. |
| Git dan GitHub | Version control dan penyimpanan source code. |

---

## Alur Penggunaan Website

Secara umum, alur penggunaan Bake&Bite terbagi menjadi dua bagian, yaitu alur pelanggan dan alur administrator.

### A. Alur Pelanggan

1. **Mengakses website**

   Pelanggan membuka halaman utama Bake&Bite untuk melihat informasi toko dan produk yang tersedia.

2. **Melihat katalog produk**

   Pelanggan membuka halaman katalog, memilih kategori, menggunakan pencarian, dan melihat detail produk yang diinginkan.

3. **Registrasi atau login**

   Pelanggan harus memiliki akun dan melakukan login untuk menggunakan fitur keranjang dan checkout.

4. **Menambahkan produk ke keranjang**

   Pelanggan memilih produk, menentukan jumlah pembelian, kemudian menambahkannya ke keranjang belanja.

5. **Memeriksa keranjang**

   Pelanggan memeriksa daftar produk, jumlah barang, dan total harga sebelum melanjutkan ke checkout.

6. **Melakukan checkout**

   Pelanggan mengisi informasi pemesanan seperti nama, nomor telepon, alamat, dan informasi pengiriman yang diminta sistem.

7. **Memilih metode pembayaran**

   Pelanggan memilih salah satu metode pembayaran yang tersedia, yaitu COD atau transfer bank.

8. **Menyelesaikan pemesanan**

   Sistem memvalidasi ketersediaan stok, menyimpan pesanan, dan menampilkan halaman konfirmasi pemesanan.

9. **Memantau pesanan**

   Pelanggan dapat membuka riwayat pesanan untuk melihat perkembangan status pesanan dan pembayaran.

10. **Melihat bukti transaksi**

    Pelanggan dapat membuka halaman detail pesanan untuk melihat rincian transaksi dan mencetak bukti transaksi.

### B. Alur Administrator

1. Administrator melakukan login menggunakan akun dengan hak akses admin.
2. Sistem mengarahkan administrator ke dashboard admin.
3. Administrator mengelola produk dan kategori melalui menu manajemen.
4. Administrator membuka daftar pesanan pelanggan.
5. Administrator memeriksa detail pesanan dan metode pembayaran.
6. Administrator memperbarui status pesanan sesuai proses yang berlangsung.
7. Untuk pembayaran transfer, administrator memeriksa bukti pembayaran dan mencocokkannya dengan mutasi rekening toko.
8. Administrator mengonfirmasi pembayaran jika transaksi berhasil atau menolak pembayaran jika bukti tidak valid.
9. Untuk pembayaran COD, administrator menandai pembayaran sebagai lunas setelah uang diterima.
10. Pelanggan dapat melihat pembaruan status melalui halaman riwayat dan detail pesanan.

---

## Alur Pemesanan dan Pembayaran

Bake&Bite menggunakan dua jenis status yang berbeda untuk memantau transaksi, yaitu **status pesanan** dan **status pembayaran**.

Pemisahan ini bertujuan agar proses pemenuhan pesanan tidak tercampur dengan proses penerimaan pembayaran.

### 1. Pembayaran Cash on Delivery (COD)

COD merupakan metode pembayaran ketika pelanggan membayar secara langsung pada saat menerima atau mengambil pesanan.

Alurnya:

1. Pelanggan memilih metode pembayaran COD saat checkout.
2. Sistem membuat pesanan dengan status pembayaran `unpaid`.
3. Pesanan masuk ke daftar pesanan administrator.
4. Administrator memproses pesanan.
5. Pelanggan membayar secara langsung ketika menerima atau mengambil pesanan.
6. Setelah uang diterima, administrator menandai pembayaran sebagai `paid`.

Pembayaran COD tidak otomatis dianggap lunas hanya karena pesanan berhasil dibuat.

### 2. Pembayaran Transfer Bank Manual

Transfer bank dilakukan di luar website menggunakan ATM, mobile banking, atau layanan perbankan lainnya.

Alurnya:

1. Pelanggan memilih metode transfer bank saat checkout.
2. Sistem menampilkan informasi rekening toko dan jumlah pembayaran.
3. Pelanggan melakukan transfer sesuai nominal yang tertera.
4. Pelanggan mengunggah bukti transfer ke halaman detail pesanan.
5. Sistem mengubah status pembayaran menjadi `pending_verification`.
6. Administrator membuka bukti transfer dan memeriksa kesesuaiannya dengan mutasi rekening toko.
7. Jika pembayaran valid, administrator mengonfirmasi pembayaran dan status berubah menjadi `paid`.
8. Jika pembayaran tidak valid, administrator menolak pembayaran dengan memberikan alasan penolakan.
9. Pelanggan dapat melihat alasan penolakan dan mengunggah ulang bukti pembayaran.

**Ketentuan unggah bukti pembayaran:**

- Format file yang diterima: JPG, JPEG, dan PNG.
- Ukuran maksimal file: 2 MB.
- Bukti pembayaran disimpan pada penyimpanan privat.
- Bukti transfer tidak otomatis dianggap valid setelah diunggah.
- Konfirmasi pembayaran hanya dapat dilakukan oleh administrator.

### Diagram Alur Website

```mermaid
flowchart TD
    A([Pelanggan membuka website]) --> B[Melihat katalog produk]
    B --> C[Memilih produk]
    C --> D[Menambahkan produk ke keranjang]
    D --> E[Login atau registrasi]
    E --> F[Checkout]
    F --> G[Validasi stok dan data pesanan]
    G --> H{Pilih metode pembayaran}

    H -->|COD| I[Pesanan dibuat - Belum Dibayar]
    H -->|Transfer Bank| J[Menampilkan rekening dan total pembayaran]

    J --> K[Pelanggan melakukan transfer]
    K --> L[Unggah bukti transfer]
    L --> M[Menunggu verifikasi admin]
    M --> N{Pembayaran valid?}

    N -->|Ya| O[Pembayaran dikonfirmasi - Lunas]
    N -->|Tidak| P[Pembayaran ditolak]
    P --> Q[Pelanggan melihat alasan dan unggah ulang]
    Q --> M

    I --> R[Administrator memproses pesanan]
    O --> R
    R --> S[Pesanan diselesaikan]
    S --> T([Pelanggan melihat riwayat dan bukti transaksi])
```

---

## Status Pesanan dan Pembayaran

### Status Pesanan

Status pesanan menunjukkan perkembangan pemrosesan pesanan oleh toko.

| Status | Keterangan |
|---|---|
| `pending` | Pesanan baru dibuat dan menunggu proses. |
| `processing` | Pesanan sedang diproses administrator. |
| `completed` | Pesanan telah selesai. |
| `cancelled` | Pesanan dibatalkan. |

### Status Pembayaran

Status pembayaran menunjukkan kondisi pembayaran dari pesanan pelanggan.

| Status | Keterangan |
|---|---|
| `unpaid` | Pembayaran belum dilakukan atau belum diterima. |
| `pending_verification` | Bukti transfer sudah diunggah dan menunggu pemeriksaan admin. |
| `paid` | Pembayaran telah dikonfirmasi. |
| `failed` | Pembayaran ditolak dan membutuhkan tindakan pelanggan. |
| `refunded` | Status untuk pembayaran yang telah dikembalikan. |

**Catatan:** Status pesanan dan pembayaran tidak selalu berubah secara bersamaan. Sebagai contoh, pesanan dapat berstatus `processing` sementara pembayaran masih `pending_verification`.

Status `refunded` tersedia untuk kebutuhan pencatatan dan tampilan, tetapi fitur proses pengembalian dana belum diimplementasikan.

---

## Panduan Instalasi

Bagian ini menjelaskan cara menjalankan Bake&Bite pada komputer lokal untuk kebutuhan pengembangan atau demonstrasi.

### 1. Persyaratan Sistem

Pastikan perangkat sudah memiliki software berikut:

- PHP 8.3 atau versi kompatibel dengan Laravel 13.
- Composer.
- MySQL atau MariaDB.
- Node.js dan NPM.
- Git.
- Web browser modern.

Pengguna Windows dapat menggunakan Laragon untuk mempermudah pengelolaan PHP dan MySQL.

### 2. Clone Repository

Buka terminal pada direktori tempat proyek akan disimpan.

```bash
git clone https://github.com/syawil66/UAS-PBW.git
```

Masuk ke direktori proyek:

```bash
cd UAS-PBW
```

Repository menggunakan branch `main` sebagai versi stabil.

Jika ingin menggunakan versi pengembangan dari branch `final`:

```bash
git switch final
```

### 3. Install Dependency

Install dependency Laravel menggunakan Composer:

```bash
composer install
```

Install dependency frontend:

```bash
npm install
```

### 4. Membuat File Environment

Salin file `.env.example` menjadi `.env`.

**Windows CMD:**

```cmd
copy .env.example .env
```

**PowerShell:**

```powershell
Copy-Item .env.example .env
```

Buat application encryption key:

```bash
php artisan key:generate
```

### 5. Membuat Database

Jalankan MySQL melalui Laragon atau layanan MySQL yang digunakan.

Buat database baru dengan nama:

```sql
CREATE DATABASE tokoroti;
```

Sesuaikan konfigurasi database pada file `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tokoroti
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username dan password dengan konfigurasi MySQL pada komputer masing-masing.

### 6. Menjalankan Migration

Setelah konfigurasi database selesai, jalankan:

```bash
php artisan migrate
```

Laravel akan membuat tabel-tabel yang dibutuhkan aplikasi.

**Penting:** Gunakan `php artisan migrate` untuk instalasi normal. Jangan menggunakan `php artisan migrate:fresh` pada database yang sudah memiliki data karena perintah tersebut akan menghapus seluruh tabel dan membuat ulang struktur database.

### 7. Membuat Storage Link

Jalankan:

```bash
php artisan storage:link
```

Perintah ini diperlukan agar gambar produk dan kategori yang disimpan pada public storage dapat ditampilkan melalui website.

Bukti transfer tidak menggunakan public storage. File tersebut disimpan secara privat dan hanya dapat diakses melalui route yang memeriksa hak akses pengguna.

---

## Konfigurasi Environment

### 1. Konfigurasi Rekening Bank

Untuk mengaktifkan pembayaran transfer bank, buka file `.env` dan sesuaikan konfigurasi berikut:

```dotenv
BANK_NAME="Nama Bank"
BANK_ACCOUNT_HOLDER="Nama Pemilik Rekening"
BANK_ACCOUNT_NUMBER="Nomor Rekening"
PAYMENT_PROOF_DISK=local
```

Ganti nilai tersebut dengan informasi rekening toko yang digunakan untuk demonstrasi.

Nilai rekening pada `.env.example` hanya merupakan placeholder.

Setelah mengubah konfigurasi, bersihkan cache:

```bash
php artisan config:clear
```

Jangan menyimpan nomor rekening asli, password, atau informasi rahasia lainnya ke dalam repository GitHub.

### 2. Penyimpanan Bukti Transfer

Bukti pembayaran menggunakan private local storage dengan lokasi default:

```text
storage/app/private/payment-proofs
```

File tidak memiliki URL publik. Pelanggan hanya dapat melihat bukti pembayaran milik pesanannya sendiri, sedangkan administrator dapat melihat bukti pembayaran untuk keperluan verifikasi.

---

## Membuat Akun Administrator

Bake&Bite menggunakan pembatasan hak akses berdasarkan role pengguna.

Untuk membuat akun administrator, jalankan:

```bash
php artisan admin:create
```

Ikuti instruksi pada terminal untuk mengisi informasi akun administrator.

Alternatif untuk lingkungan development adalah mengisi variabel berikut pada `.env`:

```dotenv
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=password_yang_aman
```

Kemudian jalankan:

```bash
php artisan db:seed --class=AdminUserSeeder
```

Seeder tersebut hanya digunakan pada lingkungan non-production dan tidak akan menimpa akun administrator yang sudah ada.

Setelah akun dibuat, administrator dapat login melalui halaman login website. Menu admin hanya dapat diakses oleh pengguna yang memiliki hak akses administrator.

---

## Menjalankan Aplikasi

Setelah instalasi dan konfigurasi selesai, jalankan proses build frontend:

```bash
npm run build
```

Bersihkan cache aplikasi:

```bash
php artisan optimize:clear
```

Jalankan server Laravel:

```bash
php artisan serve
```

Buka browser dan akses:

```text
http://127.0.0.1:8000
```

Website Bake&Bite sekarang dapat digunakan melalui komputer lokal.

Untuk pengembangan frontend secara langsung, gunakan:

```bash
npm run dev
```

Biarkan proses Vite tetap berjalan selama pengembangan.

---

## Menjalankan Pengujian

Bake&Bite memiliki automated test untuk memeriksa fungsi aplikasi, termasuk autentikasi, pemesanan, hak akses, dan proses pembayaran.

Jalankan seluruh pengujian dengan:

```bash
php artisan test
```

Pengujian default menggunakan SQLite in-memory melalui konfigurasi `phpunit.xml`. Pastikan ekstensi PHP `pdo_sqlite` tersedia.

Jika ingin menjalankan test menggunakan database MySQL khusus pengujian, siapkan database terpisah dan sesuaikan konfigurasi environment pengujian. Jangan menggunakan database yang berisi data penting.

---

## Struktur Hak Akses

Bake&Bite memiliki dua jenis pengguna utama.

### Pelanggan

Pelanggan dapat:

- Melihat katalog dan detail produk.
- Mengelola keranjang belanja.
- Membuat pesanan.
- Memilih metode pembayaran.
- Mengunggah bukti transfer.
- Melihat riwayat pesanan.
- Melihat dan mencetak bukti transaksi.

Pelanggan tidak memiliki akses untuk mengelola produk, kategori, maupun melakukan verifikasi pembayaran.

### Administrator

Administrator dapat:

- Mengakses dashboard admin.
- Mengelola produk dan kategori.
- Melihat seluruh pesanan pelanggan.
- Memperbarui status pesanan.
- Melihat bukti transfer.
- Mengonfirmasi atau menolak pembayaran transfer.
- Menandai pembayaran COD sebagai lunas.

Akses administrator dilindungi oleh middleware autentikasi dan pemeriksaan role admin.

---

## Keamanan dan Batasan Sistem

Beberapa mekanisme keamanan yang diterapkan dalam aplikasi:

- Autentikasi pengguna untuk fitur keranjang, checkout, dan riwayat pesanan.
- Pembatasan akses halaman administrator berdasarkan role.
- Pemeriksaan kepemilikan pesanan sebelum pelanggan melihat detail atau bukti pembayaran.
- Validasi jumlah stok saat checkout.
- Penyimpanan snapshot harga produk pada detail pesanan agar harga transaksi historis tetap terjaga.
- Validasi format dan ukuran file bukti transfer.
- Penyimpanan bukti transfer secara privat.
- Pemeriksaan hak akses ketika administrator melakukan verifikasi pembayaran.
- Pembaruan status pembayaran melalui proses yang divalidasi di sisi server.

### Batasan Sistem

Aplikasi ini merupakan sistem pemesanan dan pengelolaan pesanan toko roti untuk kebutuhan proyek akademik.

Beberapa hal yang perlu diperhatikan:

1. Pembayaran transfer bank dilakukan secara manual di luar aplikasi.
2. Sistem tidak terhubung dengan payment gateway.
3. Verifikasi pembayaran dilakukan oleh administrator berdasarkan pemeriksaan mutasi rekening, bukan secara otomatis.
4. Sistem belum memiliki fitur OCR untuk membaca bukti transfer.
5. Sistem belum mengirim notifikasi otomatis melalui email atau layanan pesan.
6. Fitur pengembalian dana belum tersedia sebagai proses transaksi otomatis.
7. Data produk dan akun administrator perlu disiapkan pada instalasi baru.

---

## Informasi Pengembangan

**Nama Proyek:** Bake&Bite  
**Jenis Aplikasi:** Website E-Commerce Toko Roti  
**Framework:** Laravel 13  
**Bahasa Pemrograman:** PHP 8.3  
**Database:** MySQL / MariaDB  
**Mata Kuliah:** Pemrograman Web

**Repository GitHub:**

https://github.com/syawil66/UAS-PBW

**Branch:**

- `main` — versi stabil aplikasi.
- `final` — branch pengembangan fitur.

---

Bake&Bite dikembangkan sebagai proyek akademik untuk menerapkan konsep pengembangan aplikasi web, pengelolaan basis data, autentikasi dan otorisasi pengguna, transaksi pemesanan, serta pengelolaan pembayaran berbasis web.
