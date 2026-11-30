<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat atau mempromosikan akun administrator secara aman.
 *
 * Password diminta secara interaktif (tersembunyi) atau dibaca dari stdin,
 * sehingga tidak pernah muncul di riwayat shell atau file konfigurasi.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'admin:create
                            {--email= : Email akun admin (opsional, akan ditanyakan bila kosong)}
                            {--name= : Nama tampilan akun admin}';

    protected $description = 'Membuat akun administrator baru atau mempromosikan akun yang sudah ada';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Email administrator');

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $this->info('Akun dengan email tersebut sudah ada.');

            if (! $this->confirm('Promosikan akun ini menjadi administrator?', false)) {
                return self::SUCCESS;
            }

            $user->markAsAdmin();
            $this->info('Akun '.$email.' sekarang memiliki hak akses administrator.');

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: $this->ask('Nama administrator', 'Administrator');
        $password = $this->secret('Password (minimal 12 karakter)');

        if ($password === null) {
            $this->error('Password tidak boleh kosong.');

            return self::FAILURE;
        }

        $confirmation = $this->secret('Ulangi password');

        if ($password !== $confirmation) {
            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password, // di-hash otomatis oleh cast "hashed"
        ]);

        $user->markAsAdmin();

        $this->info('Akun administrator '.$email.' berhasil dibuat.');

        return self::SUCCESS;
    }
}
