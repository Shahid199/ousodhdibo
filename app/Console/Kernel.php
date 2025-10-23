<?php

namespace App\Console;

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
        \App\Console\Commands\GenerateRequisitionCommand::class,
        \App\Console\Commands\runDelvCommand::class,
        \App\Console\Commands\GenerateInvoicesCommand::class,
        \App\Console\Commands\GenerateTopLists::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('requisition:generate')->dailyAt('07:10');
        $schedule->command('invoices:generate')->dailyAt('07:30');
        $schedule->command('toplists:generate')->dailyAt('08:00');
        $schedule->command('rundelv:save')->dailyAt('23:55');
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
