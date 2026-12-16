<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app (lonceng) berbasis tabel `notifications` Laravel.
 * `kind` mengikuti daftar NOTIFICATION_KINDS di frontend.
 */
class KoneksaNotification extends Notification
{
    public function __construct(
        public string $kind,
        public string $title,
        public string $body = '',
        public ?string $link = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'link' => $this->link,
        ];
    }
}
