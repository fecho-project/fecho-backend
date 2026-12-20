<?php

namespace App\Http\Requests\Profile;

use App\Services\Users;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nickname' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (app(Users::class)->nicknameTaken($value, $this->user()->id)) {
                        $fail('Этот ник уже занят - придумайте другой');
                    }
                },
            ],
            'status' => ['sometimes', 'nullable', 'string', 'max:100'],
            'login'    => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('users')->ignore($this->user()->id)
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:20', 'confirmed'],
            'logo_text' => ['nullable', 'string', 'max:24'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nickname'              => 'Никнейм',
            'status'                => 'Статус',
            'login'                 => 'Логин',
            'current_password'      => 'Текущий пароль',
            'password'              => 'Новый пароль',
            'password_confirmation' => 'Подтверждение пароля',
        ];
    }
}