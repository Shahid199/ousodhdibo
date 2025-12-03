<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    public const STATUS_SELECT = [
        'Active'   => 'Active',
        'Inactive' => 'Inactive',
    ];

    public $table = 'suppliers';

    protected $fillable = [
        'name',
        'phone',
        'contact_person',
        'opening_balance',
        'bin',
        'contact_person_address',
        'status',
        'created_at',
        'updated_at',
        'deleted_at',
    ];


}
