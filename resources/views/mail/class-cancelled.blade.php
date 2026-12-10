<x-mail::message>
# {{ __(':class has been cancelled', ['class' => $className]) }}

{{ __('Sorry, :studio has cancelled :class on :date.', ['studio' => $studioName, 'class' => $className, 'date' => $startsAt]) }}

{{ __("We've refunded your credit, so you can book another class.") }}

<x-mail::button :url="$timetableUrl">
{{ __('See the timetable') }}
</x-mail::button>
</x-mail::message>
