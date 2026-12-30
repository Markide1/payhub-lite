@extends('site.layout')

@section('content')
<section>
    <div class="wrap">
        <h1>Get paid by M-PESA and card, into your own accounts.</h1>
        <p class="lead">Send a payment link to a customer. They pay by M-PESA or card. Every sale is recorded against the order, so you always know what came in and what is still waiting.</p>
        <p>
            <a class="button" href="#contact">Talk to us about access</a>
            <a class="button quiet" href="{{ url('/admin') }}" style="margin-left:.5rem">Sign in</a>
        </p>
        <p style="font-size:.95rem;color:var(--muted)">{{ config('payhub.brand') }} is in early access. Accounts are set up for each business by invitation.</p>
    </div>
</section>

<section class="soft" id="how">
    <div class="wrap">
        <h2>How it works</h2>
        <div class="grid">
            <div class="card"><h3>1. Connect your accounts</h3><p>Link your Paystack account or your M-PESA Till. Your money goes straight to your own account. It never passes through ours.</p></div>
            <div class="card"><h3>2. Send a payment link</h3><p>Create a payment for an order or invoice and send the link. The customer sees the amount and pays by M-PESA prompt, Till or card.</p></div>
            <div class="card"><h3>3. See every sale</h3><p>Paid, waiting and under-review payments are listed per merchant. M-PESA Till statements are matched to the orders they pay for.</p></div>
        </div>
    </div>
</section>

<section id="who">
    <div class="wrap">
        <h2>Who it is for</h2>
        <div class="grid">
            <div class="card"><h3>Shops and cafés</h3><p>Take payment for the till sale, the delivery or the bill, and match the M-PESA statement at the end of the day.</p></div>
            <div class="card"><h3>Service businesses</h3><p>Invoice clients and get a clear record of which invoices are paid, and which need a follow-up.</p></div>
            <div class="card"><h3>Developers and agencies</h3><p>Add payments to a client site through the API, with signed webhooks and a sandbox to test in.</p></div>
        </div>
    </div>
</section>

<section class="soft">
    <div class="wrap">
        <h2>What we do not do</h2>
        <p class="lead">We do not hold your money, pay out your balance, or take a percentage of your sales. Payments settle in your own accounts. We charge for the software and its support.</p>
    </div>
</section>

<section id="contact">
    <div class="wrap">
        <h2>Contact</h2>
        <p>To get access, or to ask about how it works for your business, write to <a href="mailto:{{ config('payhub.support_email') }}">{{ config('payhub.support_email') }}</a>.</p>
        <div class="note">Payhub is not a bank and is not a licensed payment service in Kenya. Before you pay for or use it, please read the terms and talk to your own advisers.</div>
    </div>
</section>
@endsection
