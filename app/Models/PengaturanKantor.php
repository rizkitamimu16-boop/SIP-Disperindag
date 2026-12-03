<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanKantor extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_kantor';

    protected $fillable = [
        'nama_instansi',
        'nama_skpd',
        'alamat_kantor',
        'telepon_kantor',
        'titik_koordinat',
        'radius_absensi_meter',
        'jam_masuk',
        'batas_terlambat',
        'batas_akhir_masuk',
        'jam_pulang',
        'batas_akhir_pulang',
        'jam_pulang_jumat',
        'jam_masuk_pagi',
        'jam_pulang_pagi',
        'batas_terlambat_pagi',
        'batas_akhir_pulang_pagi',
        'jam_masuk_siang',
        'jam_pulang_siang',
        'batas_terlambat_siang',
        'batas_akhir_pulang_siang',
        'jam_masuk_jumat',
        'batas_terlambat_jumat',
        'batas_akhir_pulang_jumat',
        'bobot_kehadiran',
        'bobot_produktivitas',
        'bobot_kualitas',
        'ambang_sp1',
        'ambang_sp2',
        'ambang_sp3',
        'pola_nomor_sp',
        'template_sp',
        'is_wfh_jumat',
        'jam_mengaji_mulai',
        'jam_mengaji_selesai',
        'nama_kepala_dinas',
        'nip_kepala_dinas',
        'jabatan_kepala_dinas',
        'pangkat_kepala_dinas',
        'kode_pos',
        'email_kantor',
        'tembusan_sp',
    ];

    protected function casts(): array
    {
        return [
            'radius_absensi_meter' => 'integer',
            'bobot_kehadiran'     => 'float',
            'bobot_produktivitas' => 'float',
            'bobot_kualitas'      => 'float',
            'ambang_sp1'          => 'integer',
            'ambang_sp2'          => 'integer',
            'ambang_sp3'          => 'integer',
            'is_wfh_jumat'        => 'boolean',
        ];
    }

    public static function getPengaturan(): self
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'nama_instansi'       => 'Pemerintah Kota Gorontalo',
                'nama_skpd'           => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
                'alamat_kantor'       => 'Jl. Jend. Sudirman No. 24, Kota Gorontalo',
                'telepon_kantor'      => '(0435) 821-456',
                'titik_koordinat'     => '0.5375000,123.0625000',
                'radius_absensi_meter'=> 50,
                'jam_masuk'           => '07:30:00',
                'batas_terlambat'     => '08:30:00',
                'batas_akhir_masuk'   => '09:00:00',
                'jam_pulang'          => '16:00:00',
                'batas_akhir_pulang'  => '18:00:00',
                'jam_masuk_pagi'       => '08:00:00',
                'jam_pulang_pagi'      => '12:00:00',
                'batas_terlambat_pagi' => '08:15:00',
                'batas_akhir_pulang_pagi' => '15:00:00',
                'jam_masuk_siang'      => '12:00:00',
                'jam_pulang_siang'     => '16:00:00',
                'batas_terlambat_siang'=> '12:15:00',
                'batas_akhir_pulang_siang' => '18:00:00',
                'jam_masuk_jumat'          => null,
                'batas_terlambat_jumat'    => null,
                'jam_pulang_jumat'         => null,
                'batas_akhir_pulang_jumat' => null,
                'bobot_kehadiran'     => 60.00,
                'bobot_produktivitas' => 25.00,
                'bobot_kualitas'      => 15.00,
                'ambang_sp1'          => 3,
                'ambang_sp2'          => 6,
                'ambang_sp3'          => 9,
                'pola_nomor_sp'       => '800/Disperdagin/{nomor}/{bulan_romawi}/{tahun}',
                'template_sp'         => 'Berdasarkan rekapitulasi kehadiran, Saudara telah mengakumulasi ketidakhadiran tanpa keterangan sah...',
                'is_wfh_jumat'        => false,
                'jam_mengaji_mulai'   => '08:00:00',
                'jam_mengaji_selesai' => '10:00:00',
                'nama_kepala_dinas'   => 'HARYONO SOERONOTO, S.STP., M.SI',
                'nip_kepala_dinas'    => '19820216 200012 1 004',
                'jabatan_kepala_dinas'=> 'Kepala Dinas',
                'pangkat_kepala_dinas'=> 'Pembina Tingkat I (IV/b)',
                'kode_pos'            => '96112',
                'email_kantor'        => 'disperindag@gorontalokota.go.id',
                'tembusan_sp'         => "1. Yth. Kepala BKPP Kota Gorontalo\n2. Yang Bersangkutan\n3. Arsip",
            ]
        );
    }

    /**
     * Periksa apakah seluruh jam wajib Shift Jumat sudah dikonfigurasi oleh Administrator.
     */
    public function hasShiftJumatConfigured(): bool
    {
        return !empty($this->jam_masuk_jumat)
            && !empty($this->batas_terlambat_jumat)
            && !empty($this->jam_pulang_jumat)
            && !empty($this->batas_akhir_pulang_jumat);
    }
}
