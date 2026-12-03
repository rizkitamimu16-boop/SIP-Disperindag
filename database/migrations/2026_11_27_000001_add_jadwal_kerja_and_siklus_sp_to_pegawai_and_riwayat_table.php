<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawai', 'shift')) {
                $table->string('shift', 20)->default('Full Day')->after('status');
            }
            if (!Schema::hasColumn('pegawai', 'hari_kerja')) {
                $table->json('hari_kerja')->nullable()->after('shift');
            }
            if (!Schema::hasColumn('pegawai', 'siklus_sp_aktif')) {
                $table->unsignedInteger('siklus_sp_aktif')->default(1)->after('hari_kerja');
            }
        });

        if (!Schema::hasTable('riwayat_jadwal_pegawai')) {
            Schema::create('riwayat_jadwal_pegawai', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
                $table->string('shift', 20)->default('Full Day');
                $table->json('hari_kerja');
                $table->date('tanggal_mulai');
                $table->foreignId('diubah_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
                $table->text('alasan_perubahan')->nullable();
                $table->timestamps();

                $table->index(['pegawai_id', 'tanggal_mulai'], 'riwayat_jadwal_peg_tgl_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_jadwal_pegawai');

        Schema::table('pegawai', function (Blueprint $table) {
            foreach (['siklus_sp_aktif', 'hari_kerja', 'shift'] as $col) {
                if (Schema::hasColumn('pegawai', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
