<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MaintainPreOrder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'preorder:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and update pre-order settings daily at 7AM';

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
        $preorder = SiteSetting::find(SiteSetting::PREORDER);
        if ($preorder) {
// dd(isPreOrderOn($preorder));
            if($preorder->deactivation_time && strtotime($preorder->deactivation_time) > Carbon::now()->timestamp){
                $preorder->is_active = false;
            }
            if($preorder->activation_time && strtotime($preorder->activation_time) < Carbon::now()->timestamp){
                $preorder->is_active = true;
            }
            $preorder->last_modified_by = config('settings.cron_user');
            $preorder->save();
        }
        return 0;
    }
}
