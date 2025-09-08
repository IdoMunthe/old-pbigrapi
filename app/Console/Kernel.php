<?php

namespace App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\Inspire::class,
        Commands\CekStatus::class,
	Commands\CekStatusSPI::class,
        Commands\CekOngkir::class,
        Commands\CekMaster::class,
        Commands\JobRefund::class,
	Commands\JobRefundSPI::class,

        Commands\SendCourier::class,

        Commands\TmiSetPB::class,
        Commands\TmiStatus::class,
        Commands\TmiReal::class,
        Commands\TmiPBAuto::class,

    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('queue:work --tries=5')->cron('*/2 8-22 * * *');
    }

    protected function commands(){
        require base_path('routes/console.php');
    }
}
