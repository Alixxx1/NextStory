<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        if (config('license.hq_enabled')) { // سيرفر المالك: عينة موارد كل 5 دقايق + مسح الأقدم من 90 يوم
            $schedule->command('hq:server-sample')->everyFiveMinutes();
            $schedule->command('hq:server-sample --prune')->dailyAt('04:20');
            $schedule->command('store:receipts-clean')->dailyAt('04:40'); // صور وصولات التحويل اللي ما اتراجعتش
        }
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
