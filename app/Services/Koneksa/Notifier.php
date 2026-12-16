<?php

namespace App\Services\Koneksa;

use App\Models\User;
use App\Notifications\KoneksaNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Mengirim notifikasi in-app ke pengguna tertentu atau ke seluruh staf (Pemda & Admin) aktif.
 */
class Notifier
{
    /**
     * @param  iterable<int, User|null>  $users
     */
    public function toUsers(iterable $users, string $kind, string $title, string $body = '', ?string $link = null): void
    {
        $targets = collect($users)->filter()->unique('id');
        if ($targets->isEmpty()) {
            return;
        }

        Notification::sendNow($targets, new KoneksaNotification($kind, $title, $body, $link));
    }

    public function toStaff(string $kind, string $title, string $body = '', ?string $link = null): void
    {
        $this->toUsers(
            User::query()->active()->role([User::ROLE_PEMDA, User::ROLE_ADMIN])->get(),
            $kind,
            $title,
            $body,
            $link,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(User $user, int $limit = 20): array
    {
        return $user->notifications()->latest()->limit($limit)->get()->map(fn ($n) => [
            'id' => $n->id,
            'kind' => $n->data['kind'] ?? 'info',
            'title' => $n->data['title'] ?? '',
            'body' => $n->data['body'] ?? '',
            'link' => $n->data['link'] ?? null,
            'readAt' => $n->read_at?->toIso8601String(),
            'createdAt' => $n->created_at?->toIso8601String(),
        ])->all();
    }
}
