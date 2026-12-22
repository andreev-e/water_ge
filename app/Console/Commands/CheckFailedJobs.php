<?php

namespace App\Console\Commands;

use App\Models\BotUser;
use App\Models\FailedJob;
use App\Support\TelegramFailure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckFailedJobs extends Command
{
    protected $signature = 'app:check-failed-jobs';

    protected $description = 'Delete bot users whose messages can never be delivered';

    /**
     * Other failures stay in the table untouched: they were reported when the job
     * failed, logging them again every hour only buries the new ones.
     */
    public function handle(): void
    {
        foreach (FailedJob::query()->lazyById(100) as $failedJob) {
            if (! TelegramFailure::isKnown($failedJob->exception)) {
                continue;
            }

            try {
                $botUserId = $this->botUserId($failedJob);
            } catch (Throwable $e) {
                // E.g. the event of the notification is gone: the record can never be read.
                Log::warning('Dropping unreadable failed job ' . $failedJob->id . ': ' . $e->getMessage());
                $failedJob->delete();
                continue;
            }

            try {
                if ($botUserId) {
                    BotUser::deleteForever($botUserId);
                }
                $failedJob->delete();
            } catch (Throwable $e) {
                // Kept for the next run; one broken user must not stop the others.
                $this->error($e->getMessage());
                Log::error($e->getMessage());
            }
        }
    }

    /**
     * @throws \JsonException
     */
    private function botUserId(FailedJob $failedJob): mixed
    {
        $payload = json_decode($failedJob->payload, false, 512, JSON_THROW_ON_ERROR);

        return unserialize($payload->data->command)->notifiables[0]->routes['telegram'] ?? null;
    }
}
