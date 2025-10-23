<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('customer_edit');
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
