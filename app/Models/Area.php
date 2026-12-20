<?php

namespace App\Models;

use \DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    use HasFactory;

    public const STATUS_SELECT = [
        'Active'   => 'Active',
        'Inactive' => 'Inactive',
    ];

    public $table = 'areas';

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];


    protected $fillable = [
        'area_name',
        'delivery_man_id',
        'status',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class, 'id');
    }

    public function scopeZone($query)
    {
        return $query->select(["areas.id as id", "areas.area_name","az.*","zones.zone_name","zones.zone_code"])
                    ->join('area_zone as az','areas.id','=','az.area_id')
                    ->join('zones','zones.id','=','az.zone_id');
    }
    public function delivery()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id', 'id');
    }

}
