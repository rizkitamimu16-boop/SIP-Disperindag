<!-- ===================================================================
     MODAL 1: PRESENSI KEHADIRAN (ABSEN MASUK & PULANG) - PERSIS GAMBAR 1
     =================================================================== -->
<div id="modalPresensiKehadiran"
    class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-24 shadow-sip-lg max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <!-- Header Modal -->
        <div class="p-5 sm:p-6 border-b border-sip-subtle flex items-start justify-between shrink-0">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('assets/img/logo-kota-gorontalo.png') }}" alt="Logo Kota Gorontalo"
                    class="w-10 h-11 object-contain shrink-0">
                <div>
                    <h3 id="modalPresensiTitle" class="text-base sm:text-lg font-bold text-sip-ink leading-tight">
                        Presensi Kehadiran &mdash; Absen Masuk</h3>
                    <p class="text-xs text-sip-muted mt-0.5">Dinas Perindustrian dan Perdagangan &bull; Verifikasi
                        Kamera &amp; GPS</p>
                </div>
            </div>
            <button type="button" onclick="closePresensiModal()"
                class="text-sip-muted hover:text-sip-ink p-1.5 rounded-sip-8 hover:bg-sip-container transition cursor-pointer"
                aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Body Modal -->
        <div class="p-4 sm:p-6 space-y-4 flex-1 overflow-y-auto">
            <!-- Info Pegawai & Server -->
            <div class="bg-sip-accent-soft border border-sip-primary-border rounded-sip-12 p-3.5 space-y-2 text-xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted font-medium shrink-0">Nama Pegawai:</span>
                    <span class="text-sip-ink font-bold sm:text-right break-words">{{ auth()->user()->pegawai->nama ?? auth()->user()->name }} ({{ auth()->user()->pegawai->jabatan ?? 'Pegawai' }})</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted font-medium shrink-0">Waktu Presensi:</span>
                    <span id="modalLiveClock" class="text-sip-ink font-bold">03:00:11 WITA</span>
                </div>
            </div>

            <!-- Jadwal Kerja Pegawai Ditetapkan Admin/Kabid (Read-Only) -->
            @php
                $nowModalWita = \Carbon\Carbon::now('Asia/Makassar');
                $officeModal = \App\Models\PengaturanKantor::getPengaturan();
                $pegawaiModal = auth()->user()->pegawai;
                $assignedScheduleModal = $pegawaiModal ? \App\Services\JadwalKerjaService::resolveForDate($pegawaiModal, $nowModalWita) : ['shift' => 'Full Day', 'hari_kerja' => [1,2,3,4,5], 'is_scheduled' => true];
                $assignedShiftModal = $assignedScheduleModal['shift'] ?? 'Full Day';
                $isScheduledModal = $assignedScheduleModal['is_scheduled'] ?? true;
                $assignedWindowModal = \App\Services\JadwalKerjaService::getShiftWindow($officeModal, $assignedShiftModal, false);
                $assignedConfiguredModal = $assignedWindowModal['is_configured'] ?? true;
            @endphp
            <div class="p-3 bg-sip-container border border-sip-subtle rounded-sip-12 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                <div class="min-w-0">
                    <span class="text-sip-muted font-medium block text-[11px]">Jadwal Kerja Hari Ini ({{ $nowModalWita->locale('id')->isoFormat('dddd') }}):</span>
                    @if($isScheduledModal)
                        <span class="font-bold text-sip-primary-active">
                            {{ $assignedShiftModal === 'Jumat' ? 'Shift Jumat' : $assignedShiftModal }}
                            @if($assignedConfiguredModal)
                                ({{ substr($assignedWindowModal['jam_masuk'], 0, 5) }} &ndash; {{ substr($assignedWindowModal['jam_pulang'], 0, 5) }} WITA)
                            @else
                                (Jam kerja belum dikonfigurasi Administrator)
                            @endif
                        </span>
                    @else
                        <span class="font-bold text-sip-secondary">Tidak Dijadwalkan (Libur Pegawai)</span>
                    @endif
                </div>
                <span class="self-start sm:self-center shrink-0 px-2.5 py-1 rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover font-bold border border-sip-primary-border text-[11px]">Otomatis Sistem</span>
            </div>

            <!-- Foto Kehadiran Pegawai Box (Live Web Camera + Hybrid Fallback) -->
            <div class="border border-sip-primary-border bg-sip-accent-soft/60 rounded-sip-16 p-3.5 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-7 h-7 rounded-sip-8 bg-sip-primary-soft text-sip-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs sm:text-sm font-bold text-sip-ink leading-tight">Foto Kehadiran Pegawai</p>
                            <p id="fotoStatusText" class="text-[11px] font-semibold text-emerald-600">Menyiapkan kamera live...</p>
                        </div>
                    </div>
                    <!-- Tombol Ganti Kamera Depan / Belakang -->
                    <button type="button" id="btnSwitchCamera" onclick="switchLiveCamera()"
                        class="text-sip-secondary hover:text-sip-primary text-[11px] font-semibold px-2.5 py-1 rounded-sip-8 border border-sip-subtle bg-sip-surface hover:bg-sip-container transition flex items-center space-x-1 cursor-pointer shadow-sip-sm"
                        title="Ganti Kamera Depan / Belakang">
                        <svg class="w-3.5 h-3.5 text-sip-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Putar</span>
                    </button>
                </div>

                <!-- Video Viewfinder Container -->
                <div id="liveCameraContainer" style="background-color: #0f172a;" class="relative rounded-sip-12 overflow-hidden bg-slate-900 h-52 sm:h-60 flex items-center justify-center border border-sip-subtle shadow-inner">
                    <video id="videoPresensiLive" autoplay playsinline muted style="background-color: #0f172a;" class="w-full h-full object-cover transform -scale-x-100"></video>
                    
                    <!-- Panduan Bingkai Wajah -->
                    <div id="faceGuideFrame" class="pointer-events-none absolute inset-x-10 inset-y-4 sm:inset-x-20 sm:inset-y-5 border-2 border-dashed border-sip-accent/80 rounded-sip-16 flex flex-col items-center justify-between p-2">
                        <span class="text-[10px] text-white/90 bg-black/50 px-2 py-0.5 rounded-full font-medium backdrop-blur-xs">Posisikan wajah Anda di dalam kotak</span>
                        <div class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></div>
                    </div>

                    <!-- Snapshot Result Preview (Muncul setelah dijepret) -->
                    <div id="snapshotPreviewContainer" class="hidden absolute inset-0 bg-slate-900 z-10 flex items-center justify-center">
                        <img id="snapshotPreviewImg" src="" alt="Hasil Foto Presensi" class="w-full h-full object-cover">
                    </div>
                </div>

                <!-- Live Camera Controls -->
                <div class="flex items-center gap-2">
                    <button type="button" id="btnCaptureLive" onclick="captureLiveSnapshot()"
                        class="w-full py-2.5 px-4 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-xs font-bold rounded-sip-12 shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                        <svg class="w-4 h-4 text-sip-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <circle cx="12" cy="12" r="3.5" fill="currentColor" />
                        </svg>
                        <span>Jepret Foto Wajah</span>
                    </button>

                    <button type="button" id="btnRetakeLive" onclick="retakeLiveSnapshot()"
                        class="hidden w-full py-2.5 px-4 bg-sip-surface hover:bg-sip-container border border-sip-subtle text-sip-ink text-xs font-bold rounded-sip-12 transition flex items-center justify-center space-x-1.5 cursor-pointer">
                        <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Foto Ulang</span>
                    </button>
                </div>

                <!-- Fallback to Native Camera / Gallery File Upload -->
                <div class="pt-2 border-t border-sip-primary-border flex flex-wrap items-center justify-between gap-2 text-xs text-sip-muted">
                    <span>Kendala kamera langsung?</span>
                    <input type="file" accept="image/*" capture="user" id="inputFotoPresensi" class="hidden" onchange="handleFotoPresensi(this)">
                    <button type="button" onclick="document.getElementById('inputFotoPresensi').click()"
                        class="text-sip-primary hover:text-sip-primary-hover font-bold underline cursor-pointer">
                        Gunakan Kamera Bawaan / Galeri
                    </button>
                </div>
            </div>

            <!-- Peta & GPS Koordinat Interaktif (Persis Gambar 1) -->
            <div
                class="relative rounded-sip-16 border border-sip-subtle overflow-hidden bg-sip-container h-48 flex items-center justify-center">
                <!-- Subtle Map Grid Pattern -->
                <div
                    class="absolute inset-0 bg-[linear-gradient(to_right,#DDE5FC_1px,transparent_1px),linear-gradient(to_bottom,#DDE5FC_1px,transparent_1px)] bg-[size:24px_24px]">
                </div>

                <!-- White Street Cross Lines -->
                <div
                    class="absolute inset-x-0 top-1/2 -translate-y-1/2 h-5 bg-white/85 border-y border-slate-200 pointer-events-none">
                </div>
                <div
                    class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-5 bg-white/85 border-x border-slate-200 pointer-events-none">
                </div>

                <!-- Radius Lingkaran Hijau Putus-putus -->
                <div
                    class="relative z-10 w-28 h-28 rounded-full border-2 border-dashed border-emerald-500 bg-emerald-500/10 flex items-center justify-center animate-pulse">
                    <!-- User Position Dot -->
                    <div class="relative flex items-center justify-center">
                        <div class="w-4 h-4 rounded-full bg-sip-primary ring-4 ring-sip-primary/30"></div>
                        <div class="w-2 h-2 rounded-full bg-white absolute"></div>
                    </div>
                </div>

                <!-- Marker Label Kantor DISPERDAGIN -->
                <div class="absolute z-15 top-1/2 left-1/2 -translate-x-1/2 translate-y-2">
                    <div class="flex flex-col items-center">
                        <div class="w-2.5 h-2.5 rounded-full bg-sip-sidebar mb-0.5"></div>
                        <span
                            class="bg-sip-sidebar text-white text-[10px] font-bold px-2.5 py-1 rounded shadow-sip-sm tracking-wide">
                            Kantor DISPERDAGIN
                        </span>
                    </div>
                </div>

                <!-- Bottom Bar Koordinat & Sinkronkan -->
                <div class="absolute bottom-2.5 inset-x-2.5 sm:inset-x-3 z-20 flex flex-wrap items-center justify-between gap-2">
                    <div id="modalKoordinatText"
                        class="bg-slate-900/90 backdrop-blur-xs text-white text-[11px] tabular-nums px-2.5 py-1.5 rounded-sip-8 shadow-sip-sm font-semibold flex items-center space-x-1.5">
                        <span>Lat: - &bull; Long: -</span>
                    </div>
                    <button type="button" onclick="syncLocation()"
                        class="bg-sip-surface/95 hover:bg-sip-surface text-sip-ink text-[11px] font-bold px-3 py-1.5 rounded-sip-8 border border-sip-subtle shadow-sip-sm cursor-pointer flex items-center space-x-1.5 transition shrink-0">
                        <svg id="syncIcon" class="w-3.5 h-3.5 text-sip-primary" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Sinkronkan Lokasi</span>
                    </button>
                </div>
            </div>

            <!-- Radius Lokasi Valid Banner -->
            <div id="modalRadiusBanner"
                class="rounded-sip-12 border border-sip-subtle bg-sip-container p-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
                <div class="flex items-center space-x-2.5 min-w-0">
                    <div id="modalRadiusIconBox"
                        class="w-8 h-8 rounded-full bg-sip-container-secondary text-sip-secondary flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p id="modalRadiusTitle" class="text-xs sm:text-sm font-bold text-sip-ink">Lokasi Belum Disinkronkan</p>
                        <p id="modalRadiusSubtitle" class="text-[11px] text-sip-muted">Tekan tombol Sinkronkan Lokasi terlebih dahulu</p>
                    </div>
                </div>
                <span id="modalRadiusBadge"
                    class="bg-slate-500 text-white text-xs font-black px-3 py-1 rounded-full shadow-sip-sm tracking-wider hidden shrink-0">
                    -
                </span>
            </div>
        </div>

        <!-- Footer Modal -->
        <div class="p-4 sm:p-5 bg-sip-container/75 border-t border-sip-subtle flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 sm:gap-3">
            <button type="button" onclick="closePresensiModal()"
                class="w-full sm:w-auto px-5 py-2.5 rounded-sip-12 border border-sip-subtle bg-sip-surface hover:bg-sip-container-secondary text-sip-ink text-xs sm:text-sm font-semibold transition cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="konfirmasiPresensi()"
                class="w-full sm:w-auto px-6 py-2.5 rounded-sip-12 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-xs sm:text-sm font-bold shadow-sip-sm transition cursor-pointer">
                Konfirmasi Presensi
            </button>
        </div>
    </div>
</div>

<!-- ===================================================================
     MODAL 2: PELAPORAN KEGIATAN KANTOR - PERSIS GAMBAR 2
     =================================================================== -->
<div id="modalPelaporanKegiatan"
    class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-24 shadow-sip-lg max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <!-- Header Modal -->
        <div class="p-5 sm:p-6 border-b border-sip-subtle flex items-start justify-between shrink-0">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('assets/img/logo-kota-gorontalo.png') }}" alt="Logo Kota Gorontalo"
                    class="w-10 h-11 object-contain shrink-0">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-sip-ink leading-tight">Pelaporan Kegiatan Kantor
                    </h3>
                    <p class="text-xs text-sip-muted mt-0.5">Rekap pekerjaan yang dilakukan di kantor pada jam
                        tertentu</p>
                </div>
            </div>
            <button type="button" onclick="closeKegiatanModal()"
                class="text-sip-muted hover:text-sip-ink p-1.5 rounded-sip-8 hover:bg-sip-container transition cursor-pointer"
                aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Body Modal (Terhubung ke Database) -->
        <form id="formModalKegiatan" action="{{ route('pegawai.kegiatan.store') }}" method="POST" enctype="multipart/form-data"
            class="p-5 sm:p-6 space-y-4 flex-1 overflow-y-auto">
            @csrf
            <input type="hidden" name="tanggal" value="{{ date('Y-m-d') }}">

            <!-- Nama Pekerjaan / Kegiatan -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-sip-ink mb-1.5">Nama Pekerjaan /
                    Kegiatan <span class="text-red-500">*</span></label>
                <input type="text" name="nama_kegiatan" id="kegiatanNama" placeholder="Contoh: Pendataan Harga Pasar Sentral"
                    class="w-full text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 p-3 text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary focus:outline-none transition"
                    required>
            </div>

            <!-- Deskripsi Hasil Pekerjaan -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-sip-ink mb-1.5">Deskripsi Hasil
                    Pekerjaan <span class="text-red-500">*</span></label>
                <textarea name="deskripsi" id="kegiatanDeskripsi" rows="4"
                    placeholder="Jelaskan ringkasan uraian tugas apa saja yang telah dikerjakan secara rinci..."
                    class="w-full text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 p-3 text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary focus:outline-none transition"
                    required></textarea>
            </div>

            <!-- Checkbox Opsi Tugas Lapangan / Dinas Luar -->
            <div class="bg-sip-warning-soft border border-sip-warning-border rounded-sip-16 p-4 flex items-start space-x-3 transition">
                <input type="checkbox" name="is_tugas_lapangan" id="checkTugasLapangan" value="1"
                    class="mt-1 w-4 h-4 text-sip-primary rounded border-slate-300 focus:ring-sip-primary cursor-pointer"
                    onchange="toggleTugasLapangan(this.checked)">
                <div class="flex-1">
                    <label for="checkTugasLapangan" class="text-xs sm:text-sm font-bold text-amber-950 cursor-pointer block">
                        Tugas Lapangan / Dinas Luar (Turun Langsung Sebelum ke Kantor)
                    </label>
                    <p class="text-[11px] text-sip-warning-text mt-0.5 leading-relaxed">
                        Centang opsi ini jika Anda langsung menuju lokasi tugas dinas luar (pasar, IKM, sidak konsumen) sebelum sempat absen datang di kantor. Wajib menyertakan <b>Foto Selfie di Lokasi</b> dan <b>Surat Tugas</b>.
                    </p>
                </div>
            </div>

            <!-- Jam Mulai Tugas Lapangan (Muncul jika dicentang) -->
            <div id="fieldJamMulaiTugas" class="hidden">
                <label class="block text-xs sm:text-sm font-bold text-sip-ink mb-1.5">Jam Mulai Tugas Lapangan <span class="text-red-500">*</span></label>
                <input type="time" name="jam_mulai_tugas" id="jamMulaiTugas" value="{{ date('H:i') }}"
                    class="w-full text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 p-3 text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary focus:outline-none transition">
                <p class="text-[11px] text-sip-muted mt-1">Waktu saat Anda mulai melaksanakan tugas dinas luar di lokasi lapangan.</p>
            </div>

            <!-- Foto Dokumentasi Pekerjaan -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-sip-ink mb-1.5">
                    Foto Dokumentasi Pekerjaan <span id="fotoRequiredBadge" class="text-sip-muted font-normal">(Opsional)</span>
                </label>
                <div
                    class="border border-dashed border-sip-primary-border bg-sip-container/70 rounded-sip-16 p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div id="fotoKegiatanThumb"
                            class="w-12 h-12 rounded-sip-12 bg-sip-surface border border-sip-subtle flex items-center justify-center text-sip-muted overflow-hidden shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-sip-ink">Foto Dokumentasi</p>
                            <p id="fotoKegiatanStatus" class="text-[11px] text-sip-muted truncate">Belum ada foto</p>
                        </div>
                    </div>
                    <input type="file" name="foto" id="uploadFotoKegiatan" class="hidden" accept="image/*"
                        onchange="handleFotoKegiatanUploaded(this)">
                    <button type="button" onclick="document.getElementById('uploadFotoKegiatan').click()"
                        class="w-full sm:w-auto bg-sip-surface hover:bg-sip-primary-soft border border-sip-subtle hover:border-sip-primary-border text-sip-ink text-xs font-semibold px-3.5 py-2 rounded-sip-12 shadow-sip-sm transition flex items-center justify-center space-x-1.5 cursor-pointer shrink-0">
                        <svg class="w-4 h-4 text-sip-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        </svg>
                        <span>Pilih Foto</span>
                    </button>
                </div>
            </div>

            <!-- Foto Surat Turun Lapangan / Surat Tugas -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-sip-ink mb-1.5">
                    Surat Perintah Tugas / Turun Lapangan <span id="suratRequiredBadge" class="text-sip-muted font-normal">(Opsional)</span>
                </label>
                <div class="border border-dashed border-sip-primary-border bg-sip-container/70 rounded-sip-16 p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div id="suratTugasThumb"
                            class="w-12 h-12 rounded-sip-12 bg-sip-surface border border-sip-subtle flex items-center justify-center text-sip-muted overflow-hidden shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-sip-ink">Surat Tugas</p>
                            <p id="suratTugasStatus" class="text-[11px] text-sip-muted truncate">Opsional</p>
                        </div>
                    </div>
                    <input type="file" name="surat_tugas" id="uploadSuratTugas" class="hidden" accept="image/*,application/pdf"
                        onchange="handleSuratTugasUploaded(this)">
                    <button type="button" onclick="document.getElementById('uploadSuratTugas').click()"
                        class="w-full sm:w-auto bg-sip-surface hover:bg-sip-primary-soft border border-sip-subtle hover:border-sip-primary-border text-sip-ink text-xs font-semibold px-3.5 py-2 rounded-sip-12 shadow-sip-sm transition flex items-center justify-center space-x-1.5 cursor-pointer shrink-0">
                        <svg class="w-4 h-4 text-sip-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>Pilih Surat</span>
                    </button>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="pt-4 border-t border-sip-subtle flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 sm:gap-3">
                <button type="button" onclick="closeKegiatanModal()"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-sip-12 border border-sip-subtle bg-sip-surface hover:bg-sip-container text-sip-ink text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="w-full sm:w-auto px-6 py-2.5 rounded-sip-12 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-xs sm:text-sm font-bold shadow-sip-sm transition cursor-pointer">
                    Kirim Laporan Kegiatan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Berkas Resmi (SK Cuti / SPT) untuk Pegawai -->
@include('components.modal-preview-lampiran')

<!-- Modal Bukti Foto Presensi -->
<div id="modalBuktiFoto" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-sm w-full p-5 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle mb-4 sticky top-0 bg-sip-surface z-10">
            <h3 class="text-sm font-bold text-sip-ink">Bukti Foto Presensi</h3>
            <button onclick="closeModal('modalBuktiFoto')" class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1 rounded-sip-8 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="space-y-3">
            <img id="fotoModalImage" src="" alt="Bukti Presensi" class="w-full h-auto max-h-64 object-contain rounded-sip-12 border border-sip-subtle bg-sip-container">
            <div class="text-xs space-y-1 text-sip-secondary bg-sip-container p-3 rounded-sip-12 border border-sip-subtle">
                <p><span class="font-bold text-sip-muted w-16 inline-block">Waktu:</span> <span id="fotoModalJam"></span></p>
                <p><span class="font-bold text-sip-muted w-16 inline-block">Jarak:</span> <span id="fotoModalJarak"></span></p>
                <p><span class="font-bold text-sip-muted w-16 inline-block">Status:</span> <span id="fotoModalStatus"></span></p>
            </div>
        </div>
        <div class="mt-4 text-center">
            <button onclick="closeModal('modalBuktiFoto')" class="px-5 py-2 bg-sip-container text-sip-ink text-xs font-bold rounded-sip-12 hover:bg-sip-container-secondary transition w-full cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Foto Laporan Kegiatan -->
<div id="modalFotoLaporan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-sm w-full p-5 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle mb-4 sticky top-0 bg-sip-surface z-10">
            <h3 class="text-sm font-bold text-sip-ink">Foto Dokumentasi Laporan</h3>
            <button onclick="closeModal('modalFotoLaporan')" class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1 rounded-sip-8 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="space-y-3">
            <div id="fotoLaporanModalImageContainer">
                <img id="fotoLaporanModalImage" src="" alt="Bukti Laporan" class="w-full h-auto max-h-64 object-contain rounded-sip-12 border border-sip-subtle bg-sip-container">
            </div>
            <div id="fotoLaporanModalPdfContainer" class="hidden p-5 rounded-sip-12 border border-sip-danger-border bg-sip-danger-soft text-center space-y-3">
                <div class="w-12 h-12 rounded-sip-12 bg-red-100 text-red-600 mx-auto flex items-center justify-center">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                </div>
                <div>
                    <p class="text-xs font-bold text-sip-ink">Dokumen Berkas (PDF)</p>
                    <p class="text-[11px] text-sip-muted">Berkas Surat Tugas elektronik terlampir</p>
                </div>
                <a id="fotoLaporanModalPdfLink" href="#" target="_blank" class="inline-flex items-center space-x-1.5 px-4 py-2 bg-sip-surface hover:bg-sip-container-secondary text-sip-ink border border-sip-subtle text-xs font-bold rounded-sip-12 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Buka Dokumen PDF</span>
                </a>
            </div>
            <div class="text-xs space-y-1 text-sip-secondary bg-sip-container p-3 rounded-sip-12 border border-sip-subtle">
                <p><span class="font-bold text-sip-muted w-16 inline-block">Kegiatan:</span> <span id="fotoLaporanModalKegiatan"></span></p>
            </div>
        </div>
        <div class="mt-4 text-center">
            <button onclick="closeModal('modalFotoLaporan')" class="px-5 py-2 bg-sip-container text-sip-ink text-xs font-bold rounded-sip-12 hover:bg-sip-container-secondary transition w-full cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

<!-- ===================================================================
     MODAL DETAIL LAPORAN KEGIATAN (POP-UP IDENTIK DENGAN ADMIN)
     =================================================================== -->
<div id="modalDetailKegiatan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-2xl w-full p-5 sm:p-6 shadow-sip-lg animate-in fade-in zoom-in-95 duration-150 space-y-4 max-h-[90vh] overflow-y-auto">
        
        <!-- Header Modal -->
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-sip-primary-soft text-sip-primary border border-sip-primary-border flex items-center justify-center font-bold text-xs">
                    LK
                </div>
                <div>
                    <h3 class="text-base font-bold text-sip-ink leading-tight">Detail Laporan Kegiatan</h3>
                </div>
            </div>
            <button type="button" onclick="closeDetailKegiatanModal()" class="p-1.5 rounded-sip-8 text-sip-muted hover:text-sip-ink hover:bg-sip-container transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Detail Konten (Identik dengan Admin) -->
        <div class="space-y-3 text-xs sm:text-sm">
            <div class="p-3.5 sm:p-4 rounded-sip-12 bg-sip-container border border-sip-subtle space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-0.5 sm:gap-2 py-1 border-b border-sip-subtle">
                    <span class="text-sip-muted font-medium shrink-0">Tanggal Pelaksanaan:</span>
                    <strong id="detailModalTanggal" class="text-sip-ink tabular-nums">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-0.5 sm:gap-2 py-1 border-b border-sip-subtle">
                    <span class="text-sip-muted font-medium shrink-0">Waktu Pengiriman:</span>
                    <span id="detailModalWaktu" class="text-sip-secondary tabular-nums font-semibold">-</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-0.5 sm:gap-2 py-1 border-b border-sip-subtle">
                    <span class="text-sip-muted font-medium shrink-0">Nama Kegiatan:</span>
                    <strong id="detailModalNama" class="text-sip-ink sm:text-right sm:max-w-xs break-words">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1 sm:gap-2 py-1 border-b border-sip-subtle">
                    <span class="text-sip-muted font-medium shrink-0">Status Verifikasi:</span>
                    <span id="detailModalStatusBadge" class="inline-flex items-center self-start sm:self-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                        Menunggu Review
                    </span>
                </div>
                <div id="detailModalNilaiContainer" class="hidden flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1 sm:gap-2 py-1 border-b border-sip-subtle">
                    <span class="text-sip-muted font-medium shrink-0">Nilai Kualitas Atasan:</span>
                    <span class="inline-flex items-center space-x-1.5">
                        <strong id="detailModalNilai" class="text-sip-success-text font-bold bg-sip-success-soft px-2.5 py-0.5 rounded-sip-8 border border-sip-success-border">0</strong>
                        <span id="detailModalKategoriMutu" class="text-xs text-sip-muted font-semibold"></span>
                    </span>
                </div>
                <div>
                    <span class="text-sip-muted block mb-1 font-medium">Uraian / Output Tugas:</span>
                    <div class="text-sip-secondary bg-sip-surface p-3 rounded-sip-12 border border-sip-subtle max-h-40 overflow-y-auto whitespace-pre-wrap break-words leading-relaxed" id="detailModalDeskripsi">-</div>
                </div>
                <div id="detailModalCatatanContainer" class="hidden">
                    <span id="detailModalCatatanLabel" class="text-sip-primary-hover block mb-1 font-semibold">Catatan Evaluasi / Masukan Atasan:</span>
                    <div class="text-sip-primary-active bg-sip-primary-soft p-3 rounded-sip-12 border border-sip-primary-border max-h-32 overflow-y-auto whitespace-pre-wrap break-words leading-relaxed" id="detailModalCatatan">-</div>
                </div>
                <div id="detailModalFotoContainer" class="hidden">
                    <span class="text-sip-muted block mb-1 font-medium">Foto Dokumentasi Kegiatan:</span>
                    <img id="detailModalFoto" src="" alt="Foto Laporan" class="w-full h-auto max-h-56 object-contain rounded-sip-12 border border-sip-subtle bg-sip-surface">
                </div>
                <div id="detailModalSuratContainer" class="hidden">
                    <span class="text-sip-muted block mb-1 font-medium">Surat Turun Lapangan:</span>
                    <div id="detailModalSuratImageContainer">
                        <img id="detailModalSurat" src="" alt="Surat Tugas" class="w-full h-auto max-h-56 object-contain rounded-sip-12 border border-sip-subtle bg-sip-surface">
                    </div>
                    <div id="detailModalSuratPdfContainer" class="hidden p-3 rounded-sip-12 border border-sip-danger-border bg-sip-danger-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                        <div class="flex items-center space-x-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-sip-8 bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-sip-ink">Berkas Surat Tugas (PDF)</p>
                                <p class="text-[11px] text-sip-muted">Klik tombol untuk membaca dokumen</p>
                            </div>
                        </div>
                        <a id="detailModalSuratPdfLink" href="#" target="_blank" class="w-full sm:w-auto px-3 py-2 sm:py-1.5 bg-sip-surface hover:bg-sip-container-secondary text-sip-ink border border-sip-subtle text-xs font-bold rounded-sip-8 shadow-sip-sm transition flex items-center justify-center space-x-1 cursor-pointer shrink-0">
                            <span>Buka PDF</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Modal -->
        <div class="pt-3 border-t border-sip-subtle flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
            <button type="button" id="btnDetailToRevisi" onclick="triggerRevisiDariDetailModal()"
                class="hidden w-full sm:w-auto px-4 py-2.5 rounded-sip-12 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text border border-sip-warning-border text-xs sm:text-sm font-bold shadow-sip-sm transition cursor-pointer">
                Perbaiki &amp; Ajukan Ulang
            </button>
            <button type="button" onclick="closeDetailKegiatanModal()"
                class="w-full sm:w-auto px-5 py-2.5 rounded-sip-12 bg-sip-container-secondary hover:bg-slate-200 text-sip-ink border border-sip-subtle text-xs sm:text-sm font-bold transition cursor-pointer">
                Tutup
            </button>
        </div>

    </div>
</div>

<script>
    let activeDetailKegiatanData = null;

    function triggerRevisiDariDetailModal() {
        if (!activeDetailKegiatanData || !activeDetailKegiatanData.id) return;
        closeDetailKegiatanModal();
        const form = document.getElementById('formRevisiKegiatan');
        const modal = document.getElementById('modalRevisiKegiatan');
        if (form && modal) {
            form.action = `{{ url('pegawai/kegiatan') }}/${activeDetailKegiatanData.id}`;
            document.getElementById('revisiNamaKegiatan').value = activeDetailKegiatanData.nama_kegiatan || '';
            document.getElementById('revisiDeskripsiKegiatan').value = activeDetailKegiatanData.deskripsi || '';
            document.getElementById('revisiCatatanText').textContent = activeDetailKegiatanData.catatan_kualitas || 'Perbaiki uraian/lampiran laporan.';
            modal.classList.remove('hidden');
        }
    }

    function openDetailKegiatanModal(arg) {
        const modal = document.getElementById('modalDetailKegiatan');
        if (!modal || !arg) return;

        let data = {};
        if (arg instanceof HTMLElement) {
            data = {
                id: arg.getAttribute('data-id') || '',
                nama_kegiatan: arg.getAttribute('data-nama') || '',
                deskripsi: arg.getAttribute('data-deskripsi') || '',
                tanggal: arg.getAttribute('data-tanggal') || '',
                waktu_kirim: arg.getAttribute('data-waktu') || '',
                status_verifikasi: arg.getAttribute('data-status') || 'Menunggu Review',
                nilai_produktivitas: arg.getAttribute('data-prod') || '',
                nilai_kualitas: arg.getAttribute('data-kual') || '',
                catatan_kualitas: arg.getAttribute('data-catatan') || '',
                foto: arg.getAttribute('data-foto') || '',
                surat_tugas: arg.getAttribute('data-surat') || '',
            };
        } else {
            data = arg;
        }
        activeDetailKegiatanData = data;

        document.getElementById('detailModalNama').textContent = data.nama_kegiatan || '-';
        document.getElementById('detailModalDeskripsi').textContent = data.deskripsi || '-';
        document.getElementById('detailModalTanggal').textContent = data.tanggal || '-';
        const waktuEl = document.getElementById('detailModalWaktu');
        if (waktuEl) waktuEl.textContent = data.waktu_kirim || '-';

        const statusBadge = document.getElementById('detailModalStatusBadge');
        const status = (data.status_verifikasi || 'Menunggu Review').toLowerCase();
        if (status === 'disetujui') {
            statusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-sip-success-soft text-sip-success-text border border-sip-success-border';
            statusBadge.textContent = 'Disetujui';
        } else if (status === 'ditolak') {
            statusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border';
            statusBadge.textContent = 'Ditolak';
        } else {
            statusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border';
            statusBadge.textContent = 'Menunggu Review';
        }

        const nilaiContainer = document.getElementById('detailModalNilaiContainer');
        const nilaiEl = document.getElementById('detailModalNilai');
        const mutuEl = document.getElementById('detailModalKategoriMutu');
        if (data.nilai_kualitas && parseFloat(data.nilai_kualitas) > 0) {
            nilaiContainer.classList.remove('hidden');
            const val = parseFloat(data.nilai_kualitas);
            nilaiEl.textContent = val;
            let mutu = '';
            if (val >= 90) mutu = '(A - Sangat Baik)';
            else if (val >= 80) mutu = '(B - Baik)';
            else if (val >= 70) mutu = '(C - Cukup)';
            else mutu = '(D - Kurang)';
            if (mutuEl) mutuEl.textContent = mutu;
        } else {
            nilaiContainer.classList.add('hidden');
            if (mutuEl) mutuEl.textContent = '';
        }

        const catatanContainer = document.getElementById('detailModalCatatanContainer');
        const catatanLabel = document.getElementById('detailModalCatatanLabel');
        const catatanEl = document.getElementById('detailModalCatatan');
        const revisiBtn = document.getElementById('btnDetailToRevisi');
        if (data.catatan_kualitas && data.catatan_kualitas.trim() !== '') {
            catatanContainer.classList.remove('hidden');
            catatanEl.textContent = data.catatan_kualitas;
            if (status === 'ditolak') {
                if (catatanLabel) {
                    catatanLabel.textContent = 'Alasan Penolakan:';
                    catatanLabel.className = 'text-sip-danger-text block mb-1 font-semibold';
                }
                catatanEl.className = 'text-sip-danger-text bg-sip-danger-soft p-3 rounded-sip-12 border border-sip-danger-border max-h-32 overflow-y-auto whitespace-pre-wrap break-words leading-relaxed';
            } else {
                if (catatanLabel) {
                    catatanLabel.textContent = 'Catatan Evaluasi / Masukan Atasan:';
                    catatanLabel.className = 'text-sip-primary-hover block mb-1 font-semibold';
                }
                catatanEl.className = 'text-sip-primary-active bg-sip-primary-soft p-3 rounded-sip-12 border border-sip-primary-border max-h-32 overflow-y-auto whitespace-pre-wrap break-words leading-relaxed';
            }
        } else {
            catatanContainer.classList.add('hidden');
        }
        if (revisiBtn) {
            if (status === 'ditolak' && data.id) {
                revisiBtn.classList.remove('hidden');
            } else {
                revisiBtn.classList.add('hidden');
            }
        }

        const fotoContainer = document.getElementById('detailModalFotoContainer');
        const fotoEl = document.getElementById('detailModalFoto');
        if (data.foto && data.foto !== '') {
            fotoContainer.classList.remove('hidden');
            fotoEl.src = (data.foto.startsWith('http') || data.foto.startsWith('/')) ? data.foto : '/media/' + data.foto;
        } else {
            fotoContainer.classList.add('hidden');
            fotoEl.src = '';
        }

        const suratContainer = document.getElementById('detailModalSuratContainer');
        if (suratContainer) {
            if (data.surat_tugas && data.surat_tugas !== '') {
                const fullSuratUrl = (data.surat_tugas.startsWith('http') || data.surat_tugas.startsWith('/')) ? data.surat_tugas : `{{ url('media') }}/${data.surat_tugas}`;
                const isPdf = fullSuratUrl.toLowerCase().split('?')[0].endsWith('.pdf');
                const imgContainer = document.getElementById('detailModalSuratImageContainer');
                const pdfContainer = document.getElementById('detailModalSuratPdfContainer');
                const pdfLink = document.getElementById('detailModalSuratPdfLink');
                const imgEl = document.getElementById('detailModalSurat');

                if (isPdf) {
                    if (imgContainer) imgContainer.classList.add('hidden');
                    if (pdfContainer) pdfContainer.classList.remove('hidden');
                    if (pdfLink) pdfLink.href = fullSuratUrl;
                    if (imgEl) imgEl.src = '';
                } else {
                    if (imgContainer) imgContainer.classList.remove('hidden');
                    if (pdfContainer) pdfContainer.classList.add('hidden');
                    if (imgEl) imgEl.src = fullSuratUrl;
                }
                suratContainer.classList.remove('hidden');
            } else {
                suratContainer.classList.add('hidden');
            }
        }

        modal.classList.remove('hidden');
    }

    function closeDetailKegiatanModal() {
        const modal = document.getElementById('modalDetailKegiatan');
        if (modal) modal.classList.add('hidden');
    }
</script>

