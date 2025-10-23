<?php

namespace App\Http\Requests;

use App\Models\ManufacturingCompany;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreManufacturingCompanyRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('manufacturing_company_create');
    }

    public function rules()
    {
        return [
            'name' => [
                'string',
                'required',
                'unique:manufacturing_companies'
            ],
        ];
    }
}
