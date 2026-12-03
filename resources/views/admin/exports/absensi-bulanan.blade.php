<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Absensi Bulanan</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 7mm 5mm;
        }
        body { 
            font-family: 'Times New Roman', Times, serif; 
            font-size: 6pt; 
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
            margin-top: 3px; 
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 5.5pt;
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
            padding: 1.5px 0.3px; 
            text-align: center; 
            vertical-align: middle;
            font-size: 5.5pt; 
            white-space: nowrap;
            line-height: 1.15;
        }
        table.data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            font-family: 'Times New Roman', Times, serif;
            font-size: 6pt;
            padding: 2px 0.3px;
        }
        .text-left { text-align: left !important; padding-left: 2.5px !important; padding-right: 1.5px !important; }
        .col-nama {
            text-align: left !important;
            padding-left: 2.5px !important;
            padding-right: 2px !important;
            white-space: normal !important;
            word-wrap: break-word;
            font-size: 5.8pt !important;
        }
        .col-nip {
            text-align: left !important;
            padding-left: 2px !important;
            padding-right: 1.5px !important;
            font-size: 5.5pt !important;
        }
        .th-rekap { background-color: #e2e8f0; font-weight: bold; font-size: 5pt !important; }
        .th-total { background-color: #cbd5e1; font-weight: bold; font-size: 4.2pt !important; line-height: 1.05 !important; letter-spacing: -0.15pt; }
        .weekend-header { background-color: #fee2e2 !important; color: #dc2626 !important; font-weight: bold; font-size: 6pt !important; }
        .weekend-cell { background-color: #fef2f2 !important; color: #dc2626 !important; font-size: 5.5pt; }
        .tk-cell { color: #dc2626 !important; font-weight: bold; font-size: 5.5pt; }
        .tap-cell { color: #d97706 !important; font-weight: bold; font-size: 4.3pt !important; letter-spacing: -0.2pt; }
        .tl-cell { color: #ea580c !important; font-weight: bold; font-size: 4.9pt !important; letter-spacing: -0.15pt; }
        .hadir-cell { color: #15803d !important; font-weight: 500; font-size: 5.5pt; }
        .wfh-cell { color: #0369a1 !important; font-weight: 600; font-size: 4.5pt !important; letter-spacing: -0.15pt; }
        .mgj-cell { color: #0f766e !important; font-weight: 600; font-size: 4.4pt !important; letter-spacing: -0.15pt; }
        .legend { margin-top: 6px; font-size: 6.5pt; color: #000; line-height: 1.3; font-family: 'Times New Roman', Times, serif; page-break-inside: avoid; }
        .footer-ttd { width: 100%; border: none; border-collapse: collapse; margin-top: 8px; font-family: 'Times New Roman', Times, serif; font-size: 9pt; page-break-inside: avoid; }
        .footer-ttd td { border: none; padding: 0; vertical-align: top; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('assets/img/logo-kota-gorontalo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        // Perhitungan presisi lebar kolom agar 100% akurat dibaca DomPDF (Cellmap::calculate_column_widths membaca % pada row 0 di fixed layout)
        $usableWidthMm = 287.0; // A4 landscape (297mm) - margin kiri 5mm - margin kanan 5mm
        $colNoMm = 5.0;
        $colNamaMm = 38.0;
        $colNipMm = 27.0;

        $colNoPct = round(($colNoMm / $usableWidthMm) * 100, 2);     // ~1.74%
        $colNamaPct = round(($colNamaMm / $usableWidthMm) * 100, 2); // ~13.24%
        $colNipPct = round(($colNipMm / $usableWidthMm) * 100, 2);   // ~9.41%

        $remainingPct = 100.0 - ($colNoPct + $colNamaPct + $colNipPct); // 75.61% (217mm)
        $totalOtherCols = (int)$daysInMonth + 10; // Tanggal + 10 kolom Rekapitulasi
        $colOtherPct = round($remainingPct / max(1, $totalOtherCols), 4);
        $colDatesGroupPct = round($colOtherPct * (int)$daysInMonth, 2);
        $colRekapGroupPct = round(100.0 - $colNoPct - $colNamaPct - $colNipPct - $colDatesGroupPct, 2);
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
        <h3>LAPORAN REKAPITULASI ABSENSI BULANAN PEGAWAI</h3>
        <p>Bulan: {{ \Carbon\Carbon::parse($month.'-01')->locale('id')->isoFormat('MMMM Y') }}</p>
    </div>

    <table class="data-table">
        <colgroup>
            <col style="width: {{ $colNoPct }}%;">
            <col style="width: {{ $colNamaPct }}%;">
            <col style="width: {{ $colNipPct }}%;">
            @for($d=1; $d<=$totalOtherCols; $d++)
            <col style="width: {{ $colOtherPct }}%;">
            @endfor
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2" style="width: {{ $colNoPct }}%;">NO</th>
                <th rowspan="2" class="text-left" style="width: {{ $colNamaPct }}%;">NAMA PEGAWAI</th>
                <th rowspan="2" class="text-left" style="width: {{ $colNipPct }}%;">NIP</th>
                <th colspan="{{ $daysInMonth }}" style="width: {{ $colDatesGroupPct }}%;">TANGGAL</th>
                <th colspan="10" class="th-rekap" style="width: {{ $colRekapGroupPct }}%;">REKAPITULASI KEHADIRAN</th>
            </tr>
            <tr>
                @for($d=1; $d<=$daysInMonth; $d++)
                @php
                    $isWeekend = \Carbon\Carbon::createFromDate((int)$year, (int)$monthNum, $d)->isWeekend();
                @endphp
                <th class="{{ $isWeekend ? 'weekend-header' : '' }}" style="width: {{ $colOtherPct }}%; {{ $isWeekend ? 'background-color: #fee2e2; color: #dc2626;' : '' }}">{{ $d }}</th>
                @endfor
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Hadir Full Day">FD</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Hadir Shift Pagi">SP</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Hadir Shift Siang">SS</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Hadir Shift Jumat">SJ</th>
                <th class="th-total" style="width: {{ $colOtherPct }}%;" title="Total Hadir Seluruh Shift">TOTAL<br>H</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Sakit">S</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Izin/Cuti/DL">I</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%; color: #dc2626;" title="Tanpa Keterangan">TK</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%;" title="Terlambat">TL</th>
                <th class="th-rekap" style="width: {{ $colOtherPct }}%; color: #d97706;" title="Tidak Absen Pulang">TAP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $index => $row)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="col-nama">{{ $row->employee_name }}</td>
                <td class="col-nip" style="mso-number-format:'\@';">{{ $row->nip }}</td>
                @for($d=1; $d<=$daysInMonth; $d++)
                @php
                    $isWeekend = \Carbon\Carbon::createFromDate((int)$year, (int)$monthNum, $d, 'Asia/Makassar')->isWeekend();
                    $val = $row->daily[$d] ?? '-';
                    $cellClass = '';
                    $cellStyle = '';
                    if ($isWeekend) {
                        $cellClass = 'weekend-cell';
                        $cellStyle = 'background-color: #fef2f2; color: #dc2626;';
                    } elseif ($val === 'TK') {
                        $cellClass = 'tk-cell';
                        $cellStyle = 'color: #dc2626; font-weight: bold;';
                    } elseif (str_starts_with($val, 'TL')) {
                        $cellClass = 'tl-cell';
                        $cellStyle = 'color: #ea580c; font-weight: bold;';
                    } elseif (str_starts_with($val, 'TAP')) {
                        $cellClass = 'tap-cell';
                        $cellStyle = 'color: #d97706; font-weight: bold;';
                    } elseif (str_starts_with($val, 'WFH')) {
                        $cellClass = 'wfh-cell';
                        $cellStyle = 'color: #0369a1; font-weight: 600;';
                    } elseif (str_starts_with($val, 'MGJ')) {
                        $cellClass = 'mgj-cell';
                        $cellStyle = 'color: #0f766e; font-weight: 600;';
                    } elseif ($val === 'DL') {
                        $cellClass = 'wfh-cell';
                        $cellStyle = 'color: #0369a1; font-weight: 600;';
                    } elseif ($val === 'C') {
                        $cellStyle = 'color: #7c3aed; font-weight: 600;';
                    } elseif ($val === 'I') {
                        $cellStyle = 'color: #0284c7; font-weight: 600;';
                    } elseif ($val === 'S') {
                        $cellStyle = 'color: #b45309; font-weight: 600;';
                    } elseif (str_starts_with($val, 'H-')) {
                        $cellClass = 'hadir-cell';
                        $cellStyle = 'color: #15803d; font-weight: 500;';
                    }
                @endphp
                <td class="{{ $cellClass }}" style="{{ $cellStyle }}">
                    {{ $val }}
                </td>
                @endfor
                <td>{{ $row->fd }}</td>
                <td>{{ $row->sp }}</td>
                <td>{{ $row->ss }}</td>
                <td>{{ $row->sj ?? 0 }}</td>
                <td style="font-weight: bold; background-color: #f8fafc;">{{ $row->total_h }}</td>
                <td>{{ $row->s }}</td>
                <td>{{ $row->i }}</td>
                <td style="{{ $row->tk > 0 ? 'color: #dc2626; font-weight: bold;' : '' }}">{{ $row->tk }}</td>
                <td>{{ $row->tl }}</td>
                <td style="{{ $row->tap > 0 ? 'color: #d97706; font-weight: bold;' : '' }}">{{ $row->tap }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="{{ $daysInMonth + 13 }}" class="text-center" style="padding: 8px;">Tidak ada data pegawai pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="legend">
        <strong>Keterangan Kode Kehadiran:</strong><br>
        <strong>H-FD:</strong> Hadir Full Day &nbsp;|&nbsp; 
        <strong>H-SP:</strong> Hadir Shift Pagi &nbsp;|&nbsp; 
        <strong>H-SS:</strong> Hadir Shift Siang &nbsp;|&nbsp; 
        <strong>H-SJ:</strong> Hadir Shift Jumat &nbsp;|&nbsp; 
        <strong>TL-*:</strong> Terlambat pada shift terkait &nbsp;|&nbsp; 
        <strong>TAP-*:</strong> Tidak Absen Pulang pada shift terkait<br>
        <strong>S:</strong> Sakit &nbsp;|&nbsp; 
        <strong>I:</strong> Izin &nbsp;|&nbsp; 
        <strong>C:</strong> Cuti &nbsp;|&nbsp; 
        <strong>DL:</strong> Dinas Luar / Tugas Lapangan &nbsp;|&nbsp; 
        <strong>TK:</strong> Tanpa Keterangan (Alpha) &nbsp;|&nbsp; 
        <strong>WFH / MGJ:</strong> Data Historis &nbsp;|&nbsp; 
        <strong>TOTAL H:</strong> Akumulasi Hadir Keseluruhan (FD + SP + SS + SJ)
    </div>

    <table class="footer-ttd" border="0">
        <tr>
            @if(!empty($isExcel))
                @php
                    $totalCols = $daysInMonth + 13;
                    $leftCols = (int) floor($totalCols * 0.65);
                    $rightCols = $totalCols - $leftCols;
                @endphp
                <td colspan="{{ $leftCols }}" style="border: none;"></td>
                <td colspan="{{ $rightCols }}" style="border: none; text-align: center; font-size: 9.5pt;">
            @else
                <td style="width: 72%; border: none;"></td>
                <td style="width: 28%; border: none; text-align: center; font-size: 9.5pt;">
            @endif
                <p style="margin: 0;">Gorontalo, {{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('D MMMM Y') }}</p>
                <p style="margin: 1px 0;">Mengetahui,</p>
                <p style="margin: 1px 0 30px 0; font-weight: bold;">{{ strtoupper($settings->jabatan_kepala_dinas ?? 'KEPALA DINAS') }}</p>
                <p style="font-weight: bold; text-decoration: underline; margin: 0;">{{ $settings->nama_kepala_dinas ?? '(...........................................)' }}</p>
                <p style="margin: 1px 0;">NIP. {{ $settings->nip_kepala_dinas ?? '.......................................' }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
