<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('customer_create');
    }

    public function rules()
    {
        return [
            'full_name' => [
                'string',
                'nullable',
            ],
            'mobile' => [
                'string',
                'nullable',
            ],
            'zone' => [
                'string',
                'nullable',
            ],
            'shop_name' => [
                'string',
                'required',
            ],
            'shop_address' => [
                'string',
                'required',
            ],
            'contact_person' => [
                'string',
                'required',
            ],
            'nid' => [
                'string',
                'required',
            ],
        ];
    }
}
