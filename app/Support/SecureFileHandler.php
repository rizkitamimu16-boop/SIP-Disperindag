<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SecureFileHandler
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/jpg'  => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validasi dan simpan gambar Base64 secara aman ke disk private.
     *
     * @throws \InvalidArgumentException
     */
    public static function storeBase64Image(
        string $base64Input,
        string $directory,
        string $prefix = 'img',
        int $maxBytes = 5242880
    ): string {
        $trimmed = trim($base64Input);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Data foto wajib diisi.');
        }

        $declaredMime = null;
        if (str_starts_with($trimmed, 'data:')) {
            if (!preg_match('/^data:(image\/(?:jpeg|jpg|png|webp));base64,(.+)$/is', $trimmed, $matches)) {
                throw new \InvalidArgumentException('Format file gambar tidak diizinkan. Hanya JPG, PNG, atau WEBP.');
            }
            $declaredMime = strtolower($matches[1]);
            $payload = $matches[2];
        } else {
            $payload = $trimmed;
        }

        // Hapus whitespace sebelum strict base64 decode
        $payload = preg_replace('/\s+/', '', $payload ?? '');
        $binary = base64_decode($payload, true);

        if ($binary === false || strlen($binary) === 0) {
            throw new \InvalidArgumentException('Data gambar base64 tidak valid atau korup.');
        }

        if (strlen($binary) > $maxBytes) {
            throw new \InvalidArgumentException('Ukuran foto melebihi batas maksimum 5 MB.');
        }

        // Verifikasi magic bytes menggunakan finfo & getimagesizefromstring
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->buffer($binary));
        $imageInfo = @getimagesizefromstring($binary);

        if (!$imageInfo || empty($imageInfo['mime'])) {
            throw new \InvalidArgumentException('Isi file bukan gambar yang valid.');
        }

        $infoMime = strtolower((string) $imageInfo['mime']);
        if (!isset(self::ALLOWED_IMAGE_MIMES[$detectedMime]) || !isset(self::ALLOWED_IMAGE_MIMES[$infoMime])) {
            throw new \InvalidArgumentException('Tipe konten gambar tidak diizinkan. Hanya JPG, PNG, atau WEBP.');
        }

        if ($declaredMime && self::ALLOWED_IMAGE_MIMES[$declaredMime] !== self::ALLOWED_IMAGE_MIMES[$infoMime]) {
            throw new \InvalidArgumentException('Header tipe gambar tidak cocok dengan konten biner.');
        }

        if (($imageInfo[0] ?? 0) < 1 || ($imageInfo[1] ?? 0) < 1) {
            throw new \InvalidArgumentException('Dimensi gambar tidak valid.');
        }

        $extension = self::ALLOWED_IMAGE_MIMES[$infoMime];
        $compressed = self::compressImageBinary($binary, $infoMime, 1024, 72);
        if ($compressed !== null) {
            $binary = $compressed['binary'];
            $extension = $compressed['ext'];
        }

        $safeDir = trim($directory, '/');
        $filename = $prefix . '_' . Str::uuid()->toString() . '.' . $extension;
        $relativePath = $safeDir . '/' . $filename;

        $written = Storage::disk('local')->put($relativePath, $binary);
        if (!$written) {
            throw new \RuntimeException('Gagal menyimpan file foto ke penyimpanan aman.');
        }

        return $relativePath;
    }

    /**
     * Simpan UploadedFile ke disk private dengan nama file teracak yang aman,
     * disertai resize & kompresi otomatis untuk berkas gambar berukuran besar.
     */
    public static function storeUploadedFile(UploadedFile $file, string $directory, string $prefix = 'file'): string
    {
        $safeDir = trim($directory, '/');
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';

        $realPath = $file->getRealPath();
        $mime = strtolower((string) ($file->getMimeType() ?: ''));
        if ($realPath && is_file($realPath) && isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            $binary = @file_get_contents($realPath);
            if ($binary !== false && $binary !== '') {
                $isAvatar = in_array($safeDir, ['avatars', 'admin-photos'], true);
                $maxDim = $isAvatar ? 600 : 1280;
                $quality = $isAvatar ? 80 : 75;
                $compressed = self::compressImageBinary($binary, $mime, $maxDim, $quality);
                if ($compressed !== null) {
                    $filename = $prefix . '_' . Str::uuid()->toString() . '.' . $compressed['ext'];
                    $relativePath = $safeDir . '/' . $filename;
                    if (Storage::disk('local')->put($relativePath, $compressed['binary'])) {
                        return $relativePath;
                    }
                }
            }
        }

        $filename = $prefix . '_' . Str::uuid()->toString() . '.' . $ext;

        return (string) $file->storeAs($safeDir, $filename, 'local');
    }

    /**
     * Resize proporsional dan kompres gambar (JPEG/PNG/WEBP) memakai PHP GD
     * apabila dimensi melebihi batas atau ukuran file > 150 KB.
     *
     * @return array{binary: string, ext: string}|null
     */
    private static function compressImageBinary(string $binary, string $mime, int $maxDimension = 1280, int $quality = 75): ?array
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $origW = (int) $info[0];
        $origH = (int) $info[1];
        $origSize = strlen($binary);

        if ($origW <= $maxDimension && $origH <= $maxDimension && $origSize <= 153600) {
            return null;
        }

        $src = @imagecreatefromstring($binary);
        if (!$src) {
            return null;
        }

        $src = self::fixExifOrientation($src, $binary, $mime);
        $w = imagesx($src);
        $h = imagesy($src);

        $scale = min($maxDimension / max($w, 1), $maxDimension / max($h, 1), 1.0);
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        if (!$dst) {
            imagedestroy($src);
            return null;
        }

        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);

        ob_start();
        imagejpeg($dst, null, $quality);
        $compressed = ob_get_clean();
        imagedestroy($dst);

        if (!is_string($compressed) || $compressed === '') {
            return null;
        }

        $wasResized = ($newW < $w || $newH < $h);
        if (!$wasResized && strlen($compressed) >= $origSize) {
            return null;
        }

        return [
            'binary' => $compressed,
            'ext'    => 'jpg',
        ];
    }

    /**
     * Koreksi rotasi EXIF agar foto kamera HP tidak miring saat di-resize di server.
     *
     * @param \GdImage|resource $image
     * @return \GdImage|resource
     */
    private static function fixExifOrientation($image, string $binary, string $mime)
    {
        if (!in_array($mime, ['image/jpeg', 'image/jpg'], true) || !function_exists('exif_read_data') || !function_exists('imagerotate')) {
            return $image;
        }

        $tmp = @fopen('php://temp', 'r+b');
        if (!$tmp) {
            return $image;
        }

        fwrite($tmp, $binary);
        rewind($tmp);
        $exif = @exif_read_data($tmp);
        fclose($tmp);

        $orientation = (int) ($exif['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = @imagerotate($image, $angle, 0);
            if ($rotated) {
                imagedestroy($image);
                return $rotated;
            }
        }

        return $image;
    }

    /**
     * Hapus file dari disk private/public secara aman jika ada.
     */
    public static function deleteIfExists(?string $relativePath): void
    {
        $normalized = self::normalizeRelativePath($relativePath);
        if (!$normalized) {
            return;
        }

        if (Storage::disk('local')->exists($normalized)) {
            Storage::disk('local')->delete($normalized);
        }

        if (Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }

    /**
     * Normalisasi dan validasi keamanan path relatif (anti path traversal).
     */
    public static function normalizeRelativePath(?string $path): ?string
    {
        if (!$path || str_contains($path, "\0")) {
            return null;
        }

        $clean = str_replace('\\', '/', trim($path));
        $clean = ltrim($clean, '/');

        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }

        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        $segments = explode('/', $clean);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $clean;
    }

    /**
     * Selesaikan path absolut file yang dapat dibaca (disk private utama, fallback legacy public).
     *
     * @return array{absolute_path: string, mime_type: string}|null
     */
    public static function resolveReadableFile(string $relativePath): ?array
    {
        $normalized = self::normalizeRelativePath($relativePath);
        if (!$normalized) {
            return null;
        }

        $candidates = [];

        foreach (['local', 'public'] as $disk) {
            $adapter = Storage::disk($disk);
            if ($adapter->exists($normalized)) {
                $candidates[] = [
                    'root' => $adapter->path(''),
                    'file' => $adapter->path($normalized),
                ];
            }
        }

        $candidates[] = [
            'root' => storage_path('app/private'),
            'file' => storage_path('app/private' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized)),
        ];
        $candidates[] = [
            'root' => storage_path('app/public'),
            'file' => storage_path('app/public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized)),
        ];

        foreach ($candidates as $entry) {
            $realRoot = realpath($entry['root']);
            if (!$realRoot) {
                continue;
            }

            $candidate = realpath($entry['file']);
            if (!$candidate || !is_file($candidate)) {
                continue;
            }

            // Wajib berada di dalam direktori root yang diizinkan
            $prefix = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (!str_starts_with($candidate, $prefix)) {
                continue;
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string) ($finfo->file($candidate) ?: 'application/octet-stream');

            return [
                'absolute_path' => $candidate,
                'mime_type'     => $mime,
            ];
        }

        return null;
    }

    /**
     * Kembalikan URL endpoint media yang diautentikasi untuk path tersimpan.
     */
    public static function mediaUrl(?string $storedPath): ?string
    {
        $normalized = self::normalizeRelativePath($storedPath);
        if (!$normalized) {
            return null;
        }

        return route('media.show', ['path' => $normalized]);
    }
}
