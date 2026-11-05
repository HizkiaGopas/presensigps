<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = Str::random(32);
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'password' => $password,
            ],
        );

        if ($this->command !== null) {
            if ($admin->wasRecentlyCreated) {
                $this->command->info('Akun admin berhasil dibuat.');
                $this->command->line('Email: '.$admin->email);
                $this->command->line('Password sementara: '.$password);
            } else {
                $this->command->info('Akun admin admin@example.com sudah ada; password tidak diubah.');
            }
        }
    }
}
