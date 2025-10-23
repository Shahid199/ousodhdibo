<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Requisition extends Model
{
    use HasFactory;

    // public const STATUS_SELECT = [
    //     'Active'   => 'Active',
    //     'Inactive' => 'Inactive',
    // ];

    public $table = 'requisitions';

    protected $fillable = [
        'name',
        'phone',
        'contact_person',
        'contact_person_address',
        'status',
        'created_at',
        'updated_at',
        'deleted_at',
    ];


}
