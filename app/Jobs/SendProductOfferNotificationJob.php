<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\NotificationType;
use App\Models\OfferProduct;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendProductOfferNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $offerId;

    public function __construct($offerId)
    {
        $this->offerId = $offerId;
    }


    public function handle()
    {
        try {
            $template = NotificationType::find(11);
            $offer = OfferProduct::with('product')->find($this->offerId);
            if (!$offer || !$template) return;
            $replace = [
                '{product_name}' => $offer->product->commercial_name,
                '{offer_price}' => number_format($offer->offer_price, 2),
            ];
            $bodyText = strtr($template->content, $replace);
            $data = [
                'name' => $template->name,
                'description' => $bodyText,
            ];
            User::chunk(100, function ($users) use ($data) {
                foreach ($users as $user) {
                    // if($user->id == 2){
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
                    // }
                }
            });

        } catch (\Exception $e) {
            Log::error('Bulk Notification Job Failed: ' . $e->getMessage());
        }
    }
}
