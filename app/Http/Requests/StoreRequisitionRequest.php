<?php

namespace App\Http\Requests;

use App\Models\Requisition;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreRequisitionRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('requisition_create');
    }

    public function rules()
    {
        return [
            'date' => [
                'string',
                'required',
            ],
            'ordered_product_name' => [
                'string',
                'required',
            ],
            'manufacturing_company' => [
                'string',
                'required',
            ],
            'ordered_quantity' => [
                'string',
                'required',
            ],
            'stock_quantity' => [
                'required',
            ],
            'zero_requisition' => [
                'required',
            ],
            'purchase_price' => [
                'required',
            ],
            'selling_price' => [
                'required',
            ],
        ];
    }
}
