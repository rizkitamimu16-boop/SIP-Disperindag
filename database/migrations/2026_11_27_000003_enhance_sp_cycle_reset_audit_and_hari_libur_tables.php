<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_alpha', function (Blueprint $table) {
            if (!Schema::hasColumn('catatan_alpha', 'jenis_pelanggaran')) {
                $table->string('jenis_pelanggaran', 30)->default('Alpha')->after('alasan');
            }
            if (!Schema::hasColumn('catatan_alpha', 'presensi_id')) {
                $table->foreignId('presensi_id')->nullable()->after('siklus_sp')->constrained('presensi')->nullOnDelete();
            }
            if (!Schema::hasColumn('catatan_alpha', 'status')) {
                $table->string('status', 30)->default('Aktif')->after('presensi_id');
            }
            if (!Schema::hasIndex('catatan_alpha', 'catatan_alpha_pegawai_siklus_status_idx')) {
                $table->index(['pegawai_id', 'siklus_sp', 'status'], 'catatan_alpha_pegawai_siklus_status_idx');
            }
        });

        Schema::table('surat_peringatan', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_peringatan', 'siklus_sp')) {
                $table->unsignedInteger('siklus_sp')->default(1)->after('pegawai_id');
            }
        });

        $dupSp = DB::table('surat_peringatan')
            ->select('pegawai_id', 'siklus_sp', 'tingkat_sp')
            ->groupBy('pegawai_id', 'siklus_sp', 'tingkat_sp')
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($dupSp->isNotEmpty()) {
            throw new \RuntimeException(
                'Migrasi dihentikan karena ditemukan duplikasi data surat_peringatan pada (pegawai_id, siklus_sp, tingkat_sp): '
                . $dupSp->toJson()
            );
        }

        Schema::table('surat_peringatan', function (Blueprint $table) {
            if (!Schema::hasIndex('surat_peringatan', 'sp_pegawai_siklus_tingkat_unique')) {
                $table->unique(['pegawai_id', 'siklus_sp', 'tingkat_sp'], 'sp_pegawai_siklus_tingkat_unique');
            }
        });

        if (!Schema::hasTable('riwayat_reset_sp')) {
            Schema::create('riwayat_reset_sp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
                $table->unsignedInteger('siklus_sebelumnya');
                $table->unsignedInteger('siklus_baru');
                $table->unsignedInteger('jumlah_pelanggaran')->default(0);
                $table->unsignedBigInteger('max_presensi_id')->nullable();
                $table->text('alasan');
                $table->foreignId('direset_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
                $table->timestamps();

                $table->index(['pegawai_id', 'created_at'], 'riwayat_reset_sp_pegawai_idx');
            });
        }

        if (!Schema::hasTable('hari_libur')) {
            Schema::create('hari_libur', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('nama_libur', 255);
                $table->string('sumber', 50)->default('manual');
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('riwayat_reset_sp');

        Schema::table('surat_peringatan', function (Blueprint $table) {
            if (Schema::hasIndex('surat_peringatan', 'sp_pegawai_siklus_tingkat_unique')) {
                $table->dropUnique('sp_pegawai_siklus_tingkat_unique');
            }
            if (Schema::hasColumn('surat_peringatan', 'siklus_sp')) {
                $table->dropColumn('siklus_sp');
            }
        });

        Schema::table('catatan_alpha', function (Blueprint $table) {
            if (Schema::hasIndex('catatan_alpha', 'catatan_alpha_pegawai_siklus_status_idx')) {
                $table->dropIndex('catatan_alpha_pegawai_siklus_status_idx');
            }
            if (Schema::hasColumn('catatan_alpha', 'presensi_id')) {
                $table->dropConstrainedForeignId('presensi_id');
            }
            foreach (['status', 'jenis_pelanggaran'] as $col) {
                if (Schema::hasColumn('catatan_alpha', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
