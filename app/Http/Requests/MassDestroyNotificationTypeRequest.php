<?php

namespace App\Http\Requests;

use App\Models\NotificationType;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\Response;

class MassDestroyNotificationTypeRequest extends FormRequest
{
    public function authorize()
    {
        abort_if(Gate::denies('notificationtype_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return true;
    }

    public function rules()
    {
        return [
            'ids'   => 'required|array',
            'ids.*' => 'exists:banner,id',
        ];
    }
}
