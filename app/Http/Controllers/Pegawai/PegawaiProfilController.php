<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Mail\AccountUpdated;
use App\Models\PengaturanKantor;
use App\Support\SecureFileHandler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PegawaiProfilController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $employee = $user->pegawai;
        $officeSettings = PengaturanKantor::getPengaturan();

        return view('pegawai.profil', compact('user', 'employee', 'officeSettings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $employee = $user->pegawai;

        $validated = $request->validate([
            'no_hp'    => 'nullable|string|max:20',
            'alamat'   => 'nullable|string|max:500',
            'foto'     => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'foto.image'         => 'File foto profil harus berupa gambar.',
            'foto.mimes'         => 'Format foto profil hanya JPG, PNG, atau WEBP.',
            'password.min'       => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $newAvatarPath = null;
        if ($request->hasFile('foto')) {
            $newAvatarPath = SecureFileHandler::storeUploadedFile($request->file('foto'), 'avatars', 'ava_' . $user->id);
        }

        $oldAvatarUser = $newAvatarPath ? $user->foto : null;

        if ($employee) {
            $empUpdates = [
                'no_hp'  => array_key_exists('no_hp', $validated) ? $validated['no_hp'] : $employee->no_hp,
                'alamat' => array_key_exists('alamat', $validated) ? $validated['alamat'] : $employee->alamat,
            ];
            if ($newAvatarPath) {
                $empUpdates['foto'] = $newAvatarPath;
            }
            $employee->update($empUpdates);
        }

        $userUpdates = [
            'no_hp' => array_key_exists('no_hp', $validated) ? $validated['no_hp'] : $user->no_hp,
        ];
        if ($newAvatarPath) {
            $userUpdates['foto'] = $newAvatarPath;
        }
        if (!empty($validated['password'])) {
            $userUpdates['password'] = Hash::make($validated['password']);
        }
        $user->update($userUpdates);

        if ($oldAvatarUser) {
            SecureFileHandler::deleteIfExists($oldAvatarUser);
        }

        if (!empty($validated['password'])) {
            try {
                $desc = 'Kata sandi akun Anda baru saja diperbarui melalui menu Profil.';
                Mail::to($user->email)->send(new AccountUpdated($user, $desc));
            } catch (\Exception $e) {
            }
        }

        return back()->with('success', 'Profil dan data diri berhasil diperbarui.');
    }
}
