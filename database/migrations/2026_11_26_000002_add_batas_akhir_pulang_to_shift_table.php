<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            if (!Schema::hasColumn('pengaturan_kantor', 'batas_akhir_pulang_pagi')) {
                $table->time('batas_akhir_pulang_pagi')->nullable()->default('15:00:00')->after('batas_terlambat_pagi');
            }
            if (!Schema::hasColumn('pengaturan_kantor', 'batas_akhir_pulang_siang')) {
                $table->time('batas_akhir_pulang_siang')->nullable()->default('18:00:00')->after('batas_terlambat_siang');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            $table->dropColumn([
                'batas_akhir_pulang_pagi',
                'batas_akhir_pulang_siang',
            ]);
        });
    }
};
