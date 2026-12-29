<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Unggah gambar (logo/foto produk) yang sudah dikompres di browser menjadi WebP/JPEG/PNG.
 * Disimpan di disk `public`; jalankan `php artisan storage:link` sekali di server.
 */
class UploadController extends Controller
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_DIMENSION = 4096;

    private const MIME_EXT = ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['data' => ['required', 'string', 'max:3000000']]);
        // Terima base64 polos (dari browser) atau data URL; jenis berkas dibaca dari isinya.
        $base64 = preg_replace('#^data:[^;]+;base64,#', '', $data['data']);
        $bytes = base64_decode((string) $base64, true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['data' => 'Ukuran gambar maksimal 2 MB.']);
        }

        $info = @getimagesizefromstring($bytes);
        $mime = $info['mime'] ?? null;
        $finfoMime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: null;
        if (! $info || ! isset(self::MIME_EXT[$mime]) || $finfoMime !== $mime) {
            throw ValidationException::withMessages(['data' => 'Format gambar tidak didukung.']);
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION) {
            throw ValidationException::withMessages(['data' => 'Dimensi gambar tidak valid (maksimal 4096x4096 px).']);
        }

        // shortcut: re-encode gambar penuh memerlukan ekstensi GD/Imagick yang tidak selalu terpasang di lingkungan lokal; validasi magic-bytes ganda (finfo + getimagesizefromstring) dipakai sebagai batas minimum.
        $path = 'uploads/'.Str::uuid().'.'.self::MIME_EXT[$mime];
        Storage::disk('public')->put($path, $bytes);

        return response()->json(['url' => '/storage/'.$path, 'width' => $info[0], 'height' => $info[1]]);
    }
}
