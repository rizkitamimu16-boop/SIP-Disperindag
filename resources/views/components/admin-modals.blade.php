<!-- Modal 1: Tambah Pegawai Baru (Terhubung ke Database) -->
<div id="modalTambahPegawai" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-lg w-full p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Tambah Pegawai PPPK Baru</h3>
                <p class="text-[11px] text-sip-muted">Mendaftarkan data pegawai baru ke dalam sistem</p>
            </div>
            <button onclick="closeModal('modalTambahPegawai')"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('admin.pegawai.store') }}" method="POST" class="mt-4 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nomor Induk Pegawai (NIP) <span class="text-red-500">*</span></label>
                <input type="text" name="nip" placeholder="Contoh: 19950620 202203 2 007" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition tabular-nums">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nama Lengkap & Gelar <span class="text-red-500">*</span></label>
                <input type="text" name="nama" placeholder="Nama lengkap pegawai beserta gelar..." required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Bidang Resmi <span class="text-red-500">*</span></label>
                    @if(auth()->user()->isKabid())
                        <input type="hidden" name="bidang" value="{{ auth()->user()->bidang }}">
                        <input type="text" value="{{ auth()->user()->bidang }}" disabled
                            class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-container text-sip-secondary outline-none font-semibold cursor-not-allowed">
                    @else
                        <select name="bidang" required
                            class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                            <option value="Sekretariat">Sekretariat</option>
                            <option value="Perdagangan">Perdagangan</option>
                            <option value="Perindustrian">Perindustrian</option>
                            <option value="Perlindungan Konsumen">Perlindungan Konsumen</option>
                        </select>
                    @endif
                </div>
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Jabatan <span class="text-red-500">*</span></label>
                    <input type="text" name="jabatan" placeholder="Contoh: Staf Pemantau Pasar..." required
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Email Kedinasan <span class="text-red-500">*</span></label>
                <input type="email" name="email" placeholder="nama@disperindag.gorontalokota.go.id" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Username Login</label>
                    <input type="text" name="username" placeholder="Opsional (otomatis jika dikosongkan)"
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition tabular-nums">
                    <span class="text-[10px] text-sip-muted">Otomatis unik jika tidak diisi</span>
                </div>
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Kata Sandi Awal (Opsional)</label>
                    <input type="password" name="password" minlength="8" placeholder="Kosongkan untuk default: pegawai.123"
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                    <span class="text-[10px] text-sip-muted">Jika kosong, otomatis diset menjadi: pegawai.123</span>
                </div>
            </div>

            <div class="p-3 sm:p-3.5 bg-sip-container border border-sip-subtle rounded-sip-12 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="font-bold text-sip-ink text-xs uppercase tracking-wider">Penetapan Jadwal Kerja Mingguan</div>
                    <div class="w-full sm:w-44">
                        <input type="date" name="tanggal_mulai" value="{{ \Carbon\Carbon::now('Asia/Makassar')->toDateString() }}"
                            class="w-full h-9 px-2.5 border border-sip-subtle rounded-sip-8 bg-sip-surface text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                    @foreach([1=>'Senin', 2=>'Selasa', 3=>'Rabu', 4=>'Kamis', 5=>'Jumat', 6=>'Sabtu', 7=>'Minggu'] as $iso => $lbl)
                    <div class="bg-sip-surface border border-sip-subtle rounded-sip-8 p-2 flex sm:block items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-sip-ink sm:mb-1 shrink-0">{{ $lbl }}</label>
                        <select name="jadwal_harian[{{ $iso }}]" class="w-40 sm:w-full h-9 px-2 text-xs border border-sip-subtle rounded-sip-8 bg-sip-container text-sip-ink outline-none">
                            @if($iso === 5)
                                <option value="Jumat" selected>Shift Jumat</option>
                                <option value="Full Day">Full Day</option>
                                <option value="Pagi">Shift Pagi</option>
                                <option value="Siang">Shift Siang</option>
                                <option value="">Libur</option>
                            @else
                                <option value="Full Day" {{ $iso <= 4 ? 'selected' : '' }}>Full Day</option>
                                <option value="Pagi">Shift Pagi</option>
                                <option value="Siang">Shift Siang</option>
                                <option value="Jumat">Shift Jumat</option>
                                <option value="" {{ $iso >= 6 ? 'selected' : '' }}>Libur</option>
                            @endif
                        </select>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalTambahPegawai')"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container text-sip-ink rounded-sip-12 font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
                <button type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm transition cursor-pointer flex items-center justify-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Data Pegawai</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 1.5: Edit Pegawai -->
<div id="modalEditPegawai" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-lg w-full p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Edit Data Pegawai PPPK</h3>
                <p class="text-[11px] text-sip-muted">Ubah informasi biodata, bidang, atau status pegawai</p>
            </div>
            <button onclick="closeModal('modalEditPegawai')" type="button"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="formEditPegawai" method="POST" class="mt-4 space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            
            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nomor Induk Pegawai (NIP) <span class="text-red-500">*</span></label>
                <input type="text" name="nip" id="edit_nip" placeholder="Contoh: 19950620 202203 2 007" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition tabular-nums">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nama Lengkap & Gelar <span class="text-red-500">*</span></label>
                <input type="text" name="nama" id="edit_nama" placeholder="Nama lengkap pegawai beserta gelar..." required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Bidang Resmi <span class="text-red-500">*</span></label>
                    @if(auth()->user()->isKabid())
                        <input type="hidden" name="bidang" value="{{ auth()->user()->bidang }}">
                        <input type="text" value="{{ auth()->user()->bidang }}" disabled
                            class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-container text-sip-secondary outline-none font-semibold cursor-not-allowed">
                    @else
                        <select name="bidang" id="edit_bidang" required
                            class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                            <option value="Sekretariat">Sekretariat</option>
                            <option value="Perdagangan">Perdagangan</option>
                            <option value="Perindustrian">Perindustrian</option>
                            <option value="Perlindungan Konsumen">Perlindungan Konsumen</option>
                        </select>
                    @endif
                </div>
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Jabatan <span class="text-red-500">*</span></label>
                    <input type="text" name="jabatan" id="edit_jabatan" placeholder="Contoh: Staf Pemantau Pasar..." required
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Email Kedinasan <span class="text-red-500">*</span></label>
                    <input type="email" name="email" id="edit_email" placeholder="nama@disperindag.gorontalokota.go.id" required
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                </div>
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Status Kepegawaian <span class="text-red-500">*</span></label>
                    <select name="status" id="edit_status" required
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                        <option value="Aktif">Aktif</option>
                        <option value="Cuti">Cuti</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalEditPegawai')"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container text-sip-ink rounded-sip-12 font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
                <button type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm transition cursor-pointer flex items-center justify-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Detail Pegawai -->
<div id="modalDetailPegawai" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-md w-full p-5 sm:p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <h3 class="text-base font-bold text-sip-ink">Detail Informasi Pegawai</h3>
            <button onclick="closeModal('modalDetailPegawai')"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="mt-4 space-y-3 text-xs">
            <div class="flex items-center space-x-3.5 pb-3 border-b border-sip-subtle">
                <div id="detailAvatar"
                    class="w-12 h-12 rounded-sip-16 bg-sip-primary text-white font-bold text-base flex items-center justify-center shrink-0">
                    PG
                </div>
                <div class="min-w-0 flex-1">
                    <h4 id="detailNama" class="text-sm font-bold text-sip-ink break-words">Nama Pegawai</h4>
                    <p id="detailJabatan" class="text-sip-muted break-words">Jabatan</p>
                    <span id="detailId" class="text-[11px] tabular-nums text-sip-primary font-semibold break-all">NIP</span>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle min-w-0">
                    <span class="text-sip-muted block text-[11px]">NIP</span>
                    <span id="detailNip" class="tabular-nums font-bold text-sip-ink break-all">-</span>
                </div>
                <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle min-w-0">
                    <span class="text-sip-muted block text-[11px]">Bidang</span>
                    <span id="detailBidang" class="font-bold text-sip-ink break-words">Sekretariat</span>
                </div>
                <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle min-w-0">
                    <span class="text-sip-muted block text-[11px]">Email Dinas</span>
                    <span id="detailEmail" class="font-bold text-sip-ink truncate block">-</span>
                </div>
                <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle min-w-0">
                    <span class="text-sip-muted block text-[11px]">No. HP / WhatsApp</span>
                    <span id="detailNoHp" class="font-bold text-sip-ink break-words">-</span>
                </div>
                <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle sm:col-span-2 min-w-0">
                    <span class="text-sip-muted block text-[11px]">Alamat Domisili</span>
                    <span id="detailAlamat" class="font-bold text-sip-ink break-words">-</span>
                </div>
                <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle sm:col-span-2 min-w-0">
                    <span class="text-sip-muted block text-[11px]">Status Kepegawaian</span>
                    <span id="detailStatus" class="font-bold text-emerald-700">Aktif</span>
                </div>
            </div>
            <div class="flex justify-end pt-3 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalDetailPegawai')"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container text-sip-ink rounded-sip-12 font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 3: Reset Kata Sandi Pegawai -->
<div id="modalResetSandiPegawai" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-sm w-full p-5 sm:p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Reset Kata Sandi</h3>
                    <p class="text-[11px] text-sip-muted">Atur ulang kata sandi ke default (pegawai.123)</p>
                </div>
            </div>
            <button onclick="closeModal('modalResetSandiPegawai')" class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <div class="mt-4 text-xs text-sip-secondary space-y-3">
            <p>
                Apakah Anda yakin ingin mereset kata sandi akun pegawai <strong id="resetPegawaiNama" class="text-sip-ink"></strong>?
            </p>
            <div class="p-3 bg-sip-warning-soft rounded-sip-12 border border-sip-warning-border flex items-start space-x-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sip-warning-text leading-relaxed">
                    Kata sandi akun pegawai ini akan direset langsung menjadi default: <strong class="tabular-nums">pegawai.123</strong> (tanpa perlu verifikasi email).
                </p>
            </div>
        </div>

        <form id="formResetSandiPegawai" method="POST" class="mt-5 flex justify-end space-x-2 pt-3 border-t border-sip-subtle">
            @csrf
            <button type="button" onclick="closeModal('modalResetSandiPegawai')"
                class="px-4 py-2 bg-sip-container text-sip-ink rounded-sip-12 text-xs font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
            <button type="submit"
                style="background-color: #d97706; color: #ffffff;"
                class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-sip-12 text-xs font-bold shadow-sip-sm cursor-pointer">Ya, Reset Sandi</button>
        </form>
    </div>
</div>

<!-- Modal 4: Konfirmasi Hapus Pegawai -->
<div id="modalHapusPegawai" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-sm w-full p-5 sm:p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="text-center">
            <div class="w-12 h-12 rounded-sip-16 bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-sip-ink">Hapus Data Pegawai</h3>
            <p class="text-xs text-sip-muted mt-1">
                Data pegawai <strong id="hapusPegawaiNama" class="text-sip-ink"></strong> beserta akun login dan seluruh rekap presensinya akan dihapus permanen dari sistem.
            </p>
        </div>

        <form id="formHapusPegawai" method="POST" class="mt-5 flex justify-center space-x-2">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeModal('modalHapusPegawai')"
                class="px-4 py-2 bg-sip-container text-sip-ink rounded-sip-12 text-xs font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
            <button type="submit"
                class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-sip-12 text-xs font-bold shadow-sip-sm cursor-pointer">Hapus Permanen</button>
        </form>
    </div>
</div>

<!-- Modal 5: Review Pengajuan (Cuti / Izin) -->
<div id="modalReviewPengajuan"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-md w-full p-5 sm:p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <h3 class="text-base font-bold text-sip-ink">Review Pengajuan Pegawai</h3>
            <button type="button" onclick="closeModal('modalReviewPengajuan')"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="mt-4 space-y-3 text-xs">
            <div class="p-3 rounded-sip-12 bg-sip-container border border-sip-subtle space-y-2">
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Pegawai Pemohon:</span>
                    <strong id="reviewModalNama" class="text-sip-ink sm:text-right break-words">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Jenis Pengajuan:</span>
                    <strong id="reviewModalJenis" class="text-sip-primary-hover font-bold sm:text-right">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Rentang Waktu:</span>
                    <strong id="reviewModalWaktu" class="text-sip-ink sm:text-right break-words">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Keterangan / Alasan:</span>
                    <span id="reviewModalAlasan" class="text-sip-secondary sm:text-right break-words">-</span>
                </div>
                <div id="reviewModalLampiranWrap" class="hidden pt-1 border-t border-sip-subtle flex items-center justify-between gap-2">
                    <span class="text-sip-muted shrink-0">Dokumen Pendukung:</span>
                    <button type="button" id="reviewModalLampiranBtn"
                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border text-[11px] font-bold hover:bg-blue-100 transition cursor-pointer">
                        <span>Buka Lampiran</span>
                    </button>
                </div>
            </div>

            <form id="formReviewPengajuan" method="POST" class="space-y-3 pt-2">
                @csrf
                <input type="hidden" name="status" id="reviewModalStatusInput" value="Disetujui">
                <div>
                    <label for="reviewCatatanAdmin" class="block font-semibold text-sip-secondary mb-1">
                        Catatan Verifikator / Alasan Penolakan
                    </label>
                    <textarea name="catatan_admin" id="reviewCatatanAdmin" rows="2"
                        placeholder="Opsional jika menyetujui; wajib diisi jelas jika menolak..."
                        class="w-full p-2.5 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition"></textarea>
                    <p class="text-[11px] text-sip-muted mt-1">Keputusan persetujuan bersifat final dan mencatat nama pejabat pemroses serta log audit.</p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-sip-subtle">
                    <button type="button" id="btnReviewTolak" onclick="submitReviewPengajuan('Ditolak')"
                        class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border rounded-sip-12 font-bold hover:bg-red-100 transition cursor-pointer">
                        Tolak Pengajuan
                    </button>
                    <button type="button" id="btnReviewSetuju" onclick="submitReviewPengajuan('Disetujui')"
                        class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm transition cursor-pointer">
                        Setujui Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 5b: Koreksi Keputusan Final Khusus Super Admin -->
<div id="modalKoreksiPengajuan"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div
        class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-md w-full p-5 sm:p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Koreksi Keputusan (Super Admin)</h3>
                <p class="text-[11px] text-sip-muted">Perubahan keputusan final tercatat dalam audit log &amp; menyinkronkan ulang presensi.</p>
            </div>
            <button type="button" onclick="closeModal('modalKoreksiPengajuan')"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="mt-4 space-y-3 text-xs">
            <div class="p-3 rounded-sip-12 bg-sip-container border border-sip-subtle space-y-1.5">
                <div class="flex justify-between gap-2">
                    <span class="text-sip-muted">Pegawai:</span>
                    <strong id="koreksiModalNama" class="text-sip-ink text-right">-</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-sip-muted">Jenis &amp; Waktu:</span>
                    <strong id="koreksiModalDetail" class="text-sip-ink text-right">-</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-sip-muted">Status Saat Ini:</span>
                    <strong id="koreksiModalStatusSaatIni" class="text-sip-ink text-right">-</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-sip-muted">Akan Dikoreksi Ke:</span>
                    <strong id="koreksiModalStatusTarget" class="text-sip-primary text-right">-</strong>
                </div>
            </div>

            <form id="formKoreksiPengajuan" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="status" id="koreksiModalStatusInput" value="">
                <div>
                    <label for="koreksiCatatanAdmin" class="block font-semibold text-sip-secondary mb-1">
                        Alasan Koreksi Wajib <span class="text-red-500">*</span>
                    </label>
                    <textarea name="catatan_admin" id="koreksiCatatanAdmin" rows="3" required
                        placeholder="Jelaskan dasar administratif koreksi keputusan..."
                        class="w-full p-2.5 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink placeholder-sip-muted focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition"></textarea>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-sip-subtle">
                    <button type="button" onclick="closeModal('modalKoreksiPengajuan')"
                        class="w-full sm:w-auto px-4 py-2 bg-sip-container-secondary text-sip-secondary rounded-sip-12 font-bold hover:bg-slate-200 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" id="btnSubmitKoreksi" onclick="submitKoreksiPengajuan()"
                        class="w-full sm:w-auto px-4 py-2 bg-sip-primary hover:bg-sip-primary-hover text-white rounded-sip-12 font-bold shadow-sip-sm transition cursor-pointer">
                        Simpan Koreksi Keputusan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 6: Tambah Akun Administrator Baru -->
<div id="modalTambahAdmin" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-md w-full p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-sip-primary text-white flex items-center justify-center font-bold text-xs shadow-sip-sm">
                    AD
                </div>
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Tambah Akun Administrator</h3>
                    <p class="text-[11px] text-sip-muted">Mendaftarkan petugas personalia / kepegawaian baru</p>
                </div>
            </div>
            <button onclick="closeModal('modalTambahAdmin')"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form action="{{ route('admin.pengaturan.admin.store') }}" method="POST" class="mt-4 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Username Login <span class="text-red-500">*</span></label>
                <input type="text" name="username" placeholder="Contoh: admin_kepegawaian" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition tabular-nums">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nama Lengkap Administrator <span class="text-red-500">*</span></label>
                <input type="text" name="nama" placeholder="Nama lengkap petugas..." required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Email Kedinasan <span class="text-red-500">*</span></label>
                <input type="email" name="email" placeholder="admin@disperindag.gorontalokota.go.id" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Peran Penugasan / Bidang</label>
                <select name="bidang"
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                    <option value="">Semua Bidang (Administrator Global / Kepegawaian)</option>
                    <option value="Perindustrian">Kepala Bidang Perindustrian</option>
                    <option value="Perdagangan">Kepala Bidang Perdagangan</option>
                    <option value="Sekretariat">Kepala Bidang Sekretariat</option>
                    <option value="Perlindungan Konsumen">Kepala Bidang Perlindungan Konsumen</option>
                </select>
                <span class="text-[10px] text-sip-muted mt-0.5 block">Pilih salah satu bidang jika akun ini adalah Kepala Bidang (Kabid).</span>
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Kata Sandi Awal (Opsional)</label>
                <div class="relative">
                    <input type="password" id="tambahAdminPassword" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan untuk default: admin.123"
                        class="w-full h-10 pl-3 pr-10 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                    <button type="button" onclick="togglePasswordVisibility('tambahAdminPassword', this)" class="absolute inset-y-0 right-0 px-3 flex items-center text-sip-muted hover:text-sip-ink cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    </button>
                </div>
                <span class="text-[10px] text-sip-muted mt-0.5 block">Kosongkan untuk sandi default admin.123, atau isi minimal 8 karakter.</span>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalTambahAdmin')"
                    class="px-4 py-2 bg-sip-container text-sip-ink rounded-sip-12 font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
                <button type="submit"
                    class="px-4 py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm transition cursor-pointer">Daftarkan Admin</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 7: Review Laporan Kegiatan -->
<div id="modalReviewKegiatanModalId"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-2xl w-full p-6 shadow-sip-lg animate-in fade-in zoom-in-95 duration-150 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-sip-primary-soft text-sip-primary border border-sip-primary-border flex items-center justify-center font-bold text-xs">
                    LK
                </div>
                <h3 class="text-base font-bold text-sip-ink">Penilaian Laporan Kegiatan</h3>
            </div>
            <button type="button" onclick="closeModal('modalReviewKegiatanModalId')" class="p-1.5 rounded-sip-8 text-sip-muted hover:text-sip-ink hover:bg-sip-container transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <div class="space-y-3 text-xs">
            <div class="p-3 rounded-sip-12 bg-sip-container border border-sip-subtle space-y-2">
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Nama Pegawai:</span>
                    <strong id="modalReviewNama" class="text-sip-ink sm:text-right break-words">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Tanggal Pelaksanaan:</span>
                    <strong id="modalReviewTanggal" class="text-sip-ink tabular-nums sm:text-right">-</strong>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Nama Kegiatan:</span>
                    <strong id="modalReviewKegiatan" class="text-sip-ink sm:text-right break-words">-</strong>
                </div>
                <div>
                    <span class="text-sip-muted block mb-1">Uraian / Output Tugas:</span>
                    <div class="text-sip-secondary bg-sip-surface p-2.5 rounded-sip-8 border border-sip-subtle max-h-32 overflow-y-auto whitespace-pre-wrap break-words" id="modalReviewUraian">-</div>
                </div>
                <div id="modalReviewFotoContainer" class="hidden">
                    <span class="text-sip-muted block mb-1">Foto Dokumentasi Kegiatan:</span>
                    <img id="modalReviewFoto" src="" alt="Foto Laporan" class="w-full h-auto max-h-48 object-contain rounded-sip-12 border border-sip-subtle bg-sip-surface">
                </div>
                <div id="modalReviewSuratContainer" class="hidden">
                    <span class="text-sip-muted block mb-1">Surat Turun Lapangan:</span>
                    <div id="modalReviewSuratImageContainer">
                        <img id="modalReviewSurat" src="" alt="Surat Tugas" class="w-full h-auto max-h-48 object-contain rounded-sip-12 border border-sip-subtle bg-sip-surface">
                    </div>
                    <div id="modalReviewSuratPdfContainer" class="hidden p-3 rounded-sip-12 border border-sip-danger-border bg-sip-danger-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                        <div class="flex items-center space-x-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-sip-8 bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-sip-ink">Berkas Surat Tugas (PDF)</p>
                                <p class="text-[11px] text-sip-muted">Klik tombol untuk membaca dokumen</p>
                            </div>
                        </div>
                        <a id="modalReviewSuratPdfLink" href="#" target="_blank" class="w-full sm:w-auto px-3 py-2 sm:py-1.5 bg-sip-surface hover:bg-sip-container-secondary text-sip-ink border border-sip-subtle text-xs font-bold rounded-sip-8 shadow-sip-sm transition flex items-center justify-center space-x-1 cursor-pointer shrink-0">
                            <span>Buka PDF</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            <form id="formReviewKegiatan" method="POST" class="space-y-3 pt-2">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-sip-secondary mb-1">Nilai Kualitas (0-100) <span class="text-red-500">*</span></label>
                        <input type="number" min="0" max="100" name="nilai_kualitas" id="inputKualitas" oninput="updateKategoriGrade(this.value)" class="w-full h-10 px-3 text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition" placeholder="Contoh: 90">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-sip-secondary mb-1">Kategori Mutu Otomatis</label>
                        <div id="displayKategori" class="w-full h-10 px-3 flex items-center text-sm font-bold bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-muted">
                            -
                        </div>
                    </div>
                </div>
                <script>
                    function updateKategoriGrade(val) {
                        const el = document.getElementById('displayKategori');
                        if (!val || val === '') {
                            el.textContent = '-';
                            el.className = 'w-full h-10 px-3 flex items-center text-sm font-bold bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-muted';
                            return;
                        }
                        const v = parseFloat(val);
                        if (v >= 90) {
                            el.textContent = 'A (Sangat Baik)';
                            el.className = 'w-full h-10 px-3 flex items-center text-sm font-bold bg-sip-success-soft border border-sip-success-border rounded-sip-12 text-sip-success-text';
                        } else if (v >= 80) {
                            el.textContent = 'B (Baik)';
                            el.className = 'w-full h-10 px-3 flex items-center text-sm font-bold bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-sip-primary-hover';
                        } else if (v >= 70) {
                            el.textContent = 'C (Cukup)';
                            el.className = 'w-full h-10 px-3 flex items-center text-sm font-bold bg-sip-warning-soft border border-sip-warning-border rounded-sip-12 text-sip-warning-text';
                        } else {
                            el.textContent = 'D (Kurang)';
                            el.className = 'w-full h-10 px-3 flex items-center text-sm font-bold bg-sip-danger-soft border border-sip-danger-border rounded-sip-12 text-sip-danger-text';
                        }
                    }
                </script>
                <div>
                    <label class="block text-xs font-semibold text-sip-secondary mb-1">Catatan Kualitas</label>
                    <textarea rows="2" name="catatan_kualitas" id="inputCatatanKualitas" class="w-full p-2.5 text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition" placeholder="Catatan evaluasi mutu hasil kerja..."></textarea>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2 pt-3 border-t border-sip-subtle">
                    <button type="button" onclick="konfirmasiVerifikasiKegiatan('Ditolak')"
                        style="background-color: #FEF2F2; color: #B91C1C; border-color: rgba(254, 202, 202, 0.85);"
                        class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-12 font-bold transition cursor-pointer flex items-center justify-center space-x-1.5 text-xs sm:text-sm">
                        <span>Tolak &amp; Kembalikan</span>
                    </button>
                    <button type="button" onclick="konfirmasiVerifikasiKegiatan('Disetujui')"
                        class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white font-bold rounded-sip-12 transition shadow-sip-sm cursor-pointer text-xs sm:text-sm flex items-center justify-center space-x-1.5">
                        <svg class="w-4 h-4 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Setujui &amp; Simpan Nilai</span>
                    </button>
                    <input type="hidden" name="status_verifikasi" id="inputStatusVerifikasi" value="Disetujui">
                </div>
                <script>
                    function konfirmasiVerifikasiKegiatan(statusTarget) {
                        const form = document.getElementById('formReviewKegiatan');
                        const statusInput = document.getElementById('inputStatusVerifikasi');
                        const catatan = document.getElementById('inputCatatanKualitas');
                        const kualitas = document.getElementById('inputKualitas');
                        if (!form || !statusInput) return;

                        if (statusTarget === 'Ditolak') {
                            if (!catatan || !catatan.value.trim()) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Alasan Penolakan Wajib Diisi',
                                    text: 'Harap isi Catatan Kualitas / alasan penolakan terlebih dahulu!',
                                    confirmButtonColor: '#2962FF',
                                }).then(() => { if (catatan) catatan.focus(); });
                                return;
                            }
                            Swal.fire({
                                icon: 'warning',
                                title: 'Tolak Laporan Kegiatan?',
                                text: 'Laporan akan dikembalikan kepada pegawai dengan status Ditolak agar dapat diperbaiki.',
                                showCancelButton: true,
                                confirmButtonColor: '#DC2626',
                                cancelButtonColor: '#64748b',
                                confirmButtonText: 'Ya, Tolak & Kembalikan',
                                cancelButtonText: 'Batal',
                            }).then((res) => {
                                if (res.isConfirmed) {
                                    statusInput.value = 'Ditolak';
                                    form.submit();
                                }
                            });
                            return;
                        }

                        if (!kualitas || kualitas.value === '') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Nilai Kualitas Belum Diisi',
                                text: 'Harap isi Nilai Kualitas (0-100) terlebih dahulu!',
                                confirmButtonColor: '#2962FF',
                            }).then(() => { if (kualitas) kualitas.focus(); });
                            return;
                        }
                        statusInput.value = 'Disetujui';
                        form.submit();
                    }
                </script>
            </form>
        </div>
    </div>
</div>


<form id="formDeleteAdmin" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<!-- Modal 6.5: Edit Akun Administrator -->
<div id="modalEditAdmin" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-md w-full p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-sip-primary text-white flex items-center justify-center font-bold text-xs shadow-sip-sm">
                    AD
                </div>
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Edit Akun Administrator</h3>
                    <p class="text-[11px] text-sip-muted">Ubah data petugas personalia</p>
                </div>
            </div>
            <button onclick="closeModal('modalEditAdmin')"
                class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form id="formEditAdmin" method="POST" class="mt-4 space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Username Login <span class="text-red-500">*</span></label>
                <input type="text" id="edit_admin_username" name="username" placeholder="Contoh: admin_kepegawaian" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition tabular-nums">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nama Lengkap Administrator <span class="text-red-500">*</span></label>
                <input type="text" id="edit_admin_nama" name="nama" placeholder="Nama lengkap petugas..." required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Email Kedinasan <span class="text-red-500">*</span></label>
                <input type="email" id="edit_admin_email" name="email" placeholder="admin@disperindag.gorontalokota.go.id" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Status Akun <span class="text-red-500">*</span></label>
                <select id="edit_admin_status" name="status" required
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Peran Penugasan / Bidang</label>
                <select id="edit_admin_bidang" name="bidang"
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                    <option value="">Semua Bidang (Administrator Global / Kepegawaian)</option>
                    <option value="Perindustrian">Kepala Bidang Perindustrian</option>
                    <option value="Perdagangan">Kepala Bidang Perdagangan</option>
                    <option value="Sekretariat">Kepala Bidang Sekretariat</option>
                    <option value="Perlindungan Konsumen">Kepala Bidang Perlindungan Konsumen</option>
                </select>
                <span class="text-[10px] text-sip-muted mt-0.5 block">Pilih salah satu bidang jika akun ini adalah Kepala Bidang (Kabid).</span>
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Kata Sandi Baru (Opsional)</label>
                <div class="relative">
                    <input type="password" id="editAdminPassword" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah (min. 8 karakter)"
                        class="w-full h-10 pl-3 pr-10 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary outline-none transition">
                    <button type="button" onclick="togglePasswordVisibility('editAdminPassword', this)" class="absolute inset-y-0 right-0 px-3 flex items-center text-sip-muted hover:text-sip-ink cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    </button>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-2 pt-3 border-t border-sip-subtle">
                <div>
                    <button type="button" id="btnDeleteAdmin" onclick="konfirmasiHapusAdmin()"
                        class="w-full sm:w-auto px-4 py-2 bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border rounded-sip-12 font-bold hover:bg-red-100 transition cursor-pointer hidden">Hapus Akun</button>
                </div>
                <div class="flex flex-col-reverse sm:flex-row gap-2">
                    <button type="button" onclick="closeModal('modalEditAdmin')"
                        class="w-full sm:w-auto px-4 py-2 bg-sip-container text-sip-ink rounded-sip-12 font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
                    <button type="submit"
                        class="w-full sm:w-auto px-4 py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm transition cursor-pointer">Simpan Perubahan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal 6.6: Reset Kata Sandi Administrator / Kabid -->
<div id="modalResetSandiAdmin" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface border border-sip-subtle rounded-sip-16 sm:rounded-sip-20 max-w-sm w-full p-5 sm:p-6 shadow-sip-lg relative animate-in fade-in zoom-in-95 duration-150 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Reset Kata Sandi Admin</h3>
                    <p class="text-[11px] text-sip-muted">Atur ulang kata sandi ke default (admin.123)</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalResetSandiAdmin')" class="text-sip-muted hover:text-sip-ink hover:bg-sip-container p-1.5 rounded-sip-8 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="mt-4 text-xs text-sip-secondary space-y-3">
            <p>
                Apakah Anda yakin ingin mereset kata sandi akun administrator <strong id="resetAdminNama" class="text-sip-ink"></strong>?
            </p>
            <div class="p-3 bg-sip-warning-soft rounded-sip-12 border border-sip-warning-border flex items-start space-x-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sip-warning-text leading-relaxed">
                    Kata sandi akun Administrator / Kepala Bidang ini akan direset langsung menjadi default: <strong class="tabular-nums">admin.123</strong>.
                </p>
            </div>
        </div>

        <form id="formResetSandiAdmin" method="POST" class="mt-5 flex justify-end space-x-2 pt-3 border-t border-sip-subtle">
            @csrf
            <button type="button" onclick="closeModal('modalResetSandiAdmin')"
                class="px-4 py-2 bg-sip-container text-sip-ink rounded-sip-12 text-xs font-semibold hover:bg-sip-container-secondary transition cursor-pointer">Batal</button>
            <button type="submit"
                style="background-color: #d97706; color: #ffffff;"
                class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-sip-12 text-xs font-bold shadow-sip-sm cursor-pointer">Ya, Reset Sandi</button>
        </form>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.29 3.29m0 0a9.97 9.97 0 015.71-2.29c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>';
            btn.classList.add('text-sip-primary');
        } else {
            input.type = 'password';
            btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>';
            btn.classList.remove('text-sip-primary');
        }
    }

    function konfirmasiHapusAdmin() {
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Akun Administrator?',
            text: 'Tindakan ini akan menghapus akun administrator dari sistem secara permanen.',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus Akun',
            cancelButtonText: 'Batal',
        }).then((res) => {
            if (res.isConfirmed) {
                document.getElementById('formDeleteAdmin').submit();
            }
        });
    }

    function openEditAdminModal(id, username, nama, email, status, canDelete, bidang = '') {
        document.getElementById('formEditAdmin').action = `{{ url('admin/pengaturan-sistem/admin') }}/${id}`;
        document.getElementById('formDeleteAdmin').action = `{{ url('admin/pengaturan-sistem/admin') }}/${id}`;
        document.getElementById('edit_admin_username').value = username;
        document.getElementById('edit_admin_nama').value = nama;
        document.getElementById('edit_admin_email').value = email;
        document.getElementById('edit_admin_status').value = status.toLowerCase();
        if (document.getElementById('edit_admin_bidang')) {
            document.getElementById('edit_admin_bidang').value = bidang || '';
        }
        
        const deleteBtn = document.getElementById('btnDeleteAdmin');
        if (canDelete) {
            deleteBtn.classList.remove('hidden');
        } else {
            deleteBtn.classList.add('hidden');
        }
        
        openModal('modalEditAdmin');
    }

    function openResetAdminModal(id, nama) {
        document.getElementById('resetAdminNama').textContent = nama;
        document.getElementById('formResetSandiAdmin').action = `{{ url('admin/pengaturan-sistem/admin') }}/${id}/reset-password`;
        openModal('modalResetSandiAdmin');
    }
</script>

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
                <p><span class="font-bold text-sip-muted w-16 inline-block">Pegawai:</span> <span id="fotoModalNama"></span></p>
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
                <p><span class="font-bold text-sip-muted w-16 inline-block">Pegawai:</span> <span id="fotoLaporanModalNama"></span></p>
                <p><span class="font-bold text-sip-muted w-16 inline-block">Kegiatan:</span> <span id="fotoLaporanModalKegiatan"></span></p>
            </div>
        </div>
        <div class="mt-4 text-center">
            <button onclick="closeModal('modalFotoLaporan')" class="px-5 py-2 bg-sip-container text-sip-ink text-xs font-bold rounded-sip-12 hover:bg-sip-container-secondary transition w-full cursor-pointer">Tutup</button>
        </div>
    </div>
</div>
