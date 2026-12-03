<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah atribusi pejabat pemroses & waktu keputusan pada pengajuan_izin dan laporan_kegiatan,
     * dukung status Dibatalkan oleh pegawai, serta buat tabel histori approval_logs.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengajuan_izin MODIFY COLUMN status ENUM('Menunggu Review', 'Disetujui', 'Ditolak', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu Review'");
        } else {
            Schema::table('pengajuan_izin', function (Blueprint $table) {
                $table->string('status', 50)->default('Menunggu Review')->change();
            });
        }

        Schema::table('pengajuan_izin', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajuan_izin', 'diproses_oleh')) {
                $table->foreignId('diproses_oleh')
                    ->nullable()
                    ->after('tanggal_disetujui')
                    ->constrained('pengguna')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('pengajuan_izin', 'tanggal_diproses')) {
                $table->timestamp('tanggal_diproses')
                    ->nullable()
                    ->after('diproses_oleh');
            }
        });

        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan_kegiatan', 'diverifikasi_oleh')) {
                $table->foreignId('diverifikasi_oleh')
                    ->nullable()
                    ->after('status_verifikasi')
                    ->constrained('pengguna')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('laporan_kegiatan', 'tanggal_verifikasi')) {
                $table->timestamp('tanggal_verifikasi')
                    ->nullable()
                    ->after('diverifikasi_oleh');
            }
        });

        if (!Schema::hasTable('approval_logs')) {
            Schema::create('approval_logs', function (Blueprint $table) {
                $table->id();
                $table->string('modul', 50);
                $table->unsignedBigInteger('target_id');
                $table->string('aksi', 50);
                $table->string('status_sebelumnya', 50)->nullable();
                $table->string('status_sesudahnya', 50);
                $table->text('catatan')->nullable();
                $table->foreignId('aktor_id')
                    ->nullable()
                    ->constrained('pengguna')
                    ->nullOnDelete();
                $table->string('aktor_nama')->nullable();
                $table->string('aktor_jabatan')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['modul', 'target_id'], 'approval_logs_modul_target_idx');
                $table->index(['modul', 'aksi'], 'approval_logs_modul_aksi_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_logs');

        Schema::table('laporan_kegiatan', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_kegiatan', 'diverifikasi_oleh')) {
                $table->dropConstrainedForeignId('diverifikasi_oleh');
            }
            if (Schema::hasColumn('laporan_kegiatan', 'tanggal_verifikasi')) {
                $table->dropColumn('tanggal_verifikasi');
            }
        });

        Schema::table('pengajuan_izin', function (Blueprint $table) {
            if (Schema::hasColumn('pengajuan_izin', 'diproses_oleh')) {
                $table->dropConstrainedForeignId('diproses_oleh');
            }
            if (Schema::hasColumn('pengajuan_izin', 'tanggal_diproses')) {
                $table->dropColumn('tanggal_diproses');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            $hasCancelled = DB::table('pengajuan_izin')->where('status', 'Dibatalkan')->exists();
            if (!$hasCancelled) {
                DB::statement("ALTER TABLE pengajuan_izin MODIFY COLUMN status ENUM('Menunggu Review', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu Review'");
            }
        }
    }
};
