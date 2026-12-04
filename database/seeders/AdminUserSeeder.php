<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat akun administrator awal untuk lingkungan development.
 *
 * Kredensial TIDAK di-hardcode. Seeder hanya berjalan bila dua kondisi
 * berikut terpenuhi:
 *
 *  1. Aplikasi tidak berjalan di environment "production".
 *  2. Variabel ADMIN_EMAIL dan ADMIN_PASSWORD diisi pada .env.
 *
 * Untuk production, gunakan `php artisan admin:create` yang meminta
 * password secara interaktif dan tidak menyimpannya di mana pun.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn(
                'AdminUserSeeder dilewati pada environment production. '
                .'Gunakan "php artisan admin:create" untuk membuat akun admin.'
            );

            return;
        }

        $email = config('bakebite.admin.email');
        $password = config('bakebite.admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn(
                'AdminUserSeeder dilewati: set ADMIN_EMAIL dan ADMIN_PASSWORD di .env '
                .'(atau gunakan "php artisan admin:create").'
            );

            return;
        }

        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists) {
            $this->command?->info(
                'Akun admin untuk '.$email.' sudah ada; password, role, dan data lainnya tidak diubah.'
            );

            return;
        }

        $user->name = 'Administrator';
        $user->password = $password; // di-hash otomatis oleh cast "hashed"
        $user->is_admin = true;
        $user->save();

        $this->command?->info('Akun admin dibuat untuk '.$email);
    }
}
