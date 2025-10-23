<?php

namespace App\Http\Requests;

use App\Models\ManufacturingCompany;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\Response;

class MassDestroyManufacturingCompanyRequest extends FormRequest
{
    public function authorize()
    {
        abort_if(Gate::denies('manufacturing_company_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return true;
    }

    public function rules()
    {
        return [
            'ids'   => 'required|array',
            'ids.*' => 'exists:manufacturing_companies,id',
        ];
    }
}
