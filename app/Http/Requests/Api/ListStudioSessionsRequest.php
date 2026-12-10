<?php

namespace App\Http\Requests\Api;

use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ListStudioSessionsRequest extends FormRequest
{
    public const MAX_DAYS = 31;

    public const DEFAULT_DAYS = 7;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:'.$this->from()->toDateString()],
            'class_type' => ['sometimes', 'integer', 'min:1'],
            'instructor' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->from()->diffInDays($this->to()) >= self::MAX_DAYS) {
                    $validator->errors()->add('to', __('Ask for :days days or fewer at a time.', ['days' => self::MAX_DAYS]));
                }
            },
        ];
    }

    /**
     * The first day asked for, at midnight in the studio's timezone. Defaults to today.
     */
    public function from(): CarbonImmutable
    {
        return $this->localDate('from') ?? CarbonImmutable::now($this->studio()->timezone)->startOfDay();
    }

    /**
     * The last day asked for, included in full. Defaults to a week from the first.
     */
    public function to(): CarbonImmutable
    {
        return $this->localDate('to') ?? $this->from()->addDays(self::DEFAULT_DAYS - 1);
    }

    public function classTypeId(): ?int
    {
        return $this->filled('class_type') ? $this->integer('class_type') : null;
    }

    public function instructorId(): ?int
    {
        return $this->filled('instructor') ? $this->integer('instructor') : null;
    }

    /**
     * The query value as midnight in the studio's timezone, or null if it isn't a real date.
     * Validation reports the bad value; this only has to avoid throwing while rules are built.
     */
    private function localDate(string $key): ?CarbonImmutable
    {
        $value = $this->query($key);

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, $this->studio()->timezone);

        return $date?->toDateString() === $value ? $date : null;
    }

    private function studio(): Studio
    {
        /** @var Studio */
        return $this->route('studio');
    }
}
