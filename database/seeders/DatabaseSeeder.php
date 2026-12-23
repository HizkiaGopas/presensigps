<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $adminPassword = Str::random(32);
        $admin = User::firstOrCreate(
            ['email' => 'admin@kantor.com'],
            [
                'name' => 'Administrator',
                'nim' => '1234567',
                'role' => 'admin',
                'password' => $adminPassword,
            ],
        );

        $dosenPassword = Str::random(32);
        $dosen = User::firstOrCreate(
            ['email' => 'dosen@kantor.com'],
            [
                'name' => 'Dosen',
                'nim' => '123456',
                'role' => 'dosen',
                'password' => $dosenPassword,
            ],
        );

        if ($this->command !== null) {
            if ($admin->wasRecentlyCreated) {
                $this->command->info('Akun admin berhasil dibuat.');
                $this->command->line('Email: '.$admin->email);
                $this->command->line('NIM: '.$admin->nim);
                $this->command->line('Password sementara: '.$adminPassword);
            } else {
                $this->command->info('Akun admin admin@kantor.com sudah ada; password tidak diubah.');
            }

            if ($dosen->wasRecentlyCreated) {
                $this->command->info('Akun dosen berhasil dibuat.');
                $this->command->line('Email: '.$dosen->email);
                $this->command->line('NIM: '.$dosen->nim);
                $this->command->line('Password sementara: '.$dosenPassword);
            } else {
                $this->command->info('Akun dosen dosen@kantor.com sudah ada; password tidak diubah.');
            }
        }
    }
}
