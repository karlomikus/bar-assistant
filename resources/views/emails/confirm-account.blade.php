<x-mail::message>
# {{ __('Welcome to Bar Assistant') }}

{{ __('Please confirm your email address by clicking the link below.') }}

<x-mail::button :url="$url">
{{ __('Confirm email address') }}
</x-mail::button>

{{ __('If you did not create an account, no further action is required.') }}
</x-mail::message>
