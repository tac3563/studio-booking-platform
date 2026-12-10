<x-mail::message>
# {{ __("You're booked on :class", ['class' => $className]) }}

{{ __('A place opened up at :studio, so we booked you from the waitlist and used one of your credits.', ['studio' => $studioName]) }}

**{{ $startsAt }}**

<x-mail::button :url="$bookingsUrl">
{{ __('See your bookings') }}
</x-mail::button>

{{ __("Can't make it? Cancel from your bookings so the place goes to the next person.") }}
</x-mail::message>
