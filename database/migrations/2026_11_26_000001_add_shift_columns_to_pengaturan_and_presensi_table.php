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
        // 1. Kolom Shift pada Pengaturan Kantor
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            if (!Schema::hasColumn('pengaturan_kantor', 'jam_masuk_pagi')) {
                $table->time('jam_masuk_pagi')->nullable()->default('08:00:00')->after('jam_masuk');
                $table->time('jam_pulang_pagi')->nullable()->default('12:00:00')->after('jam_masuk_pagi');
                $table->time('batas_terlambat_pagi')->nullable()->default('08:15:00')->after('jam_pulang_pagi');
                $table->time('jam_masuk_siang')->nullable()->default('12:00:00')->after('batas_terlambat_pagi');
                $table->time('jam_pulang_siang')->nullable()->default('16:00:00')->after('jam_masuk_siang');
                $table->time('batas_terlambat_siang')->nullable()->default('12:15:00')->after('jam_pulang_siang');
            }
        });

        // 2. Kolom Shift pada Tabel Presensi
        Schema::table('presensi', function (Blueprint $table) {
            if (!Schema::hasColumn('presensi', 'shift')) {
                $table->string('shift', 30)->default('Full Day')->after('status');
            }
        });

        // 3. Kolom Alasan & Jumlah Terlambat pada Tabel Surat Peringatan
        Schema::table('surat_peringatan', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_peringatan', 'alasan')) {
                $table->string('alasan', 255)->nullable()->after('jumlah_alpha');
            }
            if (!Schema::hasColumn('surat_peringatan', 'jumlah_terlambat')) {
                $table->integer('jumlah_terlambat')->default(0)->after('alasan');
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
                'jam_masuk_pagi',
                'jam_pulang_pagi',
                'batas_terlambat_pagi',
                'jam_masuk_siang',
                'jam_pulang_siang',
                'batas_terlambat_siang',
            ]);
        });

        Schema::table('presensi', function (Blueprint $table) {
            $table->dropColumn('shift');
        });

        Schema::table('surat_peringatan', function (Blueprint $table) {
            $table->dropColumn(['alasan', 'jumlah_terlambat']);
        });
    }
};
