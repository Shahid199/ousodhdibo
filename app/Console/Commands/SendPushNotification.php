<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;

class SendPushNotification extends Command
{
    public $firebase;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'curehealth:sendpushnotification {token} {body*}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send push notification using firebase';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->firebase = (new Factory)
            ->withServiceAccount(__DIR__ . '/../../../firebase_credentials.json');
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {

            $FcmToken = $this->argument('token');
            $body = $this->argument('body');
            $firebase = $this->firebase;

            $messaging = $firebase->createMessaging();

            if ($FcmToken === "0") {
                $FcmToken = "e0y5w1SMt3AVenaSHvTIon:APA91bF4d39xYiZz9qZXtZjKIX9pHnN7ahAvqsfK20QDpqtSMIJULmNJiRSlT_FgQs5A7p61LtC_prVLyXujPyAHNzFJLFJZnHgb9MsPzZ_09OypJAbDPzlI7yba02HDYuPELndjfFJ4";
                $message = CloudMessage::fromArray([
                    'topic' => 'global',
                    'data' => [
                        'title' => $body[0] ?? 'Notification!',
                        'body' => $body[1] ?? ' '
                    ],
                    'priority' => 'high'
                ]);
            } else {

                $message = CloudMessage::fromArray([
                    'token' => $FcmToken,
                    'notification' => [   // <-- add this
                        'title' => $body[0] ?? 'Notification!',
                        'body' => $body[1] ?? ' '
                        // 'image' => "https://sashealth.ltd/Curehealth.png"
                    ],
                    'data' => [
                        'title' => $body[0] ?? 'Notification!',
                        'body' => $body[1] ?? ' '
                        // 'image' => "https://sashealth.ltd/Curehealth.png"
                    ],
                    'android' => [
                        'priority' => 'high',
                    ],
                    'apns' => [
                        'headers' => ['apns-priority' => '10'],
                    ]
                    // 'priority' => 'high'
                ]);
            // $this->info($body[0]);   
            }

        $messaging->send($message);
        } catch (\Throwable $th) {
            // throw $th;
            return $this->info($th->getMessage());
        }

        return 0;
    }
}
