@component('mail::message')
# Your sign-in code

Use this code to finish signing in to {{ config('payhub.brand') }}:

@component('mail::panel')
## {{ $code }}
@endcomponent

The code expires in {{ $minutes }} minutes. Never share it with anyone. We will never ask you for it by phone or chat.

If you did not try to sign in, change your password straight away.

Thanks,<br>
{{ config('payhub.brand') }}
@endcomponent
