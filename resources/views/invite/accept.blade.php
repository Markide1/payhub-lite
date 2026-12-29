<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Create your account · {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f5f6f8; margin: 0; color: #1c2430; }
        main { max-width: 26rem; margin: 3rem auto; background: #fff; padding: 2rem; border-radius: .75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        h1 { font-size: 1.25rem; margin: 0 0 .5rem; }
        label { display: block; margin: 1rem 0 .25rem; font-size: .9rem; }
        input { width: 100%; box-sizing: border-box; padding: .65rem; font-size: 1rem; border: 1px solid #c9ced6; border-radius: .4rem; }
        button { width: 100%; margin-top: 1.25rem; padding: .8rem; font-size: 1rem; font-weight: 600; color: #fff; background: #1d4ed8; border: 0; border-radius: .5rem; cursor: pointer; }
        .error { background: #fdecec; padding: .75rem 1rem; border-radius: .5rem; margin: 1rem 0; }
        small { color: #667; }
    </style>
</head>
<body>
<main>
@if ($valid)
    <h1>Create your account</h1>
    <p>You have been invited to manage <strong>{{ $merchant }}</strong> as <strong>{{ $email }}</strong>.</p>

    @if ($errors->any())
        <div class="error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('invitations.accept', ['token' => $token]) }}">
        @csrf
        <label for="name">Your name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="120">

        <label for="password">Choose a password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>

        <label for="password_confirmation">Repeat the password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button type="submit">Create account</button>
    </form>
    <p><small>The link works once. After this you sign in with your email and password, and you will be asked to confirm your email.</small></p>
@else
    <h1>This invitation is not valid</h1>
    <p>It may have been used already, or it has expired. Ask the person who invited you to send a new one.</p>
@endif
</main>
</body>
</html>
