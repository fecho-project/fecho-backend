<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class BaseRequest extends FormRequest
{
    protected ?array $authorizeErrorContext = null;
    protected ?int $authorizeErrorCode = null;

    protected function setAuthorizeResponseError(array $context, int $code = 403): void
    {
        $this->authorizeErrorContext = $context;
        $this->authorizeErrorCode = $code;
    }

    protected function failedAuthorization(): void
    {
        if ($this->authorizeErrorContext !== null && $this->authorizeErrorCode !== null) {
            throw new HttpResponseException(
                response()->json($this->authorizeErrorContext, $this->authorizeErrorCode)
            );
        }

        parent::failedAuthorization();
    }
}