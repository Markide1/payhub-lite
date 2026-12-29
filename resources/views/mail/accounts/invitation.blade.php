@component('mail::message')
# You're invited to {{ config('payhub.brand') }}

You have been invited to manage **{{ $merchantName }}** on {{ config('payhub.brand') }}.

Create your account with the button below. You will choose your name and a password. The link works once and expires in {{ $hours }} hours.

@component('mail::button', ['url' => $url])
Create my account
@endcomponent

If you were not expecting this invitation, you can ignore this email.

Thanks,<br>
{{ config('payhub.brand') }}
@endcomponent
