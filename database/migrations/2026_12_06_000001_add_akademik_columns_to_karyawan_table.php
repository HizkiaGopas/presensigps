<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('karyawan')) {
            Schema::table('karyawan', function (Blueprint $table): void {
                if (! Schema::hasColumn('karyawan', 'cohort')) {
                    $table->string('cohort', 30)->nullable()->index()->after('jabatan');
                }
                if (! Schema::hasColumn('karyawan', 'kelas')) {
                    $table->string('kelas', 10)->nullable()->index()->after('cohort');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('karyawan')) {
            Schema::table('karyawan', function (Blueprint $table): void {
                if (Schema::hasColumn('karyawan', 'kelas')) {
                    $table->dropIndex(['kelas']);
                    $table->dropColumn('kelas');
                }
                if (Schema::hasColumn('karyawan', 'cohort')) {
                    $table->dropIndex(['cohort']);
                    $table->dropColumn('cohort');
                }
            });
        }
    }
};
