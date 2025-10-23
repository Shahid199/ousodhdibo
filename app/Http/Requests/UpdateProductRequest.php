<?php

namespace App\Http\Requests;

use App\Models\Product;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateProductRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('product_edit');
    }

    public function rules()
    {
        return [
            'commercial_name' => [
                'string',
                'required',
            ],
            'manufacturing_company_id' => [
                'required',
                'integer',
            ],
            'box_size' => [
                'string',
                'required',
            ],
            'is_salable' => [
                'string',
                'nullable',
            ],
            'is_flashable' => [
                'string',
                'nullable',
            ],
            'product_limits' => [
                'string',
                'required',
            ],
            'code' => [
                'string',
                'required',
            ],
            'purchase_price' => [
                'string',
                'nullable',
            ],
            'sale_price' => [
                'string',
                'required',
            ],
            'discount' => [
                'string',
                'required',
            ],
            'status' => [
                'required',
            ],
            'photo' => [
                'required',
            ],
        ];
    }
}
