<?php

namespace App\Http\Requests;

use App\Models\Purchase;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdatePurchaseRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('purchase_edit');
    }

    public function rules()
    {
        return [
            // 'name' => [
            //     'string',
            //     'required',
            // ],
            // 'dates' => [
            //     'string',
            //     'required',
            // ],
            // 'trx_id' => [
            //     'string',
            //     'required',
            // ],
            // 'voucher_no' => [
            //     'string',
            //     'required',
            // ],
            // 'supplier_id' => [
            //     'required',
            // ],
            // 'user_id' => [
            //     'required',
            // ],
            // 'purchase_executive' => [
            //     'required',
            // ],
            // 'amount' => [
            //     'required',
            // ],
            // 'paid' => [
            //     'required',
            // ],
        ];
    }
}
