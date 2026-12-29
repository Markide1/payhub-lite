@component('mail::message')
# Confirm your email address

Hello {{ $name }},

Please confirm that this address belongs to you, so we can keep your {{ config('payhub.brand') }} account secure.

@component('mail::button', ['url' => $url])
Confirm email
@endcomponent

If you did not create an account, you can ignore this email.

Thanks,<br>
{{ config('payhub.brand') }}
@endcomponent
