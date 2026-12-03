<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Models\PengaturanKantor;
use App\Models\User;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPengaturanController extends Controller
{
    private const VALID_TABS = ['identitas', 'shift', 'lokasi', 'ikp-sp', 'admin', 'libur'];

    public function index(Request $request): View
    {
        $user = auth()->user();
        if ($user && $user->isKabid()) {
            abort(403, 'Kepala Bidang tidak memiliki wewenang untuk mengakses pengaturan sistem.');
        }

        $pengaturan = PengaturanKantor::getPengaturan();
        $adminUsers = User::where('peran', 'admin')->latest()->get();
        $hariLiburList = HariLibur::orderByDesc('tanggal')->limit(50)->get();
        $requestedTab = (string) $request->get('tab', 'identitas');
        $activeTab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'identitas';

        return view('admin.pengaturan-sistem', [
            'officeSettings' => $pengaturan,
            'pengaturan'     => $pengaturan,
            'adminUsers'     => $adminUsers,
            'hariLiburList'  => $hariLiburList,
            'activeTab'      => $activeTab,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Kepala Bidang tidak memiliki wewenang untuk memperbarui konfigurasi sistem kantor.');
        }

        $timeRegex = 'regex:/^\d{2}:\d{2}(:\d{2})?$/';

        $validated = $request->validate([
            'nama_skpd'                => 'sometimes|required|string|max:255',
            'nama_instansi'            => 'sometimes|required|string|max:255',
            'alamat_kantor'            => 'nullable|string|max:500',
            'telepon_kantor'           => 'nullable|string|max:50',
            'titik_koordinat'          => [
                'sometimes',
                'required',
                'string',
                'regex:/^-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?$/',
                function ($attribute, $value, $fail) {
                    $parts = array_map('trim', explode(',', (string) $value));
                    $lat = (float) ($parts[0] ?? 999);
                    $lng = (float) ($parts[1] ?? 999);
                    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                        $fail('Koordinat GPS harus berada dalam rentang Latitude (-90..90) dan Longitude (-180..180).');
                    }
                },
            ],
            'radius_absensi_meter'     => 'sometimes|required|integer|min:10|max:5000',
            'jam_masuk'                => ['sometimes', 'required', $timeRegex],
            'batas_terlambat'          => ['sometimes', 'required', $timeRegex],
            'batas_akhir_masuk'        => ['sometimes', 'required', $timeRegex],
            'jam_pulang'               => ['sometimes', 'required', $timeRegex],
            'batas_akhir_pulang'       => ['sometimes', 'required', $timeRegex],
            'jam_pulang_jumat'         => ['sometimes', 'nullable', $timeRegex],
            'jam_masuk_pagi'           => ['sometimes', 'required', $timeRegex],
            'jam_pulang_pagi'          => ['sometimes', 'required', $timeRegex],
            'batas_terlambat_pagi'     => ['sometimes', 'required', $timeRegex],
            'batas_akhir_pulang_pagi'  => ['sometimes', 'required', $timeRegex],
            'jam_masuk_siang'          => ['sometimes', 'required', $timeRegex],
            'jam_pulang_siang'         => ['sometimes', 'required', $timeRegex],
            'batas_terlambat_siang'    => ['sometimes', 'required', $timeRegex],
            'batas_akhir_pulang_siang' => ['sometimes', 'required', $timeRegex],
            'jam_masuk_jumat'          => ['sometimes', 'nullable', $timeRegex],
            'batas_terlambat_jumat'    => ['sometimes', 'nullable', $timeRegex],
            'batas_akhir_pulang_jumat' => ['sometimes', 'nullable', $timeRegex],
            'jam_mengaji_mulai'        => ['sometimes', 'nullable', $timeRegex],
            'jam_mengaji_selesai'      => ['sometimes', 'nullable', $timeRegex],
            'bobot_kehadiran'          => 'sometimes|required|numeric|min:0|max:100',
            'bobot_produktivitas'      => 'sometimes|required|numeric|min:0|max:100',
            'bobot_kualitas'           => 'sometimes|required|numeric|min:0|max:100',
            'ambang_sp1'               => 'sometimes|required|integer|min:1|max:30',
            'ambang_sp2'               => 'sometimes|required|integer|min:1|max:60',
            'ambang_sp3'               => 'sometimes|required|integer|min:1|max:90',
            'pola_nomor_sp'            => 'nullable|string|max:150',
            'template_sp'              => 'nullable|string|max:2000',
            'nama_kepala_dinas'        => 'nullable|string|max:255',
            'nip_kepala_dinas'         => 'nullable|string|max:100',
            'jabatan_kepala_dinas'     => 'nullable|string|max:255',
            'pangkat_kepala_dinas'     => 'nullable|string|max:255',
            'kode_pos'                 => 'nullable|string|max:20',
            'email_kantor'             => 'nullable|email|max:150',
            'tembusan_sp'              => 'nullable|string|max:1000',
        ]);

        $pengaturan = PengaturanKantor::getPengaturan();

        if ($request->hasAny(['bobot_kehadiran', 'bobot_produktivitas', 'bobot_kualitas'])) {
            $bKeh = floatval($validated['bobot_kehadiran'] ?? $pengaturan->bobot_kehadiran);
            $bProd = floatval($validated['bobot_produktivitas'] ?? $pengaturan->bobot_produktivitas);
            $bKual = floatval($validated['bobot_kualitas'] ?? $pengaturan->bobot_kualitas);
            $totalBobot = $bKeh + $bProd + $bKual;

            if (abs($totalBobot - 100.0) > 0.01) {
                return back()->withInput()->with('error', "Total akumulasi bobot IKP harus tepat 100%. Saat ini totalnya: {$totalBobot}%.");
            }
        }

        if ($request->hasAny(['ambang_sp1', 'ambang_sp2', 'ambang_sp3'])) {
            $sp1 = (int) ($validated['ambang_sp1'] ?? $pengaturan->ambang_sp1);
            $sp2 = (int) ($validated['ambang_sp2'] ?? $pengaturan->ambang_sp2);
            $sp3 = (int) ($validated['ambang_sp3'] ?? $pengaturan->ambang_sp3);
            if ($sp1 >= $sp2 || $sp2 >= $sp3) {
                return back()->withInput()->with('error', 'Ambang SP harus berurutan naik (SP-1 < SP-2 < SP-3).');
            }
        }

        $jumatFields = [
            'jam_masuk_jumat',
            'batas_terlambat_jumat',
            'jam_pulang_jumat',
            'batas_akhir_pulang_jumat',
        ];
        $hasJumatInput = $request->boolean('shift_jumat_form') || $request->hasAny([
            'jam_masuk_jumat',
            'batas_terlambat_jumat',
            'batas_akhir_pulang_jumat',
        ]);

        if ($hasJumatInput) {
            $filledJumatCount = 0;
            foreach ($jumatFields as $jf) {
                if (trim((string) ($validated[$jf] ?? '')) !== '') {
                    $filledJumatCount++;
                }
            }

            if ($filledJumatCount > 0 && $filledJumatCount < count($jumatFields)) {
                return back()->withInput()->with('error', 'Seluruh kolom jam Shift Jumat (Jam Masuk, Jam Pulang, Batas Keterlambatan, dan Batas Akhir Pulang) wajib diisi lengkap.');
            }

            if ($filledJumatCount === 0 && $request->boolean('shift_jumat_form')) {
                foreach ($jumatFields as $jf) {
                    $validated[$jf] = null;
                }
            }
        }

        // Validasi logika urutan waktu saat field jam shift dikirim bersamaan
        $timePairs = [
            ['jam_masuk', 'batas_terlambat', 'Jam masuk tidak boleh melebihi batas terlambat Full Day.', false],
            ['batas_terlambat', 'batas_akhir_masuk', 'Batas terlambat Full Day tidak boleh melebihi batas akhir masuk.', false],
            ['jam_masuk', 'jam_pulang', 'Jam masuk Full Day harus lebih awal daripada jam pulang.', true],
            ['jam_pulang', 'batas_akhir_pulang', 'Jam pulang Full Day tidak boleh melebihi batas akhir pulang.', false],
            ['jam_masuk_pagi', 'batas_terlambat_pagi', 'Jam masuk Shift Pagi tidak boleh melebihi batas terlambatnya.', false],
            ['batas_terlambat_pagi', 'jam_pulang_pagi', 'Batas terlambat Shift Pagi harus lebih awal dari jam pulang pagi.', true],
            ['jam_pulang_pagi', 'batas_akhir_pulang_pagi', 'Jam pulang Shift Pagi tidak boleh melebihi batas akhir pulangnya.', false],
            ['jam_masuk_siang', 'batas_terlambat_siang', 'Jam masuk Shift Siang tidak boleh melebihi batas terlambatnya.', false],
            ['batas_terlambat_siang', 'jam_pulang_siang', 'Batas terlambat Shift Siang harus lebih awal dari jam pulang siang.', true],
            ['jam_pulang_siang', 'batas_akhir_pulang_siang', 'Jam pulang Shift Siang tidak boleh melebihi batas akhir pulangnya.', false],
            ['jam_masuk_jumat', 'batas_terlambat_jumat', 'Jam masuk Shift Jumat tidak boleh melebihi batas terlambatnya.', false],
            ['batas_terlambat_jumat', 'jam_pulang_jumat', 'Batas terlambat Shift Jumat harus lebih awal dari jam pulangnya.', true],
            ['jam_masuk_jumat', 'jam_pulang_jumat', 'Jam masuk Shift Jumat harus lebih awal daripada jam pulangnya.', true],
            ['jam_pulang_jumat', 'batas_akhir_pulang_jumat', 'Jam pulang Shift Jumat tidak boleh melebihi batas akhir pulangnya.', false],
            ['jam_mengaji_mulai', 'jam_mengaji_selesai', 'Jam mulai Mengaji Jumat harus lebih awal daripada jam selesainya.', false],
        ];

        foreach ($timePairs as [$startKey, $endKey, $errMsg, $strictLess]) {
            if ($request->filled($startKey) || $request->filled($endKey)) {
                $raw1 = trim((string) (array_key_exists($startKey, $validated) ? ($validated[$startKey] ?? '') : ($pengaturan->{$startKey} ?? '')));
                $raw2 = trim((string) (array_key_exists($endKey, $validated) ? ($validated[$endKey] ?? '') : ($pengaturan->{$endKey} ?? '')));
                if ($raw1 === '' || $raw2 === '') {
                    continue;
                }
                $t1 = strtotime($raw1);
                $t2 = strtotime($raw2);
                if ($t1 !== false && $t2 !== false && ($strictLess ? $t1 >= $t2 : $t1 > $t2)) {
                    return back()->withInput()->with('error', $errMsg);
                }
            }
        }

        $pengaturan->fill($validated);

        if ($request->boolean('shift_jumat_form')) {
            $pengaturan->is_wfh_jumat = false;
        } elseif ($request->has('is_wfh_jumat_present') || $request->has('is_wfh_jumat')) {
            $pengaturan->is_wfh_jumat = $request->boolean('is_wfh_jumat');
        }

        $pengaturan->save();

        $activeTab = (string) $request->input('active_tab', '');
        if (in_array($activeTab, self::VALID_TABS, true)) {
            return redirect()->route('admin.pengaturan-sistem', ['tab' => $activeTab])
                ->with('success', 'Konfigurasi parameter sistem Disperindag berhasil diperbarui!');
        }

        return back()->with('success', 'Konfigurasi parameter sistem Disperindag berhasil diperbarui!');
    }

    public function storeHoliday(Request $request, HolidayService $holidayService): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Hanya Administrator Global yang dapat mengelola daftar hari libur.');
        }

        $validated = $request->validate([
            'tanggal'    => 'required|date',
            'nama_libur' => 'required|string|max:255',
        ]);

        $tanggal = Carbon::parse($validated['tanggal'], 'Asia/Makassar');
        HariLibur::updateOrCreate(
            ['tanggal' => $tanggal->toDateString()],
            [
                'nama_libur' => trim($validated['nama_libur']),
                'sumber'     => 'manual',
                'is_aktif'   => true,
            ]
        );
        $holidayService->clearCache((int) $tanggal->year);

        return redirect()->route('admin.pengaturan-sistem', ['tab' => 'libur'])
            ->with('success', "Hari libur '{$validated['nama_libur']}' pada {$tanggal->format('d/m/Y')} berhasil disimpan.");
    }

    public function destroyHoliday(int $id, HolidayService $holidayService): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Hanya Administrator Global yang dapat menghapus hari libur.');
        }

        $holiday = HariLibur::findOrFail($id);
        $year = (int) Carbon::parse($holiday->tanggal)->year;
        $holiday->delete();
        $holidayService->clearCache($year);

        return redirect()->route('admin.pengaturan-sistem', ['tab' => 'libur'])
            ->with('success', 'Data hari libur berhasil dihapus.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Anda tidak memiliki wewenang untuk menambahkan akun administrator baru.');
        }

        $validated = $request->validate([
            'nama'     => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:pengguna,username',
            'email'    => 'required|email|unique:pengguna,email',
            'password' => 'nullable|string|min:8',
            'bidang'   => 'nullable|string|in:Perindustrian,Perdagangan,Sekretariat,Perlindungan Konsumen',
        ], [
            'nama.required'     => 'Nama lengkap administrator wajib diisi.',
            'username.required' => 'Username login administrator wajib diisi.',
            'username.unique'   => 'Username ini sudah terdaftar di sistem.',
            'email.required'    => 'Email kedinasan wajib diisi.',
            'email.unique'      => 'Email sudah terdaftar untuk pengguna lain.',
            'password.min'      => 'Kata sandi minimal 8 karakter.',
            'bidang.in'         => 'Bidang harus salah satu dari 4 bidang resmi instansi atau dikosongkan untuk Administrator Global.',
        ]);

        $rawPassword = !empty($validated['password']) ? $validated['password'] : 'admin.123';

        User::create([
            'nama'     => $validated['nama'],
            'username' => $validated['username'],
            'email'    => $validated['email'],
            'password' => Hash::make($rawPassword),
            'peran'    => 'admin',
            'bidang'   => !empty($validated['bidang']) ? $validated['bidang'] : null,
            'status'   => 'aktif',
        ]);

        $roleText = !empty($validated['bidang']) ? "Kepala Bidang {$validated['bidang']}" : 'Administrator Global';
        $infoSandi = !empty($validated['password']) ? '' : ' (Kata sandi default: admin.123)';

        return redirect()->route('admin.pengaturan-sistem', ['tab' => 'admin'])
            ->with('success', "Akun {$roleText} '{$validated['nama']}' berhasil ditambahkan ke sistem.{$infoSandi}");
    }

    public function updateAdmin(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengubah akun administrator.');
        }

        $admin = User::where('peran', 'admin')->findOrFail($id);
        if ($admin->isSuperAdmin() && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Administrator Utama (Super Admin) yang dapat mengubah akun Super Administrator.');
        }

        if (!$user->isSuperAdmin() && empty($admin->bidang) && $admin->id !== $user->id) {
            abort(403, 'Hanya Super Administrator yang dapat mengubah akun Administrator Global lain.');
        }

        $validated = $request->validate([
            'nama'     => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:pengguna,username,' . $id,
            'email'    => 'required|email|unique:pengguna,email,' . $id,
            'password' => 'nullable|string|min:8',
            'bidang'   => 'nullable|string|in:Perindustrian,Perdagangan,Sekretariat,Perlindungan Konsumen',
            'status'   => 'required|in:aktif,nonaktif',
        ]);

        $newBidang = !empty($validated['bidang']) ? $validated['bidang'] : null;
        if (!$user->isSuperAdmin() && $newBidang !== $admin->bidang) {
            abort(403, 'Hanya Super Administrator yang dapat mengubah peran atau lingkup bidang akun Administrator.');
        }

        if ($user->id === $admin->id && $validated['status'] !== 'aktif') {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $admin->nama = $validated['nama'];
        $admin->username = $validated['username'];
        $admin->email = $validated['email'];
        $admin->bidang = $newBidang;
        $admin->status = $validated['status'];

        if (!empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return redirect()->route('admin.pengaturan-sistem', ['tab' => 'admin'])
            ->with('success', "Akun Administrator '{$admin->nama}' berhasil diperbarui.");
    }

    public function destroyAdmin(int $id): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            return back()->withErrors(['error' => 'Hanya Administrator Utama (Super Admin) yang berhak menghapus akun admin lain.']);
        }

        $admin = User::where('peran', 'admin')->findOrFail($id);
        if ($admin->isSuperAdmin() && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Administrator Utama (Super Admin) yang dapat mengubah akun Super Administrator.');
        }

        if ($user->id === $admin->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $nama = $admin->nama;
        $admin->delete();

        return redirect()->route('admin.pengaturan-sistem', ['tab' => 'admin'])
            ->with('success', "Akun Administrator '{$nama}' berhasil dihapus.");
    }

    public function resetAdminPassword(int $id): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Anda tidak memiliki wewenang untuk mereset kata sandi akun administrator.');
        }

        $admin = User::where('peran', 'admin')->findOrFail($id);
        if ($admin->isSuperAdmin() && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Administrator Utama (Super Admin) yang dapat mereset kata sandi Super Administrator.');
        }

        if (!$user->isSuperAdmin() && empty($admin->bidang) && $admin->id !== $user->id) {
            abort(403, 'Hanya Super Administrator yang dapat mereset kata sandi Administrator Global lain.');
        }

        $defaultPassword = 'admin.123';
        $admin->password = Hash::make($defaultPassword);
        $admin->setRememberToken(Str::random(60));
        $admin->save();

        DB::table('password_reset_tokens')->where('email', $admin->email)->delete();

        return redirect()->route('admin.pengaturan-sistem', ['tab' => 'admin'])
            ->with('success', "Kata sandi untuk '{$admin->nama}' berhasil direset menjadi: {$defaultPassword}");
    }
}
