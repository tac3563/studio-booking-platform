<x-mail::message>
# {{ __('Join :studio', ['studio' => $studioName]) }}

@if (! empty($inviterName))
{{ __(':name has invited you to teach at :studio.', ['name' => $inviterName, 'studio' => $studioName]) }}
@else
{{ __("You've been invited to teach at :studio.", ['studio' => $studioName]) }}
@endif

<x-mail::button :url="$acceptUrl">
{{ __('View the invitation') }}
</x-mail::button>

{{ trans_choice('This invitation expires in :count day.|This invitation expires in :count days.', $lifetimeDays) }}

{{ __("If you weren't expecting this, you can ignore this email.") }}
</x-mail::message>
