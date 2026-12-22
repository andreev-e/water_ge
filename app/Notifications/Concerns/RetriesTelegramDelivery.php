<?php

namespace App\Notifications\Concerns;

use App\Notifications\Middleware\FailPermanentTelegramErrors;

trait RetriesTelegramDelivery
{
    public $tries = 3;

    public function backoff(): array
    {
        return [60, 300];
    }

    public function middleware(object $notifiable, string $channel): array
    {
        return [new FailPermanentTelegramErrors()];
    }
}
