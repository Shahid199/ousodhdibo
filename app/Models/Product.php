<?php

namespace App\Models;

use \DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use InteractsWithMedia;
    use HasFactory;

    public const UNIT_TYPE_SELECT = [
        // 'Box'    => 'Box',
        'Pcs' => 'Pcs',
    ];

    public const STATUS_SELECT = [
        'Active'   => 'Active',
        'Inactive' => 'Inactive',
    ];

    public $table = 'products';

    protected $appends = [
        'photo',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'commercial_name',
        'strength',
        'box_size',
        'unit_type',
        'product_generics_id',
        'manufacturing_company_id',
        'product_forms_id',
        'mrp',
        'sale_price',
        'discount',
        'product_limits',
        'description',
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

    public function manufacturing_company()
    {
        return $this->belongsTo(ManufacturingCompany::class, 'manufacturing_company_id');
    }

    public function product_forms()
    {
        return $this->belongsTo(ProductForm::class, 'product_forms_id');
    }

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'id','product_id');
    }
    public function real_stock()
    {
        return $this->belongsTo(RealStock::class, 'id','product_id');
    }


    public function product_generics()
    {
        return $this->belongsTo(ProductGeneric::class, 'product_generics_id');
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

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
