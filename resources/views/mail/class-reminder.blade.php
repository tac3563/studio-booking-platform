<x-mail::message>
# {{ __('See you soon at :studio', ['studio' => $studioName]) }}

{{ __("You're booked on :class:", ['class' => $className]) }}

**{{ $startsAt }}**

<x-mail::button :url="$bookingsUrl">
{{ __('See your bookings') }}
</x-mail::button>

{{ __("Can't make it? Cancelling lets someone on the waitlist take your place.") }}
</x-mail::message>
