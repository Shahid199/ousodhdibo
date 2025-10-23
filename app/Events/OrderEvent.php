<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $order, $type;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(Order $order, $type = 'created')
    {
        $this->order = $order;
        $this->type = $type;
    }
}
