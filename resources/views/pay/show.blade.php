<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Pay {{ $payment->merchant->name }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f5f6f8; margin: 0; color: #1c2430; }
        main { max-width: 28rem; margin: 3rem auto; background: #fff; padding: 2rem; border-radius: .75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        h1 { font-size: 1.1rem; margin: 0 0 .25rem; color: #556; font-weight: 500; }
        .amount { font-size: 2rem; font-weight: 700; margin: .25rem 0 1rem; }
        .note { padding: .75rem 1rem; border-radius: .5rem; background: #eef2ff; }
        .ok { background: #e7f7ec; } .bad { background: #fdecec; }
        small { color: #667; }
    </style>
</head>
<body>
<main>
    <h1>{{ $payment->merchant->name }}</h1>
    <div class="amount">{{ \App\Payments\Services\Money::minor((int) $payment->amount_minor, $payment->currency)->format() }}</div>
    @if ($payment->description)<p>{{ $payment->description }}</p>@endif

    @php($s = $payment->status->value)
    @if ($s === 'SUCCEEDED')
        <p class="note ok">Payment received. Thank you.</p>
    @elseif (in_array($s, ['EXPIRED', 'CANCELLED']))
        <p class="note bad">This payment request is no longer active. Please ask the sender for a new one.</p>
    @elseif ($s === 'REQUIRES_REVIEW')
        <p class="note">We are checking this payment. The sender will confirm it shortly.</p>
    @else
        <p class="note">Payment methods will appear here. This page is ready; checkout is added in the next milestone.</p>
        <p><small>Valid until {{ $payment->expires_at->setTimezone(config('payhub.display_timezone'))->format('j M Y, H:i') }} (Nairobi time)</small></p>
    @endif
    <p><small>Reference {{ $payment->public_id }}</small></p>
</main>
</body>
</html>
