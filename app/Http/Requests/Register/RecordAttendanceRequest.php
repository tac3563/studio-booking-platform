<?php

namespace App\Http\Requests\Register;

use App\Enums\BookingStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordAttendanceRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Booked undoes a mistaken check-in or no-show.
            'status' => ['required', Rule::enum(BookingStatus::class)->only(BookingStatus::holdingAPlace())],
        ];
    }

    public function status(): BookingStatus
    {
        return BookingStatus::from($this->string('status')->toString());
    }
}
