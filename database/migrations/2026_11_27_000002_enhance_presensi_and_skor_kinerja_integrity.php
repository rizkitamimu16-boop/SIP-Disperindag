<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            if (!Schema::hasColumn('presensi', 'jenis_kehadiran')) {
                $table->string('jenis_kehadiran', 30)->default('Reguler')->after('shift');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE presensi MODIFY COLUMN status ENUM('Hadir', 'Terlambat', 'WFH', 'Alpha', 'Izin', 'Cuti', 'Dinas Luar', 'Sakit') NOT NULL DEFAULT 'Hadir'");
            DB::statement("ALTER TABLE skor_kinerja MODIFY COLUMN status ENUM('Final', 'Draft', 'Belum Lengkap') NOT NULL DEFAULT 'Draft'");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::table('presensi', function (Blueprint $table) {
                $table->string('status', 30)->default('Hadir')->change();
            });
            Schema::table('skor_kinerja', function (Blueprint $table) {
                $table->string('status', 30)->default('Draft')->change();
            });
        }

        // Pastikan tidak ada duplikat historis sebelum memasang UNIQUE constraint (tanpa menghapus data otomatis)
        $dupPresensi = DB::table('presensi')
            ->select('pegawai_id', 'tanggal')
            ->groupBy('pegawai_id', 'tanggal')
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($dupPresensi->isNotEmpty()) {
            throw new \RuntimeException(
                'Migrasi dihentikan karena ditemukan duplikasi data presensi pada (pegawai_id, tanggal): '
                . $dupPresensi->toJson()
            );
        }

        $dupSkor = DB::table('skor_kinerja')
            ->select('pegawai_id', 'periode')
            ->groupBy('pegawai_id', 'periode')
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($dupSkor->isNotEmpty()) {
            throw new \RuntimeException(
                'Migrasi dihentikan karena ditemukan duplikasi data skor_kinerja pada (pegawai_id, periode): '
                . $dupSkor->toJson()
            );
        }

        Schema::table('presensi', function (Blueprint $table) {
            if (!Schema::hasIndex('presensi', 'presensi_pegawai_tanggal_unique')) {
                $table->unique(['pegawai_id', 'tanggal'], 'presensi_pegawai_tanggal_unique');
            }
            if (!Schema::hasIndex('presensi', 'presensi_tanggal_status_idx')) {
                $table->index(['tanggal', 'status'], 'presensi_tanggal_status_idx');
            }
        });

        Schema::table('skor_kinerja', function (Blueprint $table) {
            if (!Schema::hasIndex('skor_kinerja', 'skor_kinerja_pegawai_periode_unique')) {
                $table->unique(['pegawai_id', 'periode'], 'skor_kinerja_pegawai_periode_unique');
            }
        });

        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            if (!Schema::hasIndex('laporan_kegiatan', 'kegiatan_pegawai_tanggal_status_idx')) {
                $table->index(['pegawai_id', 'tanggal', 'status_verifikasi'], 'kegiatan_pegawai_tanggal_status_idx');
            }
        });

        Schema::table('pengajuan_izin', function (Blueprint $table) {
            if (!Schema::hasIndex('pengajuan_izin', 'izin_pegawai_status_tanggal_idx')) {
                $table->index(['pegawai_id', 'status', 'tanggal_mulai', 'tanggal_selesai'], 'izin_pegawai_status_tanggal_idx');
            }
        });

        Schema::table('surat_peringatan', function (Blueprint $table) {
            if (!Schema::hasIndex('surat_peringatan', 'sp_pegawai_status_tingkat_idx')) {
                $table->index(['pegawai_id', 'status', 'tingkat_sp'], 'sp_pegawai_status_tingkat_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_peringatan', function (Blueprint $table) {
            if (Schema::hasIndex('surat_peringatan', 'sp_pegawai_status_tingkat_idx')) {
                $table->dropIndex('sp_pegawai_status_tingkat_idx');
            }
        });

        Schema::table('pengajuan_izin', function (Blueprint $table) {
            if (Schema::hasIndex('pengajuan_izin', 'izin_pegawai_status_tanggal_idx')) {
                $table->dropIndex('izin_pegawai_status_tanggal_idx');
            }
        });

        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            if (Schema::hasIndex('laporan_kegiatan', 'kegiatan_pegawai_tanggal_status_idx')) {
                $table->dropIndex('kegiatan_pegawai_tanggal_status_idx');
            }
        });

        Schema::table('skor_kinerja', function (Blueprint $table) {
            if (Schema::hasIndex('skor_kinerja', 'skor_kinerja_pegawai_periode_unique')) {
                $table->dropUnique('skor_kinerja_pegawai_periode_unique');
            }
        });

        Schema::table('presensi', function (Blueprint $table) {
            if (Schema::hasIndex('presensi', 'presensi_tanggal_status_idx')) {
                $table->dropIndex('presensi_tanggal_status_idx');
            }
            if (Schema::hasIndex('presensi', 'presensi_pegawai_tanggal_unique')) {
                $table->dropUnique('presensi_pegawai_tanggal_unique');
            }
            if (Schema::hasColumn('presensi', 'jenis_kehadiran')) {
                $table->dropColumn('jenis_kehadiran');
            }
        });
    }
};
