<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel karyawan.
     * Primary Key menggunakan 'nik' (string), bukan auto-increment id.
     * Sesuai CONTEXT.md: Primary Key Karyawan menggunakan nik (String).
     */
    public function up(): void
    {
        if (! Schema::hasTable('karyawan')) {
            Schema::create('karyawan', function (Blueprint $table) {
                $table->string('nik', 20)->primary();
                $table->string('nama_lengkap', 100);
                $table->string('jabatan', 100)->nullable();
                $table->string('no_hp', 20)->nullable();
                $table->string('foto')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan');
    }
};
