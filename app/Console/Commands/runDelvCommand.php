<?php

namespace App\Console\Commands;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class runDelvCommand extends Command
{
    protected $signature = 'rundelv:save';

    protected $description = 'Generate requisition for multiple dates';

    public function handle()
    {
        // Get current date and subtract 1 day, then format
        $yesterday = Carbon::now()->subDays(5)->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');
        // Assign to both variables
        $start = Carbon::parse($yesterday);
        $end = Carbon::parse($today);
        
        for ($date = $start; $date->lte($end); $date->addDay()) {
                Artisan::call('delvdata:save', [
                    'date' => $date,
                ]);
        }
    $this->info('All commands executed.');
    }
}