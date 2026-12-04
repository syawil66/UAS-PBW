<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rekening Toko untuk Transfer Bank Manual
    |--------------------------------------------------------------------------
    |
    | Nilai ini ditampilkan kepada pelanggan saat checkout dan pada halaman
    | instruksi pembayaran. Isi dengan rekening toko yang sebenarnya melalui
    | variabel lingkungan. Nilai default sengaja berupa placeholder yang jelas
    | agar tidak pernah tampil sebagai rekening palsu yang terlihat asli.
    |
    */

    'bank' => [
        'name' => env('BANK_NAME', 'Bank Contoh (Placeholder)'),
        'account_holder' => env('BANK_ACCOUNT_HOLDER', 'Bake & Bite (Placeholder)'),
        'account_number' => env('BANK_ACCOUNT_NUMBER', '0000000000'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan Bukti Transfer
    |--------------------------------------------------------------------------
    |
    | Bukti transfer disimpan pada disk privat (default: local, yang mengarah
    | ke storage/app/private). File tidak pernah disajikan melalui URL publik.
    |
    */

    'proof' => [
        'disk' => env('PAYMENT_PROOF_DISK', 'local'),
        'max_kb' => 2048,
        'extensions' => ['jpg', 'jpeg', 'png'],
        'mimetypes' => ['image/jpeg', 'image/png'],
    ],

];
