<?php

namespace Tests\Feature;

use App\Models\Mail;
use App\Notifications\MailNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\PreparesDatabaseForTests;
use Tests\TestCase;

class CheckFailedJobsCommandTest extends TestCase
{
    use PreparesDatabaseForTests;

    public function testProcessesKnownFailuresBeyondTheFirstHundredWithoutLoggingTheRest(): void
    {
        $this->prepareDatabaseForTests();
        DB::table('failed_jobs')->truncate();

        for ($i = 0; $i < 101; $i++) {
            $this->failedJob('cURL error 28: timed out');
        }
        $this->failedJob('Forbidden: bot was blocked by the user');
        Log::spy();

        $this->artisan('app:check-failed-jobs')->assertSuccessful();

        $this->assertSame(101, DB::table('failed_jobs')->count());
        Log::shouldNotHaveReceived('error');
    }

    private function failedJob(string $exception): void
    {
        // The admin is never deleted, so no bot tables are needed here.
        $notifiable = (new AnonymousNotifiable())->route('telegram', 6113375921);
        $mail = new Mail();
        $job = new SendQueuedNotifications($notifiable, new MailNotification($mail), ['telegram']);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => json_encode(['data' => ['command' => serialize($job)]]),
            'exception' => $exception,
        ]);
    }
}
