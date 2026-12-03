<?php

namespace App\Http\Controllers;

use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Support\SecureFileHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    private const ALLOWED_FOLDERS = [
        'absensi',
        'kegiatan',
        'surat_tugas',
        'dokumen_izin',
        'surat_peringatan',
        'avatars',
        'admin-photos',
    ];

    public function show(Request $request, string $path): BinaryFileResponse
    {
        $normalized = SecureFileHandler::normalizeRelativePath($path);
        if (!$normalized) {
            abort(404, 'File tidak ditemukan.');
        }

        $folder = explode('/', $normalized)[0] ?? '';
        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
            abort(404, 'Direktori file tidak valid.');
        }

        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        $targetPegawai = null;
        $isSelfAvatar = false;
        $isAdminPhoto = false;

        switch ($folder) {
            case 'absensi':
                $record = Presensi::with('pegawai')
                    ->where('foto_masuk', $normalized)
                    ->orWhere('foto_pulang', $normalized)
                    ->orWhere('foto_masuk', 'storage/' . $normalized)
                    ->orWhere('foto_pulang', 'storage/' . $normalized)
                    ->first();
                $targetPegawai = $record?->pegawai;
                break;

            case 'kegiatan':
            case 'surat_tugas':
                $record = LaporanKegiatan::with('pegawai')
                    ->where('foto', $normalized)
                    ->orWhere('surat_tugas', $normalized)
                    ->orWhere('foto', 'storage/' . $normalized)
                    ->orWhere('surat_tugas', 'storage/' . $normalized)
                    ->first();
                $targetPegawai = $record?->pegawai;
                break;

            case 'dokumen_izin':
                $record = PengajuanIzin::with('pegawai')
                    ->where('dokumen', $normalized)
                    ->orWhere('dokumen', 'storage/' . $normalized)
                    ->first();
                $targetPegawai = $record?->pegawai;
                break;

            case 'surat_peringatan':
                $record = SuratPeringatan::with('pegawai')
                    ->where('dokumen', $normalized)
                    ->orWhere('dokumen', 'storage/' . $normalized)
                    ->first();
                $targetPegawai = $record?->pegawai;
                break;

            case 'avatars':
            case 'admin-photos':
                $ownerUser = User::with('pegawai')
                    ->where('foto', $normalized)
                    ->orWhere('foto', 'storage/' . $normalized)
                    ->first();
                if ($ownerUser) {
                    $isSelfAvatar = ($ownerUser->id === $user->id);
                    $isAdminPhoto = ($folder === 'admin-photos');
                    $targetPegawai = $ownerUser->pegawai;
                } else {
                    $targetPegawai = Pegawai::where('foto', $normalized)
                        ->orWhere('foto', 'storage/' . $normalized)
                        ->first();
                }
                break;
        }

        if (!$targetPegawai && !$isSelfAvatar && !$isAdminPhoto) {
            // Cegah akses ke file acak yang tidak terikat pada entitas mana pun (kecuali Admin Global/Super Admin? Tetap tolak 404 agar konsisten aman)
            abort(404, 'Rekaman file tidak ditemukan.');
        }

        // Validasi otorisasi kepemilikan / bidang
        if (!$this->isAuthorizedToView($user, $targetPegawai, $isSelfAvatar)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen ini.');
        }

        $fileData = SecureFileHandler::resolveReadableFile($normalized);
        if (!$fileData) {
            abort(404, 'File fisik tidak ditemukan di penyimpanan.');
        }

        return response()->file($fileData['absolute_path'], [
            'Content-Type'           => $fileData['mime_type'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store, max-age=0',
        ]);
    }

    private function isAuthorizedToView(User $user, ?Pegawai $targetPegawai, bool $isSelfAvatar): bool
    {
        if ($user->peran === 'admin' && empty($user->bidang)) {
            return true;
        }

        if ($user->isKabid()) {
            if ($isSelfAvatar) {
                return true;
            }
            return $targetPegawai && $targetPegawai->bidang === $user->bidang;
        }

        if ($isSelfAvatar) {
            return true;
        }

        return $targetPegawai && (int) $targetPegawai->id === (int) $user->pegawai_id;
    }
}
