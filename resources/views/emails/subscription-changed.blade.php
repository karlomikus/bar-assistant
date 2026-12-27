<x-mail::message>
# {{ __('Subscription updated') }}

{{ __('You have updated your subscription.') }}

@if ($changeType === 'resume')
{{ __('Your subscription is now **resumed**.') }}
@endif

@if ($changeType === 'pause')
{{ __('Your subscription is now **paused**. You can resume it at any time from your profile.') }}
@endif

@if ($changeType === 'cancel')
{{ __('Your subscription is now **canceled**.') }}
@endif
</x-mail::message>
