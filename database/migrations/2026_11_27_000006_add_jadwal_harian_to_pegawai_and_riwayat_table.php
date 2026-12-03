<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawai', 'jadwal_harian')) {
                $table->json('jadwal_harian')->nullable()->after('hari_kerja');
            }
        });

        Schema::table('riwayat_jadwal_pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_jadwal_pegawai', 'jadwal_harian')) {
                $table->json('jadwal_harian')->nullable()->after('hari_kerja');
            }
            if (!Schema::hasColumn('riwayat_jadwal_pegawai', 'jadwal_sebelumnya')) {
                $table->json('jadwal_sebelumnya')->nullable()->after('jadwal_harian');
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_jadwal_pegawai', function (Blueprint $table) {
            foreach (['jadwal_sebelumnya', 'jadwal_harian'] as $col) {
                if (Schema::hasColumn('riwayat_jadwal_pegawai', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('pegawai', function (Blueprint $table) {
            if (Schema::hasColumn('pegawai', 'jadwal_harian')) {
                $table->dropColumn('jadwal_harian');
            }
        });
    }
};
