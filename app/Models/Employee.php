<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'employee_id_no',
        'name',
        'designation',
        'current_salary',
        'current_loan',
        'department',
        'reports_to',
        'joining_date',
        'leaving_date',
        'address',
        'work_email',
        'work_phone'
    ];
}
