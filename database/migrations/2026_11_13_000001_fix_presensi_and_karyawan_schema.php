<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Safe migration: menyesuaikan tabel presensi & karyawan yang dibuat manual
 * dengan skema yang dibutuhkan aplikasi saat ini.
 *
 * Prinsip: TIDAK menghapus data, hanya menambah/mengubah kolom yang kurang.
 * Kompatibel dengan MariaDB (Laragon) maupun MySQL 8+.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // ─────────────────────────────────────────────
        // 1. KARYAWAN — tambah kolom yang belum ada
        // ─────────────────────────────────────────────

        // Ubah nik char(5) → varchar(20) jika perlu
        $nikTypeK = DB::selectOne(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME   = 'karyawan'
               AND COLUMN_NAME  = 'nik'"
        );
        if ($nikTypeK && strtolower($nikTypeK->COLUMN_TYPE) !== 'varchar(20)') {
            DB::statement('ALTER TABLE karyawan MODIFY COLUMN nik VARCHAR(20) NOT NULL');
        }

        Schema::table('karyawan', function (Blueprint $table) {
            if (! Schema::hasColumn('karyawan', 'email')) {
                $table->string('email')->nullable()->unique()->after('no_hp');
            }
            if (! Schema::hasColumn('karyawan', 'foto')) {
                $table->string('foto')->nullable()->after('email');
            }
            if (! Schema::hasColumn('karyawan', 'created_at')) {
                $table->timestamps();
            }
        });

        // ─────────────────────────────────────────────
        // 2. PRESENSI — rename + tambah kolom
        // ─────────────────────────────────────────────

        // 2a. Rename `location` → `lokasi_in` pakai CHANGE COLUMN (kompatibel MariaDB)
        $hasLocation = Schema::hasColumn('presensi', 'location');
        $hasLokIn = Schema::hasColumn('presensi', 'lokasi_in');

        if ($hasLocation && ! $hasLokIn) {
            DB::statement(
                'ALTER TABLE presensi CHANGE COLUMN `location` `lokasi_in` VARCHAR(100) NULL'
            );
        }

        // 2b. Tambah kolom yang belum ada
        Schema::table('presensi', function (Blueprint $table) {
            if (! Schema::hasColumn('presensi', 'lokasi_out')) {
                $table->string('lokasi_out', 100)->nullable()->after('foto_out');
            }
            if (! Schema::hasColumn('presensi', 'created_at')) {
                $table->timestamps();
            }
        });

        // 2c. Buat jam_in, jam_out, foto_in, foto_out menjadi nullable
        $nullableCols = [
            'jam_in' => 'ALTER TABLE presensi MODIFY COLUMN jam_in TIME NULL',
            'jam_out' => 'ALTER TABLE presensi MODIFY COLUMN jam_out TIME NULL',
            'foto_in' => 'ALTER TABLE presensi MODIFY COLUMN foto_in VARCHAR(255) NULL',
            'foto_out' => 'ALTER TABLE presensi MODIFY COLUMN foto_out VARCHAR(255) NULL',
        ];
        foreach ($nullableCols as $col => $sql) {
            if (Schema::hasColumn('presensi', $col)) {
                $info = DB::selectOne(
                    "SELECT IS_NULLABLE FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME   = 'presensi'
                       AND COLUMN_NAME  = ?",
                    [$col]
                );
                if ($info && $info->IS_NULLABLE === 'NO') {
                    DB::statement($sql);
                }
            }
        }

        // 2d. Ubah nik pada presensi dari char(5) → varchar(20)
        $nikTypeP = DB::selectOne(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME   = 'presensi'
               AND COLUMN_NAME  = 'nik'"
        );
        if ($nikTypeP && strtolower($nikTypeP->COLUMN_TYPE) !== 'varchar(20)') {
            // Drop FK jika ada sebelum ALTER
            $fkRow = DB::selectOne(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA          = DATABASE()
                   AND TABLE_NAME            = 'presensi'
                   AND COLUMN_NAME           = 'nik'
                   AND REFERENCED_TABLE_NAME = 'karyawan'"
            );
            if ($fkRow) {
                DB::statement("ALTER TABLE presensi DROP FOREIGN KEY `{$fkRow->CONSTRAINT_NAME}`");
            }
            DB::statement('ALTER TABLE presensi MODIFY COLUMN nik VARCHAR(20) NOT NULL');
            // Tambah FK kembali
            $fkExists = DB::selectOne(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME   = 'presensi'
                   AND COLUMN_NAME  = 'nik'
                   AND REFERENCED_TABLE_NAME = 'karyawan'"
            );
            if (! $fkExists) {
                DB::statement(
                    'ALTER TABLE presensi ADD CONSTRAINT fk_presensi_nik
                     FOREIGN KEY (nik) REFERENCES karyawan(nik) ON DELETE CASCADE'
                );
            }
        }

        // 2e. Tambah unique constraint (nik, tgl_presensi) jika belum ada
        $anyUnique = DB::select(
            "SELECT INDEX_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME   = 'presensi'
               AND NON_UNIQUE   = 0
               AND COLUMN_NAME IN ('nik', 'tgl_presensi')
             GROUP BY INDEX_NAME
             HAVING COUNT(DISTINCT COLUMN_NAME) = 2"
        );
        if (empty($anyUnique)) {
            DB::statement(
                'ALTER TABLE presensi
                 ADD UNIQUE KEY presensi_nik_tgl_presensi_unique (nik, tgl_presensi)'
            );
        }
    }

    public function down(): void
    {
        // Tidak di-rollback otomatis — rollback manual jika diperlukan
    }
};
