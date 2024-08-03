<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{

    protected $commands = [
        \App\Console\Commands\RunTask::class,
        \App\Console\Commands\CheckUsbConnectionsFastApi::class,
        \App\Console\Commands\CheckAndStartAppiumServerFastApi::class,
        // \App\Console\Commands\StopAppiumServerFastApi::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('run:task')->everyTenSeconds();
        $schedule->command('appium:check-and-start-fastapi')->everyFiveMinutes();
        $schedule->command('usb:check-connections-fastapi')->everyMinute();
    }


    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
