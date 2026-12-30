<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('payhub.brand')) · {{ config('payhub.brand') }}</title>
    <meta name="description" content="@yield('description', 'Take M-PESA and card payments into your own accounts, with clear records for every sale.')">
    <style>
        :root { --ink: #111827; --muted: #4b5563; --brand: #1d4ed8; --soft: #f5f6f8; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: #fff; line-height: 1.55; }
        a { color: var(--brand); }
        .wrap { max-width: 1040px; margin: 0 auto; padding: 0 1.25rem; }
        header.site { border-bottom: 1px solid #e5e7eb; background: #fff; position: sticky; top: 0; z-index: 10; }
        header.site .wrap { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 64px; flex-wrap: wrap; }
        header.site img { height: 36px; width: auto; display: block; }
        nav.site a { color: var(--ink); text-decoration: none; margin-left: 1.25rem; font-size: .95rem; }
        nav.site a:hover { color: var(--brand); }
        .button { display: inline-block; background: var(--brand); color: #fff !important; padding: .7rem 1.1rem; border-radius: .5rem; text-decoration: none; font-weight: 600; border: 0; cursor: pointer; font-size: 1rem; }
        .button.quiet { background: #fff; color: var(--brand) !important; border: 1px solid var(--brand); }
        main { min-height: 60vh; }
        section { padding: 3.5rem 0; }
        section.soft { background: var(--soft); }
        h1 { font-size: clamp(2rem, 4.2vw, 3rem); line-height: 1.15; margin: 0 0 1rem; letter-spacing: -.02em; }
        h2 { font-size: 1.6rem; margin: 0 0 1rem; }
        h3 { font-size: 1.1rem; margin: 0 0 .4rem; }
        p.lead { font-size: 1.15rem; color: var(--muted); max-width: 40rem; }
        .grid { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: .75rem; padding: 1.25rem; }
        .note { background: #fff7ed; border: 1px solid #fdba74; border-radius: .5rem; padding: .75rem 1rem; color: #7c2d12; font-size: .95rem; }
        footer.site { border-top: 1px solid #e5e7eb; padding: 2rem 0; color: var(--muted); font-size: .92rem; }
        footer.site .wrap { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        footer.site a { color: var(--muted); margin-right: 1rem; }
        @media (max-width: 640px) { nav.site a { margin-left: .8rem; } }
    </style>
</head>
<body>
<header class="site">
    <div class="wrap">
        <a href="{{ url('/') }}" aria-label="{{ config('payhub.brand') }} home">
            <img src="{{ asset('images/payhub-logo.png') }}" alt="{{ config('payhub.brand') }}">
        </a>
        <nav class="site">
            <a href="{{ url('/#how') }}">How it works</a>
            <a href="{{ url('/#who') }}">Who it is for</a>
            <a href="{{ url('/#contact') }}">Contact</a>
            <a class="button quiet" href="{{ url('/admin') }}" style="margin-left:1.25rem">Sign in</a>
        </nav>
    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="site">
    <div class="wrap">
        <div>
            <strong>{{ config('payhub.brand') }}</strong> · Payments for businesses in Kenya<br>
            <a href="mailto:{{ config('payhub.support_email') }}">{{ config('payhub.support_email') }}</a>
        </div>
        <div>
            <a href="{{ url('/privacy') }}">Privacy</a>
            <a href="{{ url('/terms') }}">Terms</a>
            <span>© {{ date('Y') }} {{ config('payhub.brand') }}</span>
        </div>
    </div>
</footer>
</body>
</html>
