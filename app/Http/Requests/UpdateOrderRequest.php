<?php

namespace App\Http\Requests;

use App\Models\Order;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateOrderRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('order_edit');
    }

    public function rules()
    {
        return [
            'shop_id' => [
                'required',
                'integer',
            ],
            'amount' => [
                'string',
                'required',
            ],
            'short_quantity' => [
                'string',
                'nullable',
            ],
            'return_quantity' => [
                'string',
                'nullable',
            ],
            'discount' => [
                'string',
                'nullable',
            ],
            'net_pay' => [
                'string',
                'nullable',
            ],
        ];
    }
}
