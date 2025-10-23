<?php

namespace App\Http\Requests;

use App\Models\DeliveryMan;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreDeliveryManRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('delivery_man_create');
    }

    public function rules()
    {
        return [
            'name' => [
                'string',
                'required',
            ],
            'age' => [
                'string',
                'required',
            ],
            'phone' => [
                'string',
                'required',
            ],
            'address' => [
                'string',
                'nullable',
            ],
            'sex' => [
                'required',
            ],
            'nid' => [
                'string',
                'required',
            ],
            'status' => [
                'required',
            ],
        ];
    }
}
