<?php

namespace App\Models;

use \DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use HasFactory;
    public const STATUS_SELECT = [
        'Active'   => 'Active',
        'Inactive' => 'Inactive',
    ];

    public $table = 'zones';

    protected $dates = [
        'created_at',
        'updated_at',
    ];

    protected $fillable = [
        'zone_name',
        'delivery_man_id',
        'created_at',
        'updated_at',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function areas()
    {
        return $this->belongsToMany(Area::class);
    }
    public function delivery()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id', 'id');
    }
}
