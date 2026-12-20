<?php

namespace App\Http\Requests\My\Tag;

use App\Http\Requests\BaseRequest;
use App\Models\Tag;
use Illuminate\Http\Response;

abstract class OwnTagRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $tag = $this->route('tag');

        if ($tag === null) {
            return true;
        }

        if ($tag->created_by !== auth()->id()) {
            $this->setAuthorizeResponseError(
                ['message' => 'Тег не найден'],
                Response::HTTP_NOT_FOUND
            );
            return false;
        }

        return true;
    }
}
