@extends('site.layout')

@section('title', 'Create your account')

@section('content')
<section>
    <div class="wrap" style="max-width:460px">
        @if ($valid)
            <h1 style="font-size:1.6rem">Create your account</h1>
            <p>You have been invited to manage <strong>{{ $merchant }}</strong> as <strong>{{ $email }}</strong>.</p>

            @if ($errors->any())
                <p class="note" role="alert">{{ $errors->first() }}</p>
            @endif

            <form method="post" action="{{ route('invitations.accept', ['token' => $token]) }}">
                @csrf
                <p><label for="name"><strong>Your name</strong></label><br>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="120" style="width:100%;padding:.65rem;font-size:1rem;border:1px solid #c9ced6;border-radius:.4rem"></p>

                <p><label for="password"><strong>Choose a password</strong></label><br>
                <input id="password" name="password" type="password" autocomplete="new-password" required style="width:100%;padding:.65rem;font-size:1rem;border:1px solid #c9ced6;border-radius:.4rem"></p>

                <p><label for="password_confirmation"><strong>Repeat the password</strong></label><br>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required style="width:100%;padding:.65rem;font-size:1rem;border:1px solid #c9ced6;border-radius:.4rem"></p>

                <p><button class="button" type="submit" style="width:100%">Create account</button></p>
            </form>
            <p style="font-size:.9rem;color:var(--muted)">The link works once. After this you sign in with your email and password, and confirm your email address.</p>
        @else
            <h1 style="font-size:1.6rem">This invitation is not valid</h1>
            <p>It may have been used already, or it has expired. Ask the person who invited you to send a new one.</p>
        @endif
    </div>
</section>
@endsection
