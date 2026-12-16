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

    private const MIME_EXT = ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['data' => ['required', 'string', 'max:3000000']]);
        // Terima base64 polos (dari browser) atau data URL; jenis berkas dibaca dari isinya.
        $base64 = preg_replace('#^data:[^;]+;base64,#', '', $data['data']);
        $bytes = base64_decode((string) $base64, true);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['data' => 'Ukuran gambar maksimal 2 MB.']);
        }
        $info = @getimagesizefromstring($bytes);
        $mime = $info['mime'] ?? null;
        if (! $info || ! isset(self::MIME_EXT[$mime])) {
            throw ValidationException::withMessages(['data' => 'Format gambar tidak didukung.']);
        }

        $path = 'uploads/'.Str::uuid().'.'.self::MIME_EXT[$mime];
        Storage::disk('public')->put($path, $bytes);

        return response()->json(['url' => '/storage/'.$path, 'width' => $info[0], 'height' => $info[1]]);
    }
}
