<?php

namespace App\Http\Requests;

use App\Models\ProductGeneric;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateProductGenericRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('product_generic_edit');
    }

    public function rules()
    {
        return [
            'name' => [
                'string',
                'required',
            ],
        ];
    }
}
