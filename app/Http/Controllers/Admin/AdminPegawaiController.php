<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountCreated;
use App\Mail\AccountUpdated;
use App\Mail\PasswordReset;
use App\Models\Pegawai;
use App\Models\User;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pegawai::with(['user', 'riwayatJadwal.pengubah'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        $user = auth()->user();
        if ($user && $user->isKabid()) {
            $query->where('bidang', $user->bidang);
        } elseif ($request->filled('bidang') && in_array($request->bidang, Pegawai::BIDANG_RESMI, true)) {
            $query->where('bidang', $request->bidang);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $pegawaiList = $query->get();

        return view('admin.data-pegawai', [
            'employees'   => $pegawaiList,
            'pegawaiList' => $pegawaiList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nip'              => 'required|string|max:50|unique:pegawai,nip',
            'nama'             => 'required|string|max:255',
            'bidang'           => 'required|in:Perindustrian,Perdagangan,Sekretariat,Perlindungan Konsumen',
            'jabatan'          => 'required|string|max:255',
            'no_hp'            => 'nullable|string|max:20',
            'alamat'           => 'nullable|string',
            'email'            => 'required|email|unique:pengguna,email',
            'username'         => 'nullable|string|max:100|unique:pengguna,username',
            'password'         => 'nullable|string|min:8',
            'shift'            => 'nullable|in:Full Day,Pagi,Siang,Jumat',
            'hari_kerja'       => 'nullable|array|min:1',
            'hari_kerja.*'     => 'integer|between:1,7',
            'jadwal_harian'    => 'nullable|array',
            'tanggal_mulai'    => 'nullable|date',
            'alasan_perubahan' => 'nullable|string|max:500',
        ], [
            'nip.required'     => 'Nomor Induk Pegawai (NIP) wajib diisi.',
            'nip.unique'       => 'NIP tersebut sudah terdaftar di sistem.',
            'nama.required'    => 'Nama lengkap pegawai wajib diisi.',
            'bidang.required'  => 'Bidang kerja wajib dipilih.',
            'bidang.in'        => 'Bidang kerja harus salah satu dari 4 bidang resmi instansi.',
            'jabatan.required' => 'Jabatan pegawai wajib diisi.',
            'email.required'   => 'Email kedinasan wajib diisi.',
            'email.unique'     => 'Email sudah terdaftar untuk pengguna lain.',
            'username.unique'  => 'Username sudah digunakan, silakan pilih username lain.',
            'password.min'     => 'Password minimal 8 karakter.',
        ]);

        $actor = auth()->user();
        if ($actor && $actor->isKabid()) {
            $validated['bidang'] = $actor->bidang;
        }

        $dailyMap = JadwalKerjaService::normalizeJadwalHarian(
            $validated['jadwal_harian'] ?? null,
            $validated['shift'] ?? 'Full Day',
            $validated['hari_kerja'] ?? null
        );
        $hariKerja = JadwalKerjaService::extractHariKerjaFromDaily($dailyMap);
        if (empty($hariKerja)) {
            $dailyMap = JadwalKerjaService::normalizeJadwalHarian(null, $validated['shift'] ?? 'Full Day', JadwalKerjaService::DEFAULT_HARI_KERJA);
            $hariKerja = JadwalKerjaService::extractHariKerjaFromDaily($dailyMap);
        }
        $shift = JadwalKerjaService::extractPrimaryShiftFromDaily($dailyMap, $validated['shift'] ?? 'Full Day');
        $tanggalMulai = $validated['tanggal_mulai'] ?? Carbon::now('Asia/Makassar')->toDateString();

        [$pegawai, $user] = DB::transaction(function () use ($validated, $shift, $hariKerja, $dailyMap, $tanggalMulai, $actor) {
            $pegawai = Pegawai::create([
                'nip'             => $validated['nip'],
                'nama'            => $validated['nama'],
                'no_hp'           => $validated['no_hp'] ?? null,
                'jabatan'         => $validated['jabatan'],
                'bidang'          => $validated['bidang'],
                'alamat'          => $validated['alamat'] ?? null,
                'status'          => 'Aktif',
                'shift'           => $shift,
                'hari_kerja'      => $hariKerja,
                'jadwal_harian'   => $dailyMap,
                'siklus_sp_aktif' => 1,
            ]);

            JadwalKerjaService::assignDailySchedule(
                $pegawai,
                $dailyMap,
                $tanggalMulai,
                $actor,
                $validated['alasan_perubahan'] ?? 'Penetapan jadwal kerja awal'
            );

            $firstName = strtolower(preg_replace('/[^a-zA-Z]/', '', explode(' ', trim($validated['nama']))[0] ?? 'pegawai'));
            $firstName = $firstName !== '' ? $firstName : 'pegawai';

            $username = !empty($validated['username'])
                ? Str::slug($validated['username'], '_')
                : ($firstName . '.' . strtolower(Str::random(4)));

            $baseUsername = $username;
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . $counter;
                $counter++;
            }

            $rawPassword = !empty($validated['password'])
                ? $validated['password']
                : Str::random(32);

            $user = User::create([
                'pegawai_id' => $pegawai->id,
                'nama'       => $validated['nama'],
                'username'   => $username,
                'email'      => $validated['email'],
                'password'   => Hash::make($rawPassword),
                'peran'      => 'pegawai',
                'status'     => 'aktif',
            ]);

            return [$pegawai, $user];
        });

        try {
            $setupUrl = $this->issueOneTimeSetupToken($user);
            Mail::to($user->email)->send(new AccountCreated($user, $setupUrl));
        } catch (\Exception $e) {
        }

        return redirect()->route('admin.pegawai')->with(
            'success',
            "Pegawai baru {$pegawai->nama} (NIP: {$pegawai->nip}) berhasil ditambahkan! Tautan aktivasi kata sandi telah dikirim ke email kedinasan."
        );
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $pegawai = Pegawai::with('user')->findOrFail($id);
        $actor = auth()->user();
        if ($actor && $actor->isKabid() && $pegawai->bidang !== $actor->bidang) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pegawai di luar bidang Anda.');
        }

        $validated = $request->validate([
            'nip'              => 'required|string|max:50|unique:pegawai,nip,' . $id,
            'nama'             => 'required|string|max:255',
            'bidang'           => 'required|in:Perindustrian,Perdagangan,Sekretariat,Perlindungan Konsumen',
            'jabatan'          => 'required|string|max:255',
            'no_hp'            => 'nullable|string|max:20',
            'alamat'           => 'nullable|string',
            'status'           => 'required|in:Aktif,Cuti',
            'akun_status'      => 'nullable|in:aktif,nonaktif',
            'email'            => 'required|email|unique:pengguna,email,' . ($pegawai->user ? $pegawai->user->id : 'NULL'),
            'shift'            => 'nullable|in:Full Day,Pagi,Siang,Jumat',
            'hari_kerja'       => 'nullable|array|min:1',
            'hari_kerja.*'     => 'integer|between:1,7',
            'tanggal_mulai'    => 'nullable|date',
            'alasan_perubahan' => 'nullable|string|max:500',
        ], [
            'nip.required'     => 'Nomor Induk Pegawai (NIP) wajib diisi.',
            'nip.unique'       => 'NIP tersebut sudah terdaftar di sistem.',
            'nama.required'    => 'Nama lengkap pegawai wajib diisi.',
            'bidang.required'  => 'Bidang kerja wajib dipilih.',
            'bidang.in'        => 'Bidang kerja harus salah satu dari 4 bidang resmi instansi.',
            'jabatan.required' => 'Jabatan pegawai wajib diisi.',
            'email.required'   => 'Email kedinasan wajib diisi.',
            'email.unique'     => 'Email sudah terdaftar untuk pengguna lain.',
        ]);

        if ($actor && $actor->isKabid()) {
            $validated['bidang'] = $actor->bidang;
        }

        DB::transaction(function () use ($pegawai, $validated, $actor, $request) {
            $pegawaiUpdate = [
                'nip'     => $validated['nip'],
                'nama'    => $validated['nama'],
                'jabatan' => $validated['jabatan'],
                'bidang'  => $validated['bidang'],
                'status'  => $validated['status'],
            ];
            if ($request->exists('no_hp')) {
                $pegawaiUpdate['no_hp'] = $validated['no_hp'] ?? null;
            }
            if ($request->exists('alamat')) {
                $pegawaiUpdate['alamat'] = $validated['alamat'] ?? null;
            }
            $pegawai->update($pegawaiUpdate);

            if ($request->filled('shift') || $request->has('hari_kerja')) {
                $newShift = $validated['shift'] ?? ($pegawai->shift ?? 'Full Day');
                $newHariKerja = $request->has('hari_kerja')
                    ? JadwalKerjaService::normalizeHariKerja($validated['hari_kerja'])
                    : JadwalKerjaService::normalizeHariKerja($pegawai->hari_kerja);

                $currentShift = $pegawai->shift ?? 'Full Day';
                $currentHari = JadwalKerjaService::normalizeHariKerja($pegawai->hari_kerja);

                if ($newShift !== $currentShift || $newHariKerja !== $currentHari || $request->filled('tanggal_mulai')) {
                    JadwalKerjaService::assignSchedule(
                        $pegawai,
                        $newShift,
                        $newHariKerja,
                        $validated['tanggal_mulai'] ?? Carbon::now('Asia/Makassar')->toDateString(),
                        $actor,
                        $validated['alasan_perubahan'] ?? 'Pembaruan data jadwal pegawai'
                    );
                }
            }

            if ($pegawai->user) {
                $oldEmail = $pegawai->user->email;
                $oldStatus = $pegawai->user->status;
                $newAccountStatus = $validated['akun_status'] ?? $oldStatus ?? 'aktif';

                $pegawai->user->update([
                    'nama'   => $validated['nama'],
                    'email'  => $validated['email'],
                    'status' => $newAccountStatus,
                ]);

                if ($oldEmail !== $validated['email'] || $oldStatus !== $newAccountStatus) {
                    try {
                        $desc = 'Profil akun Anda (Email/Status Akun) telah diperbarui oleh Administrator.';
                        Mail::to($validated['email'])->send(new AccountUpdated($pegawai->user, $desc));
                    } catch (\Exception $e) {
                    }
                }
            }
        });

        return redirect()->route('admin.pegawai')->with('success', "Data pegawai {$pegawai->nama} berhasil diperbarui.");
    }

    /**
     * Tetapkan atau ubah jadwal kerja pegawai per hari (Senin-Minggu) + Tanggal Mulai Berlaku
     * beserta riwayat perubahannya tanpa mengubah data presensi historis.
     */
    public function updateSchedule(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $pegawai = Pegawai::findOrFail($id);
        $actor = auth()->user();

        if ($actor && $actor->isKabid() && $pegawai->bidang !== $actor->bidang) {
            abort(403, 'Kepala Bidang hanya dapat mengatur jadwal pegawai di bidangnya sendiri.');
        }

        $hasDailyMap = $request->has('jadwal_harian') && is_array($request->input('jadwal_harian'));

        $validated = $request->validate([
            'jadwal_harian'    => $hasDailyMap ? 'required|array' : 'nullable|array',
            'shift'            => $hasDailyMap ? 'nullable|in:Full Day,Pagi,Siang,Jumat' : 'required|in:Full Day,Pagi,Siang,Jumat',
            'hari_kerja'       => $hasDailyMap ? 'nullable|array' : 'required|array|min:1',
            'hari_kerja.*'     => 'integer|between:1,7',
            'tanggal_mulai'    => 'required|date',
            'alasan_perubahan' => 'nullable|string|max:500',
        ], [
            'shift.required'         => 'Jenis shift kerja wajib dipilih.',
            'shift.in'               => 'Shift harus Full Day, Pagi, Siang, atau Jumat.',
            'hari_kerja.required'    => 'Minimal satu hari kerja wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai berlakunya jadwal wajib diisi.',
        ]);

        if ($hasDailyMap) {
            $normalizedDaily = JadwalKerjaService::normalizeJadwalHarian(
                $validated['jadwal_harian'],
                $pegawai->shift ?? 'Full Day',
                $pegawai->hari_kerja
            );

            if (empty(JadwalKerjaService::extractHariKerjaFromDaily($normalizedDaily))) {
                $msg = 'Minimal satu hari kerja dalam seminggu wajib dijadwalkan.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            $history = JadwalKerjaService::assignDailySchedule(
                $pegawai,
                $normalizedDaily,
                $validated['tanggal_mulai'],
                $actor,
                $validated['alasan_perubahan'] ?? 'Penyesuaian jadwal kerja harian'
            );
        } else {
            $history = JadwalKerjaService::assignSchedule(
                $pegawai,
                $validated['shift'],
                $validated['hari_kerja'],
                $validated['tanggal_mulai'],
                $actor,
                $validated['alasan_perubahan'] ?? 'Penyesuaian jadwal kerja'
            );
        }

        $summaryLabel = JadwalKerjaService::formatDailyScheduleSummary($history->jadwal_harian ?? []);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Jadwal kerja {$pegawai->nama} berhasil diperbarui mulai {$history->tanggal_mulai->format('Y-m-d')}.",
                'data'    => $history,
            ]);
        }

        return redirect()->route('admin.pegawai')->with(
            'success',
            "Jadwal kerja {$pegawai->nama} ({$summaryLabel}) mulai {$history->tanggal_mulai->format('d/m/Y')} berhasil disimpan beserta riwayatnya."
        );
    }

    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $pegawai = Pegawai::with('user')->findOrFail($id);
        $actor = auth()->user();
        if ($actor && $actor->isKabid() && $pegawai->bidang !== $actor->bidang) {
            abort(403, 'Anda tidak memiliki hak akses untuk mereset kata sandi pegawai di luar bidang Anda.');
        }

        if (!$pegawai->user) {
            return redirect()->back()->with('error', 'Akun login untuk pegawai ini tidak ditemukan.');
        }

        // Nonaktifkan kredensial lama dan terbitkan token reset satu kali yang aman
        $pegawai->user->update([
            'password'       => Hash::make(Str::random(32)),
            'remember_token' => Str::random(60),
        ]);

        $resetUrl = $this->issueOneTimeSetupToken($pegawai->user);

        try {
            Mail::to($pegawai->user->email)->send(new PasswordReset($pegawai->user, $resetUrl));
        } catch (\Exception $e) {
        }

        return redirect()->route('admin.pegawai')->with(
            'success',
            "Kata sandi lama untuk {$pegawai->nama} telah dinonaktifkan. Tautan atur ulang satu kali telah dikirim ke {$pegawai->user->email}."
        );
    }

    public function destroy(int $id): RedirectResponse
    {
        $actor = auth()->user();
        if ($actor && $actor->isKabid()) {
            return redirect()->back()->with('error', 'Kepala Bidang tidak memiliki wewenang untuk menghapus data pegawai.');
        }

        $pegawai = Pegawai::findOrFail($id);
        $nama = $pegawai->nama;
        $pegawai->delete();

        return redirect()->route('admin.pegawai')->with('success', "Data pegawai {$nama} berhasil dihapus dari sistem.");
    }

    private function issueOneTimeSetupToken(User $user): string
    {
        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('password_reset_tokens')->insert([
            'email'      => $user->email,
            'token'      => hash('sha256', $plainToken),
            'created_at' => now(),
        ]);

        return route('password.setup.form', [
            'token' => $plainToken,
            'email' => $user->email,
        ]);
    }
}
