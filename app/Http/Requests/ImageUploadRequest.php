<?php

namespace App\Http\Requests;

class ImageUploadRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'image_id' => ['required_without:image', 'nullable', 'string', 'exists:images,id'],
            'image' => [
                'required_without:image_id',
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,image/bmp,image/avif',
                'max:15360',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'image' => 'Картинка',
        ];
    }

    public function messages(): array
    {
        return [
            'image.required_without' => 'Картинка не выбрана',
            'image_id.exists' => 'Такой картинки уже нет',
            'image.mimetypes' => 'Нужна картинка: jpg, png, webp, gif, bmp или avif',
            'image.max'       => 'Картинка больше 15 МБ',
        ];
    }
}
