<?php

namespace App\Console\Commands;

use App\Notifications\SourceAlertNotification;
use App\Support\SourceStatus;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class CheckSources extends Command
{
    private const ALERT_AFTER_MINUTES = 60;

    protected $signature = 'app:check-sources';

    protected $description = 'Tell the admin when a source has not loaded for over an hour, and when it recovers';

    public function handle(): void
    {
        foreach (SourceStatus::all() as $source => $updatedAt) {
            $label = SourceStatus::LABELS[$source];
            $alertKey = 'source_alert_sent:' . $source;
            // A source that has never loaded is counted from the first check that saw it.
            $since = $updatedAt ?? Carbon::createFromTimestamp(
                Cache::rememberForever('source_watched_since:' . $source, fn () => Carbon::now()->timestamp),
                config('app.timezone'),
            );

            if ($since->lt(Carbon::now()->subMinutes(self::ALERT_AFTER_MINUTES))) {
                if (! Cache::has($alertKey)) {
                    $this->alertAdmin($label . ': нет данных больше часа, с ' . $since->format('d.m H:i') . ' (Тбилиси)');
                    // Set after sending, so a failed message is retried on the next run.
                    Cache::forever($alertKey, true);
                }
            } elseif ($updatedAt && Cache::has($alertKey)) {
                $this->alertAdmin($label . ': снова загружается');
                Cache::forget($alertKey);
            }
        }
    }

    private function alertAdmin(string $text): void
    {
        Notification::route('telegram', Broadcast::ADMIN_ID)->notify(new SourceAlertNotification($text));
    }
}
