<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Kegiatan Pegawai</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 11mm 12mm 16mm 12mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            color: #111827;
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
            width: 66px;
            text-align: left;
        }
        .header-logo img {
            height: 54px;
            width: auto;
        }
        .header-text {
            text-align: center;
            padding-right: 66px;
        }
        .header-instansi {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 0;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-skpd {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 2px 0;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-alamat {
            font-size: 9pt;
            margin: 1px 0 0 0;
            line-height: 1.15;
            font-style: italic;
        }
        .double-line {
            border-top: 2.5px solid #000;
            border-bottom: 1px solid #000;
            height: 2px;
            margin-top: 4px;
            margin-bottom: 10px;
        }
        .title-section {
            text-align: center;
            margin-bottom: 10px;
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
            font-size: 9.5pt;
            margin: 3px 0 0 0;
        }
        .filter-meta {
            font-size: 8.5pt;
            color: #374151;
            margin-top: 2px;
        }
        /* Hybrid Dynamic Width:
           Kolom No, Tanggal, dan Status diberi lebar content-box hasil pengukuran FontMetrics DomPDF (terbatas min/max),
           sedangkan kolom Uraian Tugas tetap auto agar DomPDF Case 1 mengalokasikan seluruh sisa lebar halaman. */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            margin-bottom: 10px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        table.data-table th,
        table.data-table td {
            border: 0.75pt solid #334155;
            padding: 4.5px 5px;
            text-align: left;
            vertical-align: top;
            font-size: 9.5pt;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.3;
        }
        table.data-table tr.group-header-row th {
            background-color: #e2e8f0;
            color: #0f172a;
            font-weight: bold;
            font-size: 10pt;
            text-align: left;
            padding: 5.5px 7px;
            border-bottom: 1pt solid #334155;
        }
        .group-employee-name {
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        .group-employee-meta {
            font-weight: normal;
            font-size: 9pt;
            color: #334155;
        }
        .group-employee-count {
            float: right;
            font-weight: bold;
            font-size: 9pt;
            color: #1e293b;
        }
        table.data-table tr.column-header-row th {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 9.5pt;
            text-align: center;
            vertical-align: middle;
        }
        .col-no,
        .col-tanggal {
            white-space: nowrap;
        }
        .col-uraian {
            width: auto;
        }
        .task-title {
            font-weight: bold;
            color: #0f172a;
        }
        .task-desc {
            font-size: 8.8pt;
            color: #334155;
            margin-top: 2px;
        }
        .text-center {
            text-align: center !important;
        }
        .status-badge {
            font-weight: bold;
        }
        .footer-ttd {
            width: 100%;
            border: none;
            border-collapse: collapse;
            margin-top: 16px;
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .footer-ttd td {
            border: none;
            padding: 0;
            vertical-align: top;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('assets/img/logo-kota-gorontalo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $computedWidths = $columnWidths ?? \App\Exports\KegiatanExport::computeHybridColumnWidths($groupedReports);
        $colNoPt = $computedWidths['no_pt'];
        $colTanggalPt = $computedWidths['tanggal_pt'];
        $colStatusPt = $computedWidths['status_pt'];
        $statusNowrapCss = !empty($computedWidths['status_nowrap']) ? 'white-space: nowrap;' : '';

        $nowWita = \Carbon\Carbon::now('Asia/Makassar');
        $periodeKegiatan = request('periode_kegiatan', 'rentang');
        if ($periodeKegiatan === 'tahunan') {
            $periodeKegiatanText = 'Tahun: ' . request('year_kegiatan', $nowWita->year);
        } elseif ($periodeKegiatan === 'bulanan') {
            $monthVal = request('month_kegiatan', $nowWita->format('Y-m'));
            try {
                $periodeKegiatanText = 'Bulan: ' . \Carbon\Carbon::parse($monthVal . '-01', 'Asia/Makassar')->locale('id')->isoFormat('MMMM Y');
            } catch (\Exception $e) {
                $periodeKegiatanText = 'Bulan: ' . $monthVal;
            }
        } elseif (request()->filled('date_kegiatan')) {
            try {
                $periodeKegiatanText = 'Tanggal: ' . \Carbon\Carbon::parse(request('date_kegiatan'), 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y');
            } catch (\Exception $e) {
                $periodeKegiatanText = 'Tanggal: ' . request('date_kegiatan');
            }
        } else {
            $startVal = request('start_date_kegiatan', $nowWita->copy()->startOfMonth()->toDateString());
            $endVal = request('end_date_kegiatan', $nowWita->toDateString());
            try {
                $periodeKegiatanText = 'Periode: ' . \Carbon\Carbon::parse($startVal, 'Asia/Makassar')->locale('id')->isoFormat('D MMM Y')
                    . ' s/d ' . \Carbon\Carbon::parse($endVal, 'Asia/Makassar')->locale('id')->isoFormat('D MMM Y');
            } catch (\Exception $e) {
                $periodeKegiatanText = "Periode: {$startVal} s/d {$endVal}";
            }
        }

        $filterParts = [];
        if (request()->filled('bidang_kegiatan')) {
            $filterParts[] = 'Bidang: ' . request('bidang_kegiatan');
        }
        if (request()->filled('status_kegiatan') && request('status_kegiatan') !== 'semua') {
            $statusMap = ['menunggu' => 'Menunggu Review', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
            $rawStatus = strtolower((string) request('status_kegiatan'));
            $filterParts[] = 'Status: ' . ($statusMap[$rawStatus] ?? ucfirst($rawStatus));
        }
        if (request()->filled('search_kegiatan')) {
            $filterParts[] = 'Pencarian: "' . request('search_kegiatan') . '"';
        }
        $filterParts[] = 'Total: ' . ($groupedReports->count()) . ' Pegawai / ' . ($totalActivities ?? 0) . ' Kegiatan';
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
        <h3>LAPORAN REKAPITULASI KEGIATAN PEGAWAI</h3>
        <p>{{ $periodeKegiatanText }}</p>
        <div class="filter-meta">{{ implode('  |  ', $filterParts) }}</div>
    </div>

    @php $globalNo = 0; @endphp

    @forelse($groupedReports as $group)
        <table class="data-table">
            <thead>
                <tr class="group-header-row">
                    <th colspan="4">
                        <span class="group-employee-count">{{ $group->activities->count() }} Kegiatan</span>
                        <span class="group-employee-name">{{ mb_strtoupper($group->employee_name, 'UTF-8') }}</span>
                        @if(!empty($group->nip) && $group->nip !== '-')
                            <span class="group-employee-meta">&nbsp;&bull;&nbsp;NIP. {{ $group->nip }}</span>
                        @endif
                        @if(!empty($group->bidang) && $group->bidang !== '-')
                            <span class="group-employee-meta">&nbsp;&bull;&nbsp;{{ $group->bidang }}</span>
                        @endif
                    </th>
                </tr>
                <tr class="column-header-row">
                    <th class="col-no" style="width: {{ $colNoPt }}pt;">No</th>
                    <th class="col-tanggal" style="width: {{ $colTanggalPt }}pt;">Tanggal</th>
                    <th class="col-uraian" style="text-align: left;">Uraian Tugas</th>
                    <th class="col-status" style="width: {{ $colStatusPt }}pt; {{ $statusNowrapCss }}">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($group->activities as $act)
                    @php $globalNo++; @endphp
                    <tr>
                        <td class="text-center col-no">{{ $globalNo }}</td>
                        <td class="text-center col-tanggal">{{ $act->date_formatted }}</td>
                        <td class="col-uraian">
                            <div class="task-title">{{ $act->activity_name }}</div>
                            @if(!empty($act->description))
                                <div class="task-desc">{!! nl2br(e($act->description)) !!}</div>
                            @endif
                        </td>
                        <td class="text-center status-badge col-status" style="{{ $statusNowrapCss }}">{{ $act->status_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <table class="data-table">
            <thead>
                <tr class="column-header-row">
                    <th class="col-no" style="width: {{ $colNoPt }}pt;">No</th>
                    <th class="col-tanggal" style="width: {{ $colTanggalPt }}pt;">Tanggal</th>
                    <th class="col-uraian" style="text-align: left;">Uraian Tugas</th>
                    <th class="col-status" style="width: {{ $colStatusPt }}pt; {{ $statusNowrapCss }}">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="4" class="text-center">Tidak ada data pada periode ini</td>
                </tr>
            </tbody>
        </table>
    @endforelse

    <table class="footer-ttd" border="0">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%; text-align: center;">
                <p style="margin: 0;">Gorontalo, {{ $nowWita->copy()->locale('id')->isoFormat('D MMMM Y') }}</p>
                <p style="margin: 2px 0;">Mengetahui,</p>
                <p style="margin: 2px 0 40px 0; font-weight: bold;">{{ strtoupper($settings->jabatan_kepala_dinas ?? 'KEPALA DINAS') }}</p>
                <p style="font-weight: bold; text-decoration: underline; margin: 0;">{{ $settings->nama_kepala_dinas ?? '(...........................................)' }}</p>
                <p style="margin: 2px 0;">NIP. {{ $settings->nip_kepala_dinas ?? '.......................................' }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
