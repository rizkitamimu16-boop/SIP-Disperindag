<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surat Peringatan ({{ strtoupper($sp->tingkat_sp ?? 'SP-1') }}) - {{ $sp->pegawai->nama ?? 'Pegawai' }}</title>
    <style>
        @page {
            margin: 25px 45px 30px 45px;
            size: a4 portrait;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.4;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin-bottom: 2px;
        }
        .header-table td {
            border: none;
            vertical-align: middle;
            padding: 0;
        }
        .header-logo {
            width: 75px;
            text-align: left;
        }
        .header-logo img {
            height: 70px;
            width: auto;
        }
        .header-text {
            text-align: center;
            padding-right: 75px; /* Menjaga text benar-benar center relatif terhadap lebar kertas */
        }
        .header-instansi {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .header-skpd {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 2px 0;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .header-alamat {
            font-size: 12pt;
            margin: 1px 0 0 0;
            line-height: 1.2;
            font-style: italic;
        }
        .double-line {
            border-top: 3px solid #000;
            border-bottom: 1px solid #000;
            height: 2px;
            margin-top: 5px;
            margin-bottom: 12px;
        }
        .title-section {
            text-align: center;
            margin-bottom: 12px;
        }
        .title-section h3 {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .title-section p {
            font-size: 12pt;
            font-weight: bold;
            margin: 2px 0 0 0;
        }
        .content {
            margin-left: 55px;
            margin-right: 10px;
            text-align: justify;
            line-height: 1.3;
            font-size: 12pt;
        }
        .content p {
            margin: 4px 0;
            font-size: 12pt;
        }
        .indent-first {
            text-indent: 28px;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin: 2px 0 5px 0;
        }
        .table-data td {
            border: none;
            padding: 1.5px 0;
            vertical-align: top;
            font-size: 12pt;
        }
        .list-ol {
            margin: 2px 0 5px 0;
            padding-left: 18px;
            font-size: 12pt;
        }
        .list-ol li {
            margin-bottom: 2px;
            text-align: justify;
            font-size: 12pt;
        }
        .signature-wrapper {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .signature-section {
            width: 100%;
            margin-top: 16px;
            border: none;
            border-collapse: collapse;
            font-size: 12pt;
            line-height: 1.25;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .signature-section td {
            border: none;
            vertical-align: top;
            padding: 0;
            font-size: 12pt;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 46px;
            margin-bottom: 1px;
            text-transform: uppercase;
            font-size: 12pt;
            white-space: nowrap;
        }
        .tembusan {
            margin-top: 12px;
            margin-left: 0;
            font-size: 12pt;
            line-height: 1.25;
        }
        .tembusan-title {
            font-weight: normal;
            margin-bottom: 2px;
        }
        .tembusan-list {
            margin: 0;
            padding-left: 20px;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('assets/img/logo-kota-gorontalo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        // Penentuan label tingkatan surat peringatan
        $levelRaw = strtoupper(str_replace(['SP-', 'SP', ' '], '', $sp->tingkat_sp ?? '1'));
        if ($levelRaw === '1') {
            $tingkatTeks = 'pertama';
        } elseif ($levelRaw === '2') {
            $tingkatTeks = 'kedua';
        } elseif ($levelRaw === '3') {
            $tingkatTeks = 'ketiga';
        } else {
            $tingkatTeks = strtolower((string) ($sp->tingkat_sp ?? 'pertama'));
        }

        $tanggalObj = $sp->tanggal_terbit
            ? \Carbon\Carbon::parse($sp->tanggal_terbit, 'Asia/Makassar')
            : \Carbon\Carbon::now('Asia/Makassar');
        $bulanTahun = $tanggalObj->locale('id')->isoFormat('MMMM Y');
        $tanggalLengkap = $tanggalObj->locale('id')->isoFormat('D MMMM Y');

        $pelanggaranItems = [];
        if (($sp->jumlah_alpha ?? 0) > 0) {
            $pelanggaranItems[] = 'Tidak masuk kantor selama jam kerja tanpa keterangan yang sah (Alpha) sebanyak ' . (int) $sp->jumlah_alpha . ' hari kerja.';
        }
        if (($sp->jumlah_terlambat ?? 0) > 0) {
            $pelanggaranItems[] = 'Terlambat hadir masuk kantor sebanyak ' . (int) $sp->jumlah_terlambat . ' kali pada jam kerja yang telah ditentukan.';
        }
        if (!empty($sp->alasan)) {
            $alasanTrimmed = trim((string) $sp->alasan);
            $alasanLower = strtolower($alasanTrimmed);
            $alreadyCovered = (!empty($pelanggaranItems))
                && (str_contains($alasanLower, 'alpha') || str_contains($alasanLower, 'terlambat'));
            if (empty($pelanggaranItems) || !$alreadyCovered) {
                $pelanggaranItems[] = $alasanTrimmed;
            }
        }
        if (empty($pelanggaranItems)) {
            $pelanggaranItems[] = 'Pelanggaran disiplin kerja pegawai berdasarkan hasil evaluasi kehadiran dan kedisiplinan.';
        }
    @endphp

    <!-- KOP SURAT RESMI -->
    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo Instansi">
                @endif
            </td>
            <td class="header-text">
                <div class="header-instansi">{{ strtoupper($settings->nama_instansi ?? 'PEMERINTAH KOTA GORONTALO') }}</div>
                <div class="header-skpd">{{ strtoupper($settings->nama_skpd ?? 'DINAS PERDAGANGAN & PERINDUSTRIAN') }}</div>
                <div class="header-alamat">
                    {{ $settings->alamat_kantor ?? 'Jalan Ahmad Nadjamuddin Nomor 12' }} 
                    @if(!empty($settings->kode_pos)) KodePos {{ $settings->kode_pos }} @endif 
                    Gorontalo
                    @if(!empty($settings->telepon_kantor)) &bull; Telp. {{ $settings->telepon_kantor }} @endif
                </div>
            </td>
        </tr>
    </table>

    <!-- GARIS GANDA KOP SURAT -->
    <div class="double-line"></div>

    <!-- JUDUL SURAT & NOMOR -->
    <div class="title-section">
        <h3>SURAT TEGURAN / PERINGATAN ({{ strtoupper($sp->tingkat_sp ?? 'SP-1') }})</h3>
        <p>NOMOR : {{ $sp->nomor_surat ?? '800/Disperdagin/       /       /' . \Carbon\Carbon::now('Asia/Makassar')->year }}</p>
    </div>

    <!-- ISI SURAT -->
    <div class="content">
        <p>Yang bertanda tangan di bawah ini :</p>
        <table class="table-data">
            <tr>
                <td style="width: 145px;">Nama</td>
                <td style="width: 15px;">:</td>
                <td><strong>{{ strtoupper($settings->nama_kepala_dinas ?? 'HARYONO SOERONOTO, S.STP., M.SI') }}</strong></td>
            </tr>
            <tr>
                <td>N I P</td>
                <td>:</td>
                <td>{{ $settings->nip_kepala_dinas ?? '19820216 200012 1 004' }}</td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>:</td>
                <td>{{ $settings->jabatan_kepala_dinas ?? 'Kepala Dinas' }}</td>
            </tr>
        </table>

        <p style="margin-top: 6px;">Dengan ini memberikan teguran tertulis {{ $tingkatTeks }} ({{ strtoupper($sp->tingkat_sp ?? 'SP-1') }}) kepada :</p>
        <table class="table-data">
            <tr>
                <td style="width: 145px;">Nama</td>
                <td style="width: 15px;">:</td>
                <td><strong>{{ $sp->pegawai->nama ?? 'PEGAWAI' }}</strong></td>
            </tr>
            <tr>
                <td>N I P</td>
                <td>:</td>
                <td>{{ $sp->pegawai->nip ?? '-' }}</td>
            </tr>
            @if(!empty($sp->pegawai->jabatan))
            <tr>
                <td>Jabatan</td>
                <td>:</td>
                <td>{{ $sp->pegawai->jabatan }}</td>
            </tr>
            @endif
            <tr>
                <td>Jenis pelanggaran</td>
                <td>:</td>
                <td>Disiplin Pegawai</td>
            </tr>
        </table>

        <p class="indent-first" style="margin-top: 6px;">
            Berdasarkan hasil penilaian kehadiran dan kedisiplinan kerja selang bulan {{ $bulanTahun }}, saudara terbukti melakukan pelanggaran disiplin berupa :
        </p>

        <ol class="list-ol">
            @foreach($pelanggaranItems as $itemPelanggaran)
                <li>{{ $itemPelanggaran }}</li>
            @endforeach
        </ol>

        <p>
            Hal ini melanggar ketentuan pasal 8 Peraturan Pemerintah nomor 94 tahun 2021 tentang disiplin pegawai negeri sipil serta peraturan disiplin Aparatur Sipil Negara (Undang-Undang Nomor 20 Tahun 2023 dan ketentuan disiplin PPPK yang berlaku).
        </p>

        <p style="margin-top: 6px;">Sehubungan dengan hal tersebut diminta kepada saudara :</p>
        <ol class="list-ol">
            <li>Memperbaiki sikap dan perilaku kerja serta tidak mengulangi pelanggaran yang sama di kemudian hari.</li>
            <li>Melaksanakan tugas dan kewajiban sebagai ASN dengan penuh tanggung jawab sesuai peraturan perundang-undangan.</li>
        </ol>

        <p style="margin-top: 6px;">
            Apabila di kemudian hari saudara kembali melakukan pelanggaran disiplin, maka akan dijatuhi sanksi/hukuman disiplin yang lebih berat sesuai dengan ketentuan peraturan perundang-undangan yang berlaku.
        </p>

        <p style="margin-top: 6px;">
            Demikian surat peringatan tertulis ini dibuat untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.
        </p>

        <div class="signature-wrapper">
            <!-- TANDA TANGAN KEPALA DINAS -->
            <table class="signature-section">
                <tr>
                    <td style="width: 46%;"></td>
                    <td style="width: 54%; text-align: left;">
                        <div>Gorontalo, {{ $tanggalLengkap }}</div>
                        <div style="font-weight: bold; margin-top: 2px;">{{ strtoupper($settings->jabatan_kepala_dinas ?? 'KEPALA DINAS') }},</div>
                        
                        <div class="signature-name">{{ $settings->nama_kepala_dinas ?? 'HARYONO SOERONOTO, S.STP., M.SI' }}</div>
                        <div>NIP. {{ $settings->nip_kepala_dinas ?? '19820216 200012 1 004' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- TEMBUSAN -->
    <div class="tembusan" style="page-break-inside: avoid; break-inside: avoid;">
        <div class="tembusan-title">Tembusan Disampaikan Kepada :</div>
        @if(!empty($settings->tembusan_sp))
            <div style="padding-left: 5px; white-space: pre-line;">{!! e($settings->tembusan_sp) !!}</div>
        @else
            <ol class="tembusan-list">
                <li>Yth. Kepala BKPP Kota Gorontalo</li>
                <li>Yang Bersangkutan</li>
                <li>Arsip</li>
            </ol>
        @endif
    </div>
</body>
</html>
