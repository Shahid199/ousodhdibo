<?php

namespace App\Http\Requests;

use App\Models\OfferCustomer;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreOfferCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('offer_customer_create');
    }

    public function rules()
    {
        return [
            'user_id' => [
                'integer',
                'min:1',
                'required',
            ],
            'offer_rate' => [
                'required',
            ],
            'start_date' => [
                'required',
            ],
            'end_date' => [
                'required',
            ],
        ];
    }
}
