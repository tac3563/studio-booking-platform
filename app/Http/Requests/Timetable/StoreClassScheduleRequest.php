<?php

namespace App\Http\Requests\Timetable;

use App\Enums\StudioRole;
use App\Models\Studio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassScheduleRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Studio $studio */
        $studio = $this->route('studio');

        return [
            'class_type_id' => [
                'required',
                'integer',
                Rule::exists('class_types', 'id')->where('studio_id', $studio->id),
            ],
            'instructor_id' => [
                'required',
                'integer',
                Rule::exists('studio_user', 'user_id')
                    ->where('studio_id', $studio->id)
                    ->whereIn('role', [StudioRole::Owner->value, StudioRole::Instructor->value]),
            ],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now($studio->timezone)->toDateString()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instructor_id.exists' => __('Choose an owner or instructor of this studio.'),
            'starts_on.after_or_equal' => __("The start date can't be in the past."),
        ];
    }
}
