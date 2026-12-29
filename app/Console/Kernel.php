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
        $schedule->command('crm:fetch-inbox')->everyTenMinutes();
        $schedule->command('crm:process-sequences')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('crm:process-email-sequences')->everyFiveMinutes()->withoutOverlapping();
        $schedule->call(function () {
            \Illuminate\Support\Facades\Cache::put('crm:schedule:heartbeat', now()->timestamp, now()->addDay());
        })->everyMinute();
        $schedule->command('crm:health-check')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('crm:cleanup')->weekly();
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
