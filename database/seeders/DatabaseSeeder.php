<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeder demo hanya untuk environment non-production.
        // Database production tidak boleh berisi akun contoh dengan
        // password default yang diketahui publik.
        if (app()->environment('production')) {
            $this->command?->warn('DatabaseSeeder: data demo dilewati pada environment production.');

            return;
        }

        // Idempoten: jangan buat ulang bila akun demo sudah ada, dan jangan
        // menimpa nama, password, role, atau data lain milik user tersebut.
        $demoUser = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'User Test',
                'password' => 'password',
            ]
        );

        if ($demoUser->wasRecentlyCreated) {
            $demoUser->forceFill(['email_verified_at' => now()])->save();
        }

        $this->call(AdminUserSeeder::class);
    }
}
