<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Models\TransactionBalance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GenerateTrialBalance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:tb';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'calclate daily transaction in and out summary';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {

            $prev_date = Carbon::now()->subDays(1);
            $data = Transaction::selectRaw('
                    IFNULL(SUM(
                        CASE transaction_type WHEN 2 THEN received_amount*-1
                    END )+
                    SUM(
                        CASE transaction_type WHEN 1 THEN received_amount
                    END),0) as final_balance
                    ')
                ->whereDate('created_at', $prev_date)
                ->first();
            // dd($data->final_balance);
            $oldTB = TransactionBalance::whereDate('opening_date', $prev_date)->first();
            // $oldTB->closing_date = $prev_date->format('Y-m-d');
            $oldTB->closing_balance = $oldTB->opening_balance + $data->final_balance;
            $oldTB->save();
            // dd($oldTB->toArray());
            $tb = new TransactionBalance;
            $tb->opening_balance = $oldTB->closing_balance;
            $tb->closing_balance = 0;
            $tb->opening_date = date('Y-m-d');
            $tb->closing_date = date('Y-m-d');
            $tb->save();
            // dd($tb->toArray());
        } catch (\Throwable $th) {
            //throw $th;
            Log::debug("generate_tb: ".$th->getMessage());
        }
        return 0;
    }
}
