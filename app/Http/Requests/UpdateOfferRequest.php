<?php

namespace App\Http\Requests;

use App\Models\Area;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateOfferRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('offer_edit');
    }

    public function rules()
    {
        return [
            'name' => [
                'string',
                'required',
            ],
             'amount' => [
                'required',
            ],
            'discount' => [
                'required',
            ],
            'starting_month' => [
                'required',
            ],
            'status' => [
                'required',
            ],
        ];
    }
}
