<x-mail::message>
# {{ __("You're booked on :class", ['class' => $className]) }}

**{{ $startsAt }}** {{ __('at :studio', ['studio' => $studioName]) }}
@if (! empty($instructorName))
{{ __('with :name', ['name' => $instructorName]) }}
@endif

{{ __('Cancel before :deadline to get your credit back.', ['deadline' => $refundDeadline]) }}

<x-mail::button :url="$bookingsUrl">
{{ __('See your bookings') }}
</x-mail::button>
</x-mail::message>
