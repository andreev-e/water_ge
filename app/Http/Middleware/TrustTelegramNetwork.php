<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Lets the bot webhook be called only from Telegram's own networks.
 * Taken over from php-telegram-bot/laravel.
 */
class TrustTelegramNetwork
{
    /** @see https://core.telegram.org/bots/webhooks#the-short-version */
    private const TELEGRAM_NETWORKS = [
        '149.154.160.0/20',
        '91.108.4.0/22',
    ];

    /** For debugging in the local environment only. */
    private const LOCAL_NETWORKS = [
        '127.0.0.1/32',
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
    ];

    public function handle(Request $request, Closure $next): mixed
    {
        $allowed = app()->environment('local')
            ? [...self::TELEGRAM_NETWORKS, ...self::LOCAL_NETWORKS]
            : self::TELEGRAM_NETWORKS;

        abort_unless(IpUtils::checkIp((string) $request->ip(), $allowed), 403);

        return $next($request);
    }
}
