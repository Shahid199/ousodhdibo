<?php
namespace App\Jobs;

use App\Models\User;
use App\Models\Offer;
use App\Models\Notification;
use App\Models\NotificationType; // fixed spelling
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class SendOfferNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $offerId;
    public $type;

    public function __construct($offerId, $type = 'created')
    {
        $this->offerId = $offerId;
        $this->type = $type;
    }

    public function handle()
    {
        $template;
        if($this->offerId == 1){
            $template = NotificationType::find(13);
        }
        else{
            $template = NotificationType::find(14);
        }
        $offer = Offer::find($this->offerId);
        if (!$offer) return;

        if (!$template) return;

        $replace = [
            '{{amount}}' => number_format($offer->amount, 2),
            '{{discount}}' => number_format($offer->discount, 2),
        ];

        $bodyText = strtr($template->content, $replace);

        $data = [
            'name' => $template->name,
            'description' => $bodyText,
        ];
        User::chunk(100, function ($users) use ($data) {
            foreach ($users as $user) {
                if (!$user->fcm_token) continue;
                $notification = new Notification();
                $notification->name = $data['name'];
                $notification->description = $data['description'];
                $notification->user_id = $user->id;
                $notification->save();
                // Call your artisan command
                Artisan::call('curehealth:sendpushnotification', [
                    'token' => $user->fcm_token,
                    'body'  => [$data['name'],$data['description']], // pass name + description
                ]);
            }
        });

    }
}