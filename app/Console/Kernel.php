<?php

namespace App\Console;

use App\Console\Commands\CheckFailedJobs;
use App\Console\Commands\CheckSources;
use App\Console\Commands\CountStats;
use App\Console\Commands\GeneratePublication;
use App\Console\Commands\LoadEnergy;
use App\Console\Commands\LoadGas;
use App\Console\Commands\LoadGwp;
use App\Console\Commands\LoadWater;
use App\Console\Commands\MakeMailNotSubscribed;
use App\Console\Commands\NotifyFinished;
use App\Console\Commands\NotifyUpcoming;
use App\Console\Commands\PublishPendingToFacebook;
use App\Console\Commands\SendMail;
use App\Console\Commands\SnapshotUserStats;
use App\Console\Commands\Translate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command(LoadWater::class)->everyFiveMinutes();
        $schedule->command(LoadGwp::class)->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
        $schedule->command(LoadEnergy::class)->everyFiveMinutes();
        $schedule->command(LoadGas::class)->everyFiveMinutes();
        $schedule->command(CheckSources::class)->everyFiveMinutes();
        $schedule->command(PublishPendingToFacebook::class)->everyMinute()->withoutOverlapping(10);
//        $schedule->command(Translate::class)->everyMinute();
        // Без наложения: счётчики считаются группировкой за секунды, но если база
        // подвиснет, следующий часовой запуск не должен стартовать поверх старого.
        $schedule->command(CountStats::class)->hourly()->withoutOverlapping(10);
        $schedule->command(SnapshotUserStats::class)->hourly();
        $schedule->command(CheckFailedJobs::class)->hourly();
        $schedule->command(MakeMailNotSubscribed::class)->dailyAt('11:00');
        // Сводки выходят утром: недельная — в понедельник за прошлую неделю,
        // месячная — первого числа за прошлый месяц.
        $schedule->command(GeneratePublication::class, ['--type' => 'week'])->weeklyOn(1, '09:00');
        $schedule->command(GeneratePublication::class, ['--type' => 'month'])->monthlyOn(1, '09:15');
        $schedule->command(NotifyFinished::class)->everyMinute()->withoutOverlapping(10);
        // Плановые отключения приходят подписчикам с фильтром по улицам за
        // 10 минут до начала, а не в момент загрузки (см. Event::notifySubscribed).
        $schedule->command(NotifyUpcoming::class)->everyMinute()->withoutOverlapping(10);
        $schedule->command(SendMail::class)->everyMinute()->withoutOverlapping(10);
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
