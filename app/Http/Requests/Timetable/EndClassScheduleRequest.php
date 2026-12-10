<?php

namespace App\Http\Requests\Timetable;

use App\Models\ClassSchedule;
use App\Models\Studio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EndClassScheduleRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Studio $studio */
        $studio = $this->route('studio');
        /** @var ClassSchedule $schedule */
        $schedule = $this->route('schedule');

        return [
            'ends_on' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$schedule->starts_on->toDateString(),
                'after_or_equal:'.now($studio->timezone)->toDateString(),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var ClassSchedule $schedule */
                $schedule = $this->route('schedule');

                if ($schedule->ends_on !== null) {
                    $validator->errors()->add('ends_on', __('This schedule already has an end date.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_on.after_or_equal' => __("The end date can't be in the past or before the schedule starts."),
        ];
    }
}
