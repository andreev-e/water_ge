<?php

namespace Tests\Feature;

use App\Models\Mail;
use App\Notifications\MailNotification;
use App\Notifications\Middleware\FailPermanentTelegramErrors;
use NotificationChannels\Telegram\Exceptions\CouldNotSendNotification;
use Tests\TestCase;

class TelegramRetryTest extends TestCase
{
    public function testNetworkFailureIsLeftForTheQueueToRetry(): void
    {
        $job = $this->job();

        $this->expectException(CouldNotSendNotification::class);

        (new FailPermanentTelegramErrors())->handle($job, fn() => throw CouldNotSendNotification::couldNotCommunicateWithTelegram('cURL error 35'));
    }

    public function testPermanentErrorFailsTheJobAtOnce(): void
    {
        $job = $this->job();
        $error = CouldNotSendNotification::telegramBotTokenNotProvided('Telegram responded with an error `403 - Forbidden: bot was blocked by the user`');

        (new FailPermanentTelegramErrors())->handle($job, fn() => throw $error);

        $this->assertSame($error, $job->failedWith);
    }

    public function testNotificationsAreRetried(): void
    {
        $notification = new MailNotification(new Mail());

        $this->assertSame(3, $notification->tries);
        $this->assertSame([60, 300], $notification->backoff());
    }

    private function job(): object
    {
        return new class {
            public ?\Throwable $failedWith = null;

            public function fail(\Throwable $e): void
            {
                $this->failedWith = $e;
            }
        };
    }
}
