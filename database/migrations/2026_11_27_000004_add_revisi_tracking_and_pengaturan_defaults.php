<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan_kegiatan', 'jumlah_revisi')) {
                $table->unsignedInteger('jumlah_revisi')->default(0)->after('status_verifikasi');
            }
            if (!Schema::hasColumn('laporan_kegiatan', 'terakhir_direvisi_pada')) {
                $table->timestamp('terakhir_direvisi_pada')->nullable()->after('jumlah_revisi');
            }
        });

        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            if (!Schema::hasColumn('pengaturan_kantor', 'jam_mengaji_mulai')) {
                $table->time('jam_mengaji_mulai')->default('08:00:00')->after('is_wfh_jumat');
            }
            if (!Schema::hasColumn('pengaturan_kantor', 'jam_mengaji_selesai')) {
                $table->time('jam_mengaji_selesai')->default('10:00:00')->after('jam_mengaji_mulai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            foreach (['jam_mengaji_selesai', 'jam_mengaji_mulai'] as $col) {
                if (Schema::hasColumn('pengaturan_kantor', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            foreach (['terakhir_direvisi_pada', 'jumlah_revisi'] as $col) {
                if (Schema::hasColumn('laporan_kegiatan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
