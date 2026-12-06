<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan PRIMARY KEY + AUTO_INCREMENT pada `presensi.id`
 * serta nullability & panjang kolom `karyawan` (`jabatan`, `no_hp`, `remember_token`)
 * untuk database MySQL/MariaDB yang awalnya dibuat manual.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // 1. Pastikan `presensi.id` memiliki PRIMARY KEY dan AUTO_INCREMENT
        $hasPrimary = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'presensi'
               AND CONSTRAINT_TYPE = 'PRIMARY KEY'"
        );

        if (! $hasPrimary) {
            DB::statement('ALTER TABLE presensi ADD PRIMARY KEY (id)');
        }

        $idColumn = DB::selectOne(
            "SELECT COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'presensi'
               AND COLUMN_NAME = 'id'"
        );

        if ($idColumn && stripos((string) $idColumn->EXTRA, 'auto_increment') === false) {
            DB::statement('ALTER TABLE presensi MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        }

        // 2. Selaraskan kolom `karyawan` agar cocok dengan migrasi & validasi KaryawanController
        DB::statement('ALTER TABLE karyawan MODIFY COLUMN jabatan VARCHAR(100) NULL');
        DB::statement('ALTER TABLE karyawan MODIFY COLUMN no_hp VARCHAR(20) NULL');
        DB::statement('ALTER TABLE karyawan MODIFY COLUMN remember_token VARCHAR(100) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        // Tidak di-rollback otomatis untuk menjaga integritas data eksisting.
    }
};

