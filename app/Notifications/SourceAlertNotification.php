<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Sent right away, not queued: the alert must not depend on the queue workers.
 */
class SourceAlertNotification extends Notification
{
    public function __construct(
        public string $text,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram($notifiable): TelegramMessage
    {
        return TelegramMessage::create()->content($this->text)
            ->options([
                'parse_mode' => 'html',
            ]);
    }
}
