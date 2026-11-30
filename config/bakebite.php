<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kredensial Admin Awal (development / staging)
    |--------------------------------------------------------------------------
    |
    | AdminUserSeeder hanya membuat akun admin bila kedua nilai di bawah ini
    | terisi, dan seeder tersebut otomatis dilewati pada environment
    | "production". Jangan pernah mengisi nilai default yang dapat ditebak.
    |
    | Untuk production gunakan:
    |     php artisan admin:create
    |
    */

    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
