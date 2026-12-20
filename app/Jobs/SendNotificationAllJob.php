<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class SendNotificationAllJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $name;
    public $description;
    public $userIds;
    public $status;

    public function __construct($name, $description, $userIds, $status)
    {
        $this->name = $name;
        $this->description = $description;
        $this->userIds = $userIds;
        $this->status = $status;
    }

    public function handle()
    {
        foreach ($this->userIds as $userId) {

            // Save notification
            DB::table('notifications')->insert([
                'name' => $this->name,
                'description' => $this->description,
                'user_id' => $userId,
                'status' => $this->status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Get token
            $token = DB::table('users')
                ->where('id', $userId)
                ->value('fcm_token');

            // Send push
            if ($token) {
                Artisan::call('curehealth:sendpushnotification', [
                    'token' => $token,
                    'body' => [$this->name, $this->description]
                ]);
            }
        }
    }
}
