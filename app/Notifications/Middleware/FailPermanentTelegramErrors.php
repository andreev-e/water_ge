<?php

namespace App\Notifications\Middleware;

use App\Support\TelegramFailure;
use Closure;
use NotificationChannels\Telegram\Exceptions\CouldNotSendNotification;

/**
 * Lets the queue retry network failures, but gives up at once on an error
 * that Telegram would only repeat.
 */
class FailPermanentTelegramErrors
{
    public function handle(object $job, Closure $next): void
    {
        try {
            $next($job);
        } catch (CouldNotSendNotification $e) {
            if (TelegramFailure::isTransient($e->getMessage())) {
                throw $e;
            }

            $job->fail($e);
        }
    }
}
