<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Absensi Tahunan</title>
    @php
        $logoPath = public_path('assets/img/logo-kota-gorontalo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        // Lebar area konten A4 Landscape (297mm - 10mm = 287mm) dibagi dalam persentase agar kompatibel penuh dengan DomPDF fixed layout
        $usableWidthMm = 287.0;
        $colNoPct    = round((5.0 / $usableWidthMm) * 100, 2);   // 1.74% (5mm)
        $colNamaPct  = round((42.0 / $usableWidthMm) * 100, 2);  // 14.63% (42mm)
        $colNipPct   = round((27.0 / $usableWidthMm) * 100, 2);  // 9.41% (27mm)
        $colBidangPct = round((29.0 / $usableWidthMm) * 100, 2); // 10.10% (29mm)

        $remainingPct = 100.0 - ($colNoPct + $colNamaPct + $colNipPct + $colBidangPct); // 64.12% (184mm)
        $colNumPct = round($remainingPct / 18, 4); // 12 bulan + 6 rekap = 18 kolom (~10.2mm / kolom)
        $colMonthsGroupPct = round($colNumPct * 12, 2);
        $colRekapGroupPct = round(100.0 - $colNoPct - $colNamaPct - $colNipPct - $colBidangPct - $colMonthsGroupPct, 2);
    @endphp
    <style>
        @page {
            size: A4 landscape;
            margin: 7mm 5mm;
        }
        body { 
            font-family: 'Times New Roman', Times, serif; 
            font-size: 7.5pt; 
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
            width: 58px;
            text-align: left;
        }
        .header-logo img {
            height: 48px;
            width: auto;
        }
        .header-text {
            text-align: center;
            padding-right: 58px;
        }
        .header-instansi {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 0;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-skpd {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 1px 0;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-alamat {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8.5pt;
            margin: 1px 0 0 0;
            line-height: 1.15;
            font-style: italic;
        }
        .double-line {
            border-top: 2.5px solid #000;
            border-bottom: 1px solid #000;
            height: 2px;
            margin-top: 3px;
            margin-bottom: 6px;
        }
        .title-section {
            text-align: center;
            margin-bottom: 6px;
            font-family: 'Times New Roman', Times, serif;
        }
        .title-section h3 {
            font-size: 10.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .title-section p {
            font-size: 9pt;
            margin: 2px 0 0 0;
        }
        table.data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 4px; 
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif; 
            font-size: 7.5pt; 
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        table.data-table th, table.data-table td { 
            border: 0.6pt solid #444444; 
            padding: 2.2px 1.5px; 
            text-align: center; 
            vertical-align: middle;
            font-size: 7.5pt; 
            line-height: 1.15;
        }
        .text-left { text-align: left !important; padding-left: 3px !important; padding-right: 2px !important; }
        .col-wrap {
            text-align: left !important;
            padding-left: 3px !important;
            padding-right: 2px !important;
            white-space: normal !important;
            word-wrap: break-word;
        }
        table.data-table th { background-color: #f1f5f9; font-weight: bold; font-size: 7.5pt; }
        .th-rekap { background-color: #e2e8f0; font-weight: bold; font-size: 7.5pt; }
        .footer-ttd { width: 100%; border: none; border-collapse: collapse; margin-top: 10px; font-family: 'Times New Roman', Times, serif; font-size: 9.5pt; page-break-inside: avoid; }
        .footer-ttd td { border: none; padding: 0; vertical-align: top; }
    </style>
</head>
<body>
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
        <h3>LAPORAN REKAPITULASI ABSENSI TAHUNAN PEGAWAI</h3>
        <p>Tahun: {{ $year }}</p>
    </div>

    <table class="data-table">
        <colgroup>
            <col style="width: {{ $colNoPct }}%;">
            <col style="width: {{ $colNamaPct }}%;">
            <col style="width: {{ $colNipPct }}%;">
            <col style="width: {{ $colBidangPct }}%;">
            @for($i=1; $i<=18; $i++)
            <col style="width: {{ $colNumPct }}%;">
            @endfor
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2" style="width: {{ $colNoPct }}%;">NO</th>
                <th rowspan="2" class="text-left" style="width: {{ $colNamaPct }}%;">NAMA PEGAWAI</th>
                <th rowspan="2" class="text-left" style="width: {{ $colNipPct }}%;">NIP</th>
                <th rowspan="2" class="text-left" style="width: {{ $colBidangPct }}%;">BIDANG</th>
                <th colspan="12" style="width: {{ $colMonthsGroupPct }}%;">BULAN (TOTAL KEHADIRAN)</th>
                <th colspan="6" class="th-rekap" style="width: {{ $colRekapGroupPct }}%;">REKAPITULASI TAHUNAN</th>
            </tr>
            <tr>
                <th style="width: {{ $colNumPct }}%;">Jan</th>
                <th style="width: {{ $colNumPct }}%;">Feb</th>
                <th style="width: {{ $colNumPct }}%;">Mar</th>
                <th style="width: {{ $colNumPct }}%;">Apr</th>
                <th style="width: {{ $colNumPct }}%;">Mei</th>
                <th style="width: {{ $colNumPct }}%;">Jun</th>
                <th style="width: {{ $colNumPct }}%;">Jul</th>
                <th style="width: {{ $colNumPct }}%;">Ags</th>
                <th style="width: {{ $colNumPct }}%;">Sep</th>
                <th style="width: {{ $colNumPct }}%;">Okt</th>
                <th style="width: {{ $colNumPct }}%;">Nov</th>
                <th style="width: {{ $colNumPct }}%;">Des</th>
                <th class="th-rekap" style="width: {{ $colNumPct }}%;">Hadir</th>
                <th class="th-rekap" style="width: {{ $colNumPct }}%;">Izin</th>
                <th class="th-rekap" style="width: {{ $colNumPct }}%;">Sakit</th>
                <th class="th-rekap" style="width: {{ $colNumPct }}%; color: #dc2626;">TK</th>
                <th class="th-rekap" style="width: {{ $colNumPct }}%;">TL</th>
                <th class="th-rekap" style="width: {{ $colNumPct }}%; color: #d97706;">TAP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $index => $row)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="col-wrap">{{ $row->employee_name }}</td>
                <td class="text-left" style="mso-number-format:'\@';">{{ $row->nip }}</td>
                <td class="col-wrap">{{ $row->department }}</td>
                @for($m=1; $m<=12; $m++)
                <td>{{ $row->monthly[$m] }}</td>
                @endfor
                <td style="font-weight: bold; background-color: #f8fafc;">{{ $row->total_hadir }}</td>
                <td>{{ $row->total_izin }}</td>
                <td>{{ $row->total_sakit }}</td>
                <td style="{{ $row->total_tk > 0 ? 'color: #dc2626; font-weight: bold;' : '' }}">{{ $row->total_tk }}</td>
                <td>{{ $row->total_tl }}</td>
                <td style="{{ $row->total_tap > 0 ? 'color: #d97706; font-weight: bold;' : '' }}">{{ $row->total_tap }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="22" class="text-center" style="padding: 8px;">Tidak ada data pegawai pada tahun {{ $year }}.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-ttd" border="0">
        <tr>
            @if(!empty($isExcel))
                <td colspan="14" style="border: none;"></td>
                <td colspan="8" style="border: none; text-align: center; font-size: 9.5pt;">
            @else
                <td style="width: 72%; border: none;"></td>
                <td style="width: 28%; border: none; text-align: center; font-size: 9.5pt;">
            @endif
                <p style="margin: 0;">Gorontalo, {{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('D MMMM Y') }}</p>
                <p style="margin: 1px 0;">Mengetahui,</p>
                <p style="margin: 1px 0 32px 0; font-weight: bold;">{{ strtoupper($settings->jabatan_kepala_dinas ?? 'KEPALA DINAS') }}</p>
                <p style="font-weight: bold; text-decoration: underline; margin: 0;">{{ $settings->nama_kepala_dinas ?? '(...........................................)' }}</p>
                <p style="margin: 1px 0;">NIP. {{ $settings->nip_kepala_dinas ?? '.......................................' }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
