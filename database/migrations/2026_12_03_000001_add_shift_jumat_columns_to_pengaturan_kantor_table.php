<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturan_kantor', 'jam_pulang_jumat')) {
                $table->time('jam_pulang_jumat')->nullable()->default(null)->change();
            }
            if (!Schema::hasColumn('pengaturan_kantor', 'jam_masuk_jumat')) {
                $table->time('jam_masuk_jumat')->nullable()->after('batas_akhir_pulang_siang');
            }
            if (!Schema::hasColumn('pengaturan_kantor', 'batas_terlambat_jumat')) {
                $table->time('batas_terlambat_jumat')->nullable()->after('jam_masuk_jumat');
            }
            if (!Schema::hasColumn('pengaturan_kantor', 'batas_akhir_masuk_jumat')) {
                $table->time('batas_akhir_masuk_jumat')->nullable()->after('batas_terlambat_jumat');
            }
            if (!Schema::hasColumn('pengaturan_kantor', 'batas_akhir_pulang_jumat')) {
                $table->time('batas_akhir_pulang_jumat')->nullable()->after('jam_pulang_jumat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            foreach ([
                'batas_akhir_pulang_jumat',
                'batas_akhir_masuk_jumat',
                'batas_terlambat_jumat',
                'jam_masuk_jumat',
            ] as $col) {
                if (Schema::hasColumn('pengaturan_kantor', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
