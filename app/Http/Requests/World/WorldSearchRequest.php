<?php

namespace App\Http\Requests\World;

use App\Http\Requests\BaseRequest;

class WorldSearchRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:1', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'Запрос',
        ];
    }
}
