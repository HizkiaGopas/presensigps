<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel pengaturan koordinat kantor dan radius absensi.
     *
     * Menyimpan konfigurasi lokasi kantor yang digunakan oleh
     * PresensiController untuk validasi radius Haversine.
     *
     * Desain single-row: hanya ada satu baris pengaturan (id = 1).
     * Semua kolom nullable agar kondisi "belum dikonfigurasi" bisa
     * dideteksi secara eksplisit dan tidak menggunakan nilai default
     * yang berpotensi menyesatkan.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pengaturan_kantor')) {
            Schema::create('pengaturan_kantor', function (Blueprint $table) {
                $table->id();
                $table->decimal('lat_kantor', 10, 7)->nullable()->comment('Latitude kantor (derajat desimal)');
                $table->decimal('lng_kantor', 10, 7)->nullable()->comment('Longitude kantor (derajat desimal)');
                $table->unsignedInteger('radius_maks')->nullable()->comment('Radius maksimum absensi dalam meter');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_kantor');
    }
};
