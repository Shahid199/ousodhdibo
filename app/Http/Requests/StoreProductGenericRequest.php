<?php

namespace App\Http\Requests;

use App\Models\ProductGeneric;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreProductGenericRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('product_generic_create');
    }

    public function rules()
    {
        return [
            'name' => [
                'string',
                'required',
                'unique:product_generics'
            ],
        ];
    }
}
