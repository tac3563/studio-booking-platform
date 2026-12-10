<?php

namespace App\Http\Requests\Credits;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GrantCreditsRequest extends FormRequest
{
    public const MAX_CREDITS = 100;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:'.self::MAX_CREDITS],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }
}
