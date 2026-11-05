<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel presensi.
     *
     * Kolom penting:
     *  - nik         : Foreign Key ke tabel karyawan (string)
     *  - tgl_presensi: Tanggal absensi (date) — dipakai untuk cek "sudah absen hari ini?"
     *  - jam_in      : Jam masuk (time, nullable)
     *  - jam_out     : Jam pulang (time, nullable)
     *  - foto_in     : Path file foto selfie masuk (string, nullable)
     *  - foto_out    : Path file foto selfie pulang (string, nullable)
     *  - lokasi_in   : Koordinat saat masuk "lat,lng" (string, nullable)
     *  - lokasi_out  : Koordinat saat pulang "lat,lng" (string, nullable)
     *
     * Logika presensi (sesuai CONTEXT.md §Pengkondisian):
     *  - MASUK  : INSERT baru → isi jam_in, foto_in, lokasi_in
     *  - PULANG : UPDATE record hari ini → isi jam_out, foto_out, lokasi_out
     */
    public function up(): void
    {
        if (! Schema::hasTable('presensi')) {
            Schema::create('presensi', function (Blueprint $table) {
                $table->id();
                $table->string('nik', 20);
                $table->foreign('nik')
                    ->references('nik')
                    ->on('karyawan')
                    ->onDelete('cascade');
                $table->date('tgl_presensi');
                $table->time('jam_in')->nullable();
                $table->string('foto_in')->nullable();
                $table->string('lokasi_in')->nullable();
                $table->time('jam_out')->nullable();
                $table->string('foto_out')->nullable();
                $table->string('lokasi_out')->nullable();
                $table->timestamps();
                $table->unique(['nik', 'tgl_presensi']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
