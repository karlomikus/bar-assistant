<x-mail::message>
# {{ __('Reset your password') }}

{{ __('You are receiving this email because we received a password reset request for your account.') }}

{{ __('If you did not request a password reset, no further action is required.') }}

<x-mail::button :url="$token">
{{ __('Click here to reset your password') }}
</x-mail::button>

</x-mail::message>
