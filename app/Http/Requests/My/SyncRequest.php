<?php

namespace App\Http\Requests\My;

use App\Http\Requests\BaseRequest;

class SyncRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'since' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'since' => 'Курсор',
        ];
    }
}
