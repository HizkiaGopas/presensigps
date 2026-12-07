<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('presensi')) {
            return;
        }

        if (Schema::hasColumn('presensi', 'jam_out')) {
            Schema::table('presensi', function (Blueprint $table): void {
                $table->dropColumn('jam_out');
            });
        }

        if (Schema::hasColumn('presensi', 'foto_out')) {
            Schema::table('presensi', function (Blueprint $table): void {
                $table->dropColumn('foto_out');
            });
        }

        if (Schema::hasColumn('presensi', 'lokasi_out')) {
            Schema::table('presensi', function (Blueprint $table): void {
                $table->dropColumn('lokasi_out');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('presensi')) {
            return;
        }

        if (! Schema::hasColumn('presensi', 'jam_out')) {
            Schema::table('presensi', function (Blueprint $table): void {
                $table->time('jam_out')->nullable();
            });
        }

        if (! Schema::hasColumn('presensi', 'foto_out')) {
            Schema::table('presensi', function (Blueprint $table): void {
                $table->string('foto_out')->nullable();
            });
        }

        if (! Schema::hasColumn('presensi', 'lokasi_out')) {
            Schema::table('presensi', function (Blueprint $table): void {
                $table->string('lokasi_out', 100)->nullable();
            });
        }
    }
};
