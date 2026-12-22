<?php

namespace App\Notifications;

use App\Enums\EventTypes;
use App\Models\Event;
use App\Models\Mail;
use App\Notifications\Concerns\RetriesTelegramDelivery;
use App\Support\TelegramFailure;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\Exceptions\CouldNotSendNotification;
use NotificationChannels\Telegram\TelegramMessage;
use Throwable;

class MailNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesTelegramDelivery;

    public function __construct(
        public Mail $mail,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    /**
     * @throws \JsonException
     */
    public function toTelegram($notifiable): TelegramMessage
    {
        return TelegramMessage::create()->content($this->mail->text)
            ->options([
                'parse_mode' => 'html',
            ]);
    }

    public function failed(Throwable $exception): void
    {
        if ($exception instanceof CouldNotSendNotification && TelegramFailure::isKnown($exception->getMessage())) {
            return;
        }

        report($exception);
    }
}
