<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_izin')) {
            Schema::table('pengajuan_izin', function (Blueprint $table): void {
                $table->string('status', 20)->default('menunggu')->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengajuan_izin')) {
            Schema::table('pengajuan_izin', function (Blueprint $table): void {
                $table->string('status', 20)->default('disetujui')->change();
            });
        }
    }
};
