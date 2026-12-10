<?php

namespace App\Http\Requests\Studios;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStudioSettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'cancellation_window_hours' => ['required', 'integer', 'min:0', 'max:168'],
        ];
    }
}
