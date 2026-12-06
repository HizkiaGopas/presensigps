<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('presensi')) {
            Schema::table('presensi', function (Blueprint $table): void {
                if (! Schema::hasColumn('presensi', 'jadwal_kuliah_id')) {
                    $table->foreignId('jadwal_kuliah_id')
                        ->nullable()
                        ->after('nik')
                        ->constrained('jadwal_kuliah')
                        ->cascadeOnDelete();
                }

                if (! Schema::hasIndex('presensi', 'presensi_nik_jadwal_unique')) {
                    $table->unique(['nik', 'jadwal_kuliah_id'], 'presensi_nik_jadwal_unique');
                }
            });

            if (Schema::hasIndex('presensi', 'presensi_nik_tgl_presensi_unique')) {
                Schema::table('presensi', function (Blueprint $table): void {
                    $table->dropUnique('presensi_nik_tgl_presensi_unique');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presensi')) {
            if (! Schema::hasIndex('presensi', 'presensi_nik_tgl_presensi_unique')) {
                Schema::table('presensi', function (Blueprint $table): void {
                    $table->unique(['nik', 'tgl_presensi'], 'presensi_nik_tgl_presensi_unique');
                });
            }

            Schema::table('presensi', function (Blueprint $table): void {
                if (Schema::hasIndex('presensi', 'presensi_nik_jadwal_unique')) {
                    $table->dropUnique('presensi_nik_jadwal_unique');
                }
                if (Schema::hasColumn('presensi', 'jadwal_kuliah_id')) {
                    $table->dropConstrainedForeignId('jadwal_kuliah_id');
                }
            });
        }
    }
};
