<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jadwal_kuliah')) {
            Schema::create('jadwal_kuliah', function (Blueprint $table): void {
                $table->id();
                $table->unsignedSmallInteger('minggu_ke')->nullable()->index();
                $table->string('tahun_akademik', 20)->nullable();
                $table->date('tanggal')->index();
                $table->string('cohort', 30)->index();
                $table->string('kelas', 10)->nullable()->index();
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->unsignedSmallInteger('pertemuan_ke')->nullable();
                $table->string('mata_kuliah', 200);
                $table->string('dosen_pengampu', 200)->nullable();
                $table->unsignedSmallInteger('buka_sebelum_menit')->default(15);
                $table->unsignedSmallInteger('toleransi_terlambat_menit')->default(15);
                $table->string('sumber_file', 255)->nullable();
                $table->timestamps();

                $table->index(['tanggal', 'cohort', 'kelas'], 'jadwal_tanggal_cohort_kelas_idx');
            });
        }

        if (! Schema::hasTable('jadwal_kuliah_dosen')) {
            Schema::create('jadwal_kuliah_dosen', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('jadwal_kuliah_id')
                    ->constrained('jadwal_kuliah')
                    ->cascadeOnDelete();
                $table->foreignId('dosen_id')
                    ->constrained('dosen')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['jadwal_kuliah_id', 'dosen_id'], 'jadwal_dosen_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kuliah_dosen');
        Schema::dropIfExists('jadwal_kuliah');
    }
};
