<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengaturan_kantor') && ! Schema::hasColumn('pengaturan_kantor', 'wajib_qr')) {
            Schema::table('pengaturan_kantor', function (Blueprint $table) {
                $table->boolean('wajib_qr')->default(true)->after('radius_maks');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengaturan_kantor') && Schema::hasColumn('pengaturan_kantor', 'wajib_qr')) {
            Schema::table('pengaturan_kantor', function (Blueprint $table) {
                $table->dropColumn('wajib_qr');
            });
        }
    }
};
