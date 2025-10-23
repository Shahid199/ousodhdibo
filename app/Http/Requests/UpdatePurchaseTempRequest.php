<?php

namespace App\Http\Requests;

use App\Models\PurchaseTemp;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdatePurchaseTempRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'dates' => [
                'string',
                'required',
            ],
            'voucher_no' => [
                'string',
                'required',
            ],
            'reference' => [
                'string',
                'required',
            ],
            'supplier_id' => [
                'required',
            ],
            'status' => [
                'required',
            ],
        ];
    }
}
