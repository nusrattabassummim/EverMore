<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * An in-app message. It is stored in the database, in the same transaction as
 * the change it describes, so a rolled-back change never leaves a message.
 */
class MarketplaceNotification extends Notification
{
    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $url,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }
}
