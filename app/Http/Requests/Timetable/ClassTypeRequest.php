<?php

namespace App\Http\Requests\Timetable;

use App\Models\ClassType;
use App\Models\Studio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassTypeRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Studio $studio */
        $studio = $this->route('studio');
        $classType = $this->route('classType');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('class_types', 'name')
                    ->where('studio_id', $studio->id)
                    ->ignore($classType instanceof ClassType ? $classType->id : null),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }
}
