@component('mail::message')
# You're invited to {{ config('app.name') }}

You have been invited to manage **{{ $merchantName }}** on {{ config('app.name') }}.

Create your account with the button below. You will choose your name and a password. The link works once and expires in {{ $hours }} hours.

@component('mail::button', ['url' => $url])
Create my account
@endcomponent

If you were not expecting this invitation, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
