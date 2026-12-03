<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturan_kantor', 'batas_akhir_masuk_jumat')) {
                $table->dropColumn('batas_akhir_masuk_jumat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            if (!Schema::hasColumn('pengaturan_kantor', 'batas_akhir_masuk_jumat')) {
                $table->time('batas_akhir_masuk_jumat')->nullable()->after('batas_terlambat_jumat');
            }
        });
    }
};
