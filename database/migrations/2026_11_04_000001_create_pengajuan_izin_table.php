<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel pengajuan izin, sakit, dan cuti karyawan.
     * Menggunakan foreign key nik yang mereferensikan karyawan(nik) dengan cascade delete.
     * Status default 'disetujui' (auto-approved), dengan hak akses admin untuk melakukan penolakan (reject).
     */
    public function up(): void
    {
        if (! Schema::hasTable('pengajuan_izin')) {
            Schema::create('pengajuan_izin', function (Blueprint $table) {
                $table->id();
                $table->string('nik', 20);
                $table->date('tgl_mulai');
                $table->date('tgl_selesai');
                $table->enum('jenis', ['izin', 'sakit', 'cuti']);
                $table->text('keterangan');
                $table->string('lampiran')->nullable();
                $table->string('status', 20)->default('disetujui');
                $table->text('alasan_tolak')->nullable();
                $table->timestamps();

                $table->foreign('nik')
                    ->references('nik')
                    ->on('karyawan')
                    ->onDelete('cascade');

                $table->index(['nik', 'tgl_mulai']);
                $table->index(['status', 'tgl_mulai']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izin');
    }
};
