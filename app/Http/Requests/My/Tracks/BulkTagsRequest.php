<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class BulkTagsRequest extends BaseRequest
{
    public function rules(): array
    {
        $ownTag = Rule::exists('tags', 'id')->where('created_by', auth()->id());

        return [
            'ids'      => ['required', 'array', 'min:1', 'max:50000'],
            'ids.*'    => ['string'],
            'add'      => ['present', 'array', 'max:50'],
            'add.*'    => ['ulid', 'distinct', $ownTag],
            'remove'   => ['present', 'array', 'max:50'],
            'remove.*' => ['ulid', 'distinct', $ownTag],
        ];
    }

    public function attributes(): array
    {
        return [
            'ids'    => 'Треки',
            'add'    => 'Теги',
            'remove' => 'Теги',
        ];
    }
}
