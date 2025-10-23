<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeDetails extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_id_no',
        'name',
        'designation',
        'department',
        'current_salary',
        'current_loan',
        'reports_to',
        'joining_date',
        'leaving_date',
        'work_address',
        'work_email',
        'work_phone',
        'home_address',
        'home_phone',
        'citizenship',
        'nid_no',
        'passport_no',
        'gender',
        'dob',
        'marital_status',
        'education',
        'emgergency_contact_name',
        'emgergency_contact_relationship',
        'emgergency_contact_phone'
    ];

}
