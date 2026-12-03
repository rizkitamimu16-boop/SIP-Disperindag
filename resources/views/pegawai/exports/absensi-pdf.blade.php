<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Absensi Pegawai</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }
        body { 
            font-family: 'Times New Roman', Times, serif; 
            font-size: 10pt; 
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
        .info { 
            margin-bottom: 10px; 
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
        }
        .info table { width: 100%; border: none; border-collapse: collapse; margin-top: 0; }
        .info td { padding: 1.5px 0; border: none; font-size: 10pt; vertical-align: top; }
        table.data { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 6px; 
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
        }
        table.data thead {
            display: table-header-group;
        }
        table.data tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        table.data th, table.data td { 
            border: 0.75pt solid #333; 
            padding: 4px 4px; 
            text-align: left; 
            vertical-align: middle;
            font-size: 9.5pt;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.2;
        }
        table.data th { 
            background-color: #f1f5f9; 
            font-weight: bold;
            font-size: 9.5pt;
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
        <h3>LAPORAN RIWAYAT ABSENSI PEGAWAI</h3>
    </div>

    <div class="info">
        <table>
            <tr>
                <td style="width: 110px;"><strong>Nama Pegawai</strong></td>
                <td style="width: 12px;">:</td>
                <td>{{ $employee->nama }}</td>
            </tr>
            <tr>
                <td><strong>NIP</strong></td>
                <td>:</td>
                <td>{{ $employee->nip }}</td>
            </tr>
            <tr>
                <td><strong>Bidang</strong></td>
                <td>:</td>
                <td>{{ $employee->bidang }}</td>
            </tr>
            <tr>
                <td><strong>Periode</strong></td>
                <td>:</td>
                <td>{{ $monthLabel }}</td>
            </tr>
        </table>
    </div>

    <table class="data">
        <colgroup>
            <col style="width: 6%;">
            <col style="width: 19%;">
            <col style="width: 13%;">
            <col style="width: 22%;">
            <col style="width: 22%;">
            <col style="width: 18%;">
        </colgroup>
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 19%;">Tanggal</th>
                <th style="width: 13%;">Pola Shift</th>
                <th style="width: 22%;">Jam Masuk</th>
                <th style="width: 22%;">Jam Pulang</th>
                <th style="width: 18%;">Status Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @php
                $nowWitaPdf = \Carbon\Carbon::now('Asia/Makassar');
                $todayDatePdf = $nowWitaPdf->toDateString();
                $currentTimePdf = $nowWitaPdf->format('H:i:s');
            @endphp
            @forelse($attendances as $index => $row)
            @php
                $rowDateStr = is_object($row->tanggal) ? $row->tanggal->toDateString() : substr((string) $row->tanggal, 0, 10);
                $rowDateObj = \Carbon\Carbon::parse($rowDateStr, 'Asia/Makassar');
                $shiftWindow = \App\Services\JadwalKerjaService::getShiftWindow($settings, $row->shift ?? 'Full Day', false);
                $isDispensationRow = in_array($row->status, ['Sakit', 'Izin', 'Cuti', 'Dinas Luar', 'Alpha', 'WFH'], true) || ($row->jenis_kehadiran === 'WFH');
                $isTapRow = !$isDispensationRow
                    && !empty($row->jam_masuk)
                    && empty($row->jam_pulang)
                    && ($rowDateStr < $todayDatePdf || ($rowDateStr === $todayDatePdf && !empty($shiftWindow['batas_akhir_pulang']) && $currentTimePdf > $shiftWindow['batas_akhir_pulang']));
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $rowDateObj->translatedFormat('d F Y') }}</td>
                <td class="text-center">{{ $row->shift ?? 'Full Day' }}</td>
                <td class="text-center">{{ $row->jam_masuk ? \Carbon\Carbon::parse($row->jam_masuk)->format('H:i') . ' (' . ($row->status_masuk ?? '-') . ')' : '-' }}</td>
                <td class="text-center">
                    @if($row->jam_pulang)
                        {{ \Carbon\Carbon::parse($row->jam_pulang)->format('H:i') . ' (' . ($row->status_pulang ?? '-') . ')' }}
                    @elseif($isTapRow)
                        Tidak Absen Pulang (TAP)
                    @else
                        -
                    @endif
                </td>
                <td class="text-center">{{ $isTapRow ? $row->status . ' / TAP' : $row->status }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada data presensi pada periode ini</td>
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
