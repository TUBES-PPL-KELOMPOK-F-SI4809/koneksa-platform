<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Services\Koneksa\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lonceng notifikasi in-app: daftar terbaru dan tandai dibaca.
 */
class NotificationController extends Controller
{
    public function index(Request $request, Notifier $notifier): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->query('limit', 20)));

        return response()->json($notifier->list($request->user(), $limit));
    }

    public function markRead(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => ['nullable', 'array', 'max:100'], 'ids.*' => ['string', 'uuid']]);
        $query = $request->user()->unreadNotifications();
        if (! empty($data['ids'])) {
            $query->whereIn('id', $data['ids']);
        }
        $query->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
