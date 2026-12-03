<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'pegawai') {
                return redirect()->route('pegawai.dashboard');
            }
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi pengguna dengan rate limiting dan tanpa user/role enumeration.
     */
    public function login(Request $request): RedirectResponse|Response|JsonResponse
    {
        $validated = $request->validate([
            'username' => 'required|string|max:150',
            'password' => 'required|string',
            'role'     => 'nullable|string|in:admin,pegawai',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $username = trim($validated['username']);
        $password = $validated['password'];
        $selectedRole = $validated['role'] ?? null;
        $throttleKey = Str::transliterate(Str::lower($username) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 429);
            }

            return response()->view('auth.login', ['throttleError' => $message], 429);
        }

        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        $validPassword = $user && Hash::check($password, $user->password);
        $isActive = $user && $user->status === 'aktif';
        $roleMatches = !$selectedRole || ($user && $user->role === $selectedRole);

        // Pesan kegagalan seragam agar tidak membocorkan keberadaan akun, status, maupun peran akun
        if (!$validPassword || !$isActive || !$roleMatches) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'login' => 'Username atau kata sandi salah, atau akun tidak valid untuk portal ini.',
            ])->withInput($request->only('username', 'role'));
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        Auth::logoutOtherDevices($password);
        if ($request->hasSession()) {
            $guard = Auth::guard();
            $freshPasswordHash = Auth::user()?->getAuthPassword() ?? $user->getAuthPassword();
            if ($freshPasswordHash && method_exists($guard, 'hashPasswordForCookie')) {
                $request->session()->put(
                    'password_hash_' . Auth::getDefaultDriver(),
                    $guard->hashPasswordForCookie($freshPasswordHash)
                );
            }
            $request->session()->regenerate();
        }

        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('pegawai.dashboard'));
    }

    /**
     * Proses logout dan pembersihan sesi (POST + CSRF only).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Tampilkan formulir pengaturan kata sandi dari tautan token satu kali.
     */
    public function showPasswordSetupForm(Request $request, string $token): View|RedirectResponse
    {
        $email = (string) $request->query('email', '');
        if ($email === '' || $token === '') {
            return redirect()->route('login')->withErrors([
                'login' => 'Tautan pengaturan kata sandi tidak valid.',
            ]);
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    /**
     * Simpan kata sandi baru berdasarkan token satu kali yang valid dan belum kedaluwarsa.
     */
    public function completePasswordSetup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (!$record || !hash_equals((string) $record->token, hash('sha256', $validated['token']))) {
            return back()->withErrors(['token' => 'Token pengaturan kata sandi tidak valid atau sudah digunakan.']);
        }

        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return redirect()->route('login')->withErrors([
                'login' => 'Tautan pengaturan kata sandi telah kedaluwarsa (batas 60 menit). Minta Administrator mengirim ulang.',
            ]);
        }

        $user = User::where('email', $validated['email'])->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Akun pengguna tidak ditemukan.']);
        }

        if ($user->status !== 'aktif') {
            return redirect()->route('login')->withErrors([
                'login' => 'Akun pengguna berstatus non-aktif. Hubungi Administrator Kepegawaian.',
            ]);
        }

        $user->update([
            'password'       => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ]);

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diatur. Silakan login dengan kata sandi baru Anda.');
    }
}
