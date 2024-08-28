<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{

    protected $commands = [

    ];

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('run:task')
        ->everyTenSeconds()
        ->when(function () {
            $currentHour = now()->hour;
            return $currentHour >= 5 && $currentHour < 24; // 05:00 hingga 23:59
        });

        $schedule->command('run:upload-task')
        ->everyTenSeconds()
        ->when(function () {
            $currentHour = now()->hour;
            return $currentHour >= 5 && $currentHour < 24; // 05:00 hingga 23:59
        });

        $schedule->command('run:check-upload-schedule')
        ->everyTenSeconds()
        ->when(function () {
            $currentHour = now()->hour;
            return $currentHour >= 5 && $currentHour < 24; // 05:00 hingga 23:59
        });

        // $schedule->command('run:task')->everyTenSeconds();
        // $schedule->command('run:upload-task')->everyTenSeconds();
         
        $schedule->command('run:check-usb-connections')->everyMinute();
        $schedule->command('run:set-devices-for-scheduled-reboot')->dailyAt('01:00');
        $schedule->command('run:check-and-start-appium-server')->dailyAt('06:00');
        $schedule->command('run:reboot-device')->everyMinute();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
