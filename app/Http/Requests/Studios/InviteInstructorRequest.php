<?php

namespace App\Http\Requests\Studios;

use App\Models\Studio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class InviteInstructorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Studio $studio */
                $studio = $this->route('studio');

                $alreadyInStudio = $studio->members()
                    ->whereRaw('lower(users.email) = ?', [$this->input('email')])
                    ->exists();

                if ($alreadyInStudio) {
                    $validator->errors()->add('email', __('This person is already part of :studio.', ['studio' => $studio->name]));
                }
            },
        ];
    }
}
