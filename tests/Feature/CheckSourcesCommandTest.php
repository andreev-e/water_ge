<?php

namespace Tests\Feature;

use App\Console\Commands\Broadcast;
use App\Notifications\SourceAlertNotification;
use App\Support\SourceStatus;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CheckSourcesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->freezeTime();
    }

    public function testAlertsOnceAfterAnHourAndReportsRecovery(): void
    {
        $this->markAll();
        $this->travel(59)->minutes();
        $this->artisan('app:check-sources')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travel(2)->minutes();
        $this->markAll(except: SourceStatus::ENERGY);
        $this->artisan('app:check-sources');
        $this->artisan('app:check-sources');
        $this->assertAlerts(1);

        SourceStatus::markUpdated(SourceStatus::ENERGY);
        $this->artisan('app:check-sources');
        $this->artisan('app:check-sources');
        $this->assertAlerts(2);
    }

    public function testSourceThatNeverLoadedIsReportedAfterAnHour(): void
    {
        $this->artisan('app:check-sources');
        Notification::assertNothingSent();

        $this->travel(61)->minutes();
        $this->artisan('app:check-sources');
        $this->assertAlerts(count(SourceStatus::LABELS));
    }

    private function markAll(?string $except = null): void
    {
        foreach (array_keys(SourceStatus::LABELS) as $source) {
            if ($source !== $except) {
                SourceStatus::markUpdated($source);
            }
        }
    }

    private function assertAlerts(int $count): void
    {
        Notification::assertSentOnDemandTimes(SourceAlertNotification::class, $count);
        Notification::assertSentOnDemand(
            SourceAlertNotification::class,
            fn($notification, $channels, AnonymousNotifiable $to) => $to->routes['telegram'] === Broadcast::ADMIN_ID,
        );
    }
}
