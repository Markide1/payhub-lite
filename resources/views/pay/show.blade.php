<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @if ($confirming)<meta http-equiv="refresh" content="5">@endif
    <title>Pay {{ $payment->merchant->name }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f5f6f8; margin: 0; color: #1c2430; }
        main { max-width: 28rem; margin: 3rem auto; background: #fff; padding: 2rem; border-radius: .75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        h1 { font-size: 1.1rem; margin: 0 0 .25rem; color: #556; font-weight: 500; }
        .amount { font-size: 2rem; font-weight: 700; margin: .25rem 0 1rem; }
        .note { padding: .75rem 1rem; border-radius: .5rem; background: #eef2ff; }
        .ok { background: #e7f7ec; } .bad { background: #fdecec; }
        label { display: block; margin: 1rem 0 .25rem; font-size: .9rem; }
        input[type=email], input[type=tel], input[type=text] { width: 100%; box-sizing: border-box; padding: .65rem; font-size: 1rem; border: 1px solid #c9ced6; border-radius: .4rem; }
        button { width: 100%; margin-top: 1rem; padding: .8rem; font-size: 1rem; font-weight: 600; color: #fff; background: #0a7c5a; border: 0; border-radius: .5rem; cursor: pointer; }
        small { color: #667; } .till { font-size: 1.4rem; font-weight: 700; letter-spacing: .05em; }
    </style>
</head>
<body>
<main>
    <h1>{{ $payment->merchant->name }}</h1>
    <div class="amount">{{ \App\Payments\Services\Money::minor((int) $payment->amount_minor, $payment->currency)->format() }}</div>
    @if ($payment->description)<p>{{ $payment->description }}</p>@endif
    @if (session('notice'))<p class="note ok">{{ session('notice') }}</p>@endif

    @if ($error)<p class="note bad" role="alert">{{ $error }}</p>@endif

    @php($s = $payment->status->value)
    @if ($s === 'SUCCEEDED')
        <p class="note ok">Payment received. Thank you.</p>
    @elseif (in_array($s, ['EXPIRED', 'CANCELLED']))
        <p class="note bad">This payment request is no longer active. Please ask the sender for a new one.</p>
    @elseif ($s === 'REQUIRES_REVIEW')
        <p class="note">We are checking this payment. The sender will confirm it shortly.</p>
    @elseif ($s === 'AWAITING_RECONCILIATION')
        <p class="note">We have your receipt code. The payment is confirmed once it shows on the merchant's M-PESA statement.</p>
    @elseif ($confirming)
        <p class="note">Confirming your payment. @if ($method === 'stk')Check your phone and enter your M-PESA PIN. @endif This page refreshes by itself.</p>
    @elseif ($method === 'paystack')
        <form method="post" action="{{ url('/pay/'.$payment->public_id.'/checkout') }}">
            @csrf
            @unless ($payment->payer_email)
                <label for="email">Email for your receipt</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            @endunless
            <button type="submit">Pay securely</button>
        </form>
        <p><small>You will be taken to Paystack to choose card or M-PESA.</small></p>
    @elseif ($method === 'stk')
        <form method="post" action="{{ url('/pay/'.$payment->public_id.'/stk') }}">
            @csrf
            <label for="phone">M-PESA phone number</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone', $payment->payer_phone) }}" inputmode="numeric" autocomplete="tel" placeholder="0712 345 678" required>
            <button type="submit">Send M-PESA prompt to my phone</button>
        </form>
        <p><small>You will get a prompt on your phone. Enter your M-PESA PIN to pay.</small></p>
    @elseif ($method === 'till')
        <p>Pay with M-PESA, Lipa na M-PESA, Buy Goods:</p>
        <p class="till">Till {{ $tillNumber }}</p>
        <p>Amount: <strong>{{ \App\Payments\Services\Money::minor((int) $payment->amount_minor, $payment->currency)->format() }}</strong></p>
        <p>Then enter the 10 character code from your M-PESA message:</p>
        <form method="post" action="{{ url('/pay/'.$payment->public_id.'/claim') }}">
            @csrf
            <label for="receipt">M-PESA receipt code</label>
            <input id="receipt" type="text" name="receipt" value="{{ old('receipt') }}" maxlength="10" pattern="[A-Za-z0-9]{10}" autocomplete="off" required>
            <label for="claimphone">Phone number you paid from</label>
            <input id="claimphone" type="tel" name="phone" value="{{ old('phone') }}" inputmode="numeric" autocomplete="tel" required>
            <button type="submit">I have paid</button>
        </form>
    @else
        <p class="note">This payment method is not available right now.</p>
    @endif

    @if (! in_array($s, ['SUCCEEDED', 'EXPIRED', 'CANCELLED']))
        <p><small>Valid until {{ $payment->expires_at->setTimezone(config('payhub.display_timezone'))->format('j M Y, H:i') }} (Nairobi time)</small></p>
    @endif
    <p><small>Reference {{ $payment->public_id }}</small></p>
</main>
</body>
</html>
