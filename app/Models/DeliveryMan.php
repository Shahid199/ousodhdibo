<?php

namespace App\Models;

use \DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DeliveryMan extends Model implements HasMedia
{
    use InteractsWithMedia;


    public static $withoutAppends = false;

    public const SEX_SELECT = [
        'Male'   => 'Male',
        'Female' => 'Female',
    ];

    public const STATUS_SELECT = [
        'All' => 'All',
        'Active'   => 'Active',
        'Inactive' => 'Inactive',
    ];

    public $table = 'delivery_men';

    protected $appends = [
        'photo',
        'nid_photo',
        'cv',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'name',
        'age',
        'phone',
        'address',
        'sex',
        'nid',
        'status',
        'created_at',
        'updated_at',
        'deleted_at',
    ];
    
    protected function getArrayableAppends()
    {
        if (self::$withoutAppends){
            return [];
        }
    
        return parent::getArrayableAppends();
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit('crop', 50, 50);
        $this->addMediaConversion('preview')->fit('crop', 120, 120);
    }

    public function getPhotoAttribute()
    {
        $file = $this->getMedia('photo')->last();
        if ($file) {
            $file->url       = $file->getUrl();
            $file->thumbnail = $file->getUrl('thumb');
            $file->preview   = $file->getUrl('preview');
        }

        return $file;
    }

    public function getNidPhotoAttribute()
    {
        $file = $this->getMedia('nid_photo')->last();
        if ($file) {
            $file->url       = $file->getUrl();
            $file->thumbnail = $file->getUrl('thumb');
            $file->preview   = $file->getUrl('preview');
        }

        return $file;
    }

    public function getCvAttribute()
    {
        return $this->getMedia('cv')->last();
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    // relations
    public function detail(){
        return $this->hasOne(EmployeeDetails::class,'employee_id','id');
    }
    
    public function collections()
    {
        return $this->hasMany(
            DeliveryManCollection::class,
            'delivery_man_id'
        );
    }
}
