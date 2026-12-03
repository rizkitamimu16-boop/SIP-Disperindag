<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Kinerja Pegawai</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }
        body { 
            font-family: 'Times New Roman', Times, serif; 
            font-size: 10.5pt; 
            color: #000;
            line-height: 1.3;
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
            width: 68px;
            text-align: left;
        }
        .header-logo img {
            height: 58px;
            width: auto;
        }
        .header-text {
            text-align: center;
            padding-right: 68px;
        }
        .header-instansi {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 0;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-skpd {
            font-family: 'Times New Roman', Times, serif;
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 2px 0;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-alamat {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            margin: 1px 0 0 0;
            line-height: 1.15;
            font-style: italic;
        }
        .double-line {
            border-top: 2.5px solid #000;
            border-bottom: 1px solid #000;
            height: 2px;
            margin-top: 4px;
            margin-bottom: 12px;
        }
        .title-section {
            text-align: center;
            margin-bottom: 10px;
            font-family: 'Times New Roman', Times, serif;
        }
        .title-section h3 {
            font-size: 11.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .title-section p {
            font-size: 10pt;
            margin: 2px 0 0 0;
        }
        table.data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 6px; 
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        table.data-table th, table.data-table td { 
            border: 0.75pt solid #333; 
            padding: 4.5px 5px; 
            text-align: left; 
            vertical-align: middle;
            font-size: 10pt;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.2;
        }
        table.data-table th { 
            background-color: #f1f5f9; 
            font-weight: bold;
            font-size: 10pt;
            text-align: center;
        }
        .text-center { text-align: center !important; }
        .footer-ttd {
            width: 100%;
            border: none;
            border-collapse: collapse;
            margin-top: 22px;
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .footer-ttd td { border: none; padding: 0; vertical-align: top; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('assets/img/logo-kota-gorontalo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
        $nowWita = \Carbon\Carbon::now('Asia/Makassar');
        $periodeKinerja = request('periode_kinerja', 'bulanan');
        if ($periodeKinerja === 'tahunan') {
            $periodeText = 'Tahun: ' . request('year_kinerja', $nowWita->year);
        } elseif ($periodeKinerja === 'rentang') {
            $startVal = request('start_date_kinerja', $nowWita->copy()->startOfMonth()->toDateString());
            $endVal = request('end_date_kinerja', $nowWita->toDateString());
            try {
                $periodeText = 'Periode: ' . \Carbon\Carbon::parse($startVal, 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y')
                    . ' s/d ' . \Carbon\Carbon::parse($endVal, 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y');
            } catch (\Exception $e) {
                $periodeText = "Periode: {$startVal} s/d {$endVal}";
            }
        } else {
            $bulanVal = request('month_kinerja', $nowWita->format('Y-m'));
            $bulanLabel = $bulanVal;
            try {
                $bulanLabel = \Carbon\Carbon::parse($bulanVal . '-01', 'Asia/Makassar')->locale('id')->isoFormat('MMMM Y');
            } catch (\Exception $e) {}
            $periodeText = 'Bulan: ' . $bulanLabel;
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

    <!-- JUDUL LAPORAN -->
    <div class="title-section">
        <h3>LAPORAN REKAPITULASI KINERJA PEGAWAI</h3>
        <p>{{ $periodeText }}</p>
    </div>

    <table class="data-table">
        <colgroup>
            <col style="width: 6%;">
            <col style="width: 34%;">
            <col style="width: 28%;">
            <col style="width: 17%;">
            <col style="width: 15%;">
        </colgroup>
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 34%; text-align: left;">Nama Pegawai</th>
                <th style="width: 28%; text-align: left;">Bidang / Unit Kerja</th>
                <th style="width: 17%;">Indeks Kinerja (IKP)</th>
                <th style="width: 15%;">Predikat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $index => $row)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $row->employee_name }}</td>
                <td>{{ $row->department }}</td>
                <td class="text-center"><b>{{ $row->ikp_score }}</b></td>
                <td class="text-center">{{ $row->predikat }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center">Tidak ada data pada periode ini</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-ttd" border="0">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%; text-align: center;">
                <p style="margin: 0;">Gorontalo, {{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('D MMMM Y') }}</p>
                <p style="margin: 2px 0;">Mengetahui,</p>
                <p style="margin: 2px 0 42px 0; font-weight: bold;">{{ strtoupper($settings->jabatan_kepala_dinas ?? 'KEPALA DINAS') }}</p>
                <p style="font-weight: bold; text-decoration: underline; margin: 0;">{{ $settings->nama_kepala_dinas ?? '(...........................................)' }}</p>
                <p style="margin: 2px 0;">NIP. {{ $settings->nip_kepala_dinas ?? '.......................................' }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
