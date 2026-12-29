@component('mail::message')
# Reset your password

Hello {{ $name }},

We received a request to reset the password for your {{ config('payhub.brand') }} account. Use the button below to choose a new password. The link expires in {{ $minutes }} minutes.

@component('mail::button', ['url' => $url])
Reset password
@endcomponent

If you did not ask for this, you can ignore this email. Your password stays the same.

Thanks,<br>
{{ config('payhub.brand') }}
@endcomponent
