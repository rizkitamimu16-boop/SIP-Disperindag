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
            $table->string('nama_kepala_dinas')->nullable()->default('HARYONO SOERONOTO, S.STP., M.SI');
            $table->string('nip_kepala_dinas')->nullable()->default('19820216 200012 1 004');
            $table->string('jabatan_kepala_dinas')->nullable()->default('Kepala Dinas');
            $table->string('pangkat_kepala_dinas')->nullable()->default('Pembina Tingkat I (IV/b)');
            $table->string('kode_pos')->nullable()->default('96112');
            $table->string('email_kantor')->nullable()->default('disperindag@gorontalokota.go.id');
            $table->text('tembusan_sp')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_kantor', function (Blueprint $table) {
            $table->dropColumn([
                'nama_kepala_dinas',
                'nip_kepala_dinas',
                'jabatan_kepala_dinas',
                'pangkat_kepala_dinas',
                'kode_pos',
                'email_kantor',
                'tembusan_sp',
            ]);
        });
    }
};
