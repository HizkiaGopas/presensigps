<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dosen')) {
            Schema::create('dosen', function (Blueprint $table): void {
                $table->id();
                $table->string('nidn_nip', 30)->unique();
                $table->string('nama_lengkap', 120);
                $table->string('gelar_atau_jabatan', 120)->nullable();
                $table->string('alias_pdf', 120)->nullable();
                $table->string('email', 150)->nullable()->unique();
                $table->string('no_hp', 20)->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen');
    }
};
