<?php

namespace App\Http\Requests;

use App\Models\Area;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateOfferCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('offer_customer_edit');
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
