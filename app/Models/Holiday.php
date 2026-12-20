<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Holiday extends Model
{
    use SoftDeletes;

    protected $table = 'holiday'; // change this

    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'date',
        'del',
    ];

    protected $casts = [
        'date' => 'date',
        'del' => 'integer',
        'date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}