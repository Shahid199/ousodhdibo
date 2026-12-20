<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use \DateTimeInterface;

class Customer extends Model implements HasMedia
{
    use InteractsWithMedia;
    use HasFactory;

    public const STATUS_SELECT = [
        'Active' => 'Active',
        'Deactivate' => 'Deactivate',
        'Pending' => 'Pending',
        'Rejected' => 'Rejected',
        'Request' => 'Request',
    ];

    public $table = 'customers';

    protected $appends = [
        'photo',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'image',
        'shop_name',
        'shop_address',
        'previous_order_date',
        'user_id',
        'zone_id',
        'area_id',
        'nid',
        'license',
        'register_by_id',
        'status',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit('crop', 50, 50);
        $this->addMediaConversion('preview')->fit('crop', 120, 120);
    }

    public function getPhotoAttribute()
    {
        $file = $this->getMedia('photo')->last();
        if ($file) {
            $file->url = $file->getUrl();
            $file->thumbnail = $file->getUrl('thumb');
            $file->preview = $file->getUrl('preview');
        }

        return $file;
    }

    public function register_by()
    {
        return $this->belongsTo(User::class, 'register_by_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class,'user_id', 'id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }
    public function usermac()
    {
        return $this->belongsTo(UserMac::class, 'user_id','user_id');
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
