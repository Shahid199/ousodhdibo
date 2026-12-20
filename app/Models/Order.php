<?php

namespace App\Models;

use \DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Order extends Model
{
    use Notifiable;

    public const STATUS_SELECT = [
        'Pending'             => 'Pending',
        'Accepted'            => 'Accepted',
        'On The Way'          => 'On The Way',
        'Completed'           => 'Completed',
        'Canceled'            => 'Canceled',
        'Rejected'            => 'Rejected',
        'Partially Delivered' => 'Partially Delivered',
        'Reordered by Admin'  => 'Reordered by Admin',
        'Full Short'  => 'Full Short',
        'Full Return'  => 'Full Return',
    ];

    public $table = 'orders';

    protected $appends = ['is_pre_order'];

    protected $dates = [
        'order_placed_at',
        'created_at',
        'updated_at'
    ];

    protected $fillable = [
        'shop_order_number',
        'shop_id',
        'order_date',
        'amount',
        'profit',
        'net_pay',
        'status',
        'order_placed_at',
        'created_at',
        'updated_at'
    ];

   
    public function getOrderPlacedAtAttribute($value)
    {
        if (is_null($value)) {
            return $this->created_at->format('Y-m-d H:i:s');
        }
        return $value;
    }

    public function getIsPreOrderAttribute()
    {
        if ($this->getRawOriginal('order_placed_at')) {
            return true;
        }
        return false;
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'shop_id', 'id');
    }

    public function previousOrderDate()
    {
        return $this->belongsTo(Order::class, 'shop_id', 'shop_id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function products()
    {
        return $this->hasMany(OrderProduct::class, 'order_id');
    }
    public function shop()
    {
        return $this->belongsTo(Customer::class, 'shop_id', 'user_id');
    }

    public function deployments()
    {
        return $this->hasManyThrough(
            Product::class,
            OrderProduct::class,
            'order_id', // Foreign key on the environments table...
            'id', // Foreign key on the deployments table...
            'id', // Local key on the projects table...
            'product_id' // Local key on the environments table...
        )->orderBy('commercial_name');
    }


    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function fullShort()
    {
        $quantity = 0;
        $short  = 0;
        foreach ($this->products as $product) {
            $quantity = $quantity + $product->quantity;
            $short = $short + $product->short;
        }

        return abs($quantity - $short);
    }

    public function short()
    {
        foreach ($this->products as $product) {
        }
    }
    public function invoice()
    {
        return $this->belongsToMany(Invoice::class, 'invoice_order');
    }
}
