<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('payhub.brand') }} · Get paid by M-PESA and card, straight into your own accounts</title>
<meta name="description" content="Payment links, M-PESA Till matching and card checkout, with a clear record of every sale. Your money settles in your own accounts.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script type="importmap">
{ "imports": {
  "three": "https://unpkg.com/three@0.143.0/build/three.module.js",
  "three/examples/jsm/": "https://unpkg.com/three@0.143.0/examples/jsm/"
}}
</script>
<style>
:root{
  --bg:#04060f; --bg-2:#060a18; --ink:#f3f6ff; --muted:#9aa6c4; --muted-2:#6b7796;
  --line:rgba(150,175,230,.12); --line-strong:rgba(150,175,230,.22);
  --accent:#5df0a8; --accent-2:#2fd38a; --accent-ink:#032018;
  --glass:rgba(12,18,38,.55); --glass-2:rgba(16,24,48,.65);
  --radius:18px; --radius-lg:26px; --maxw:1180px;
  --shadow:0 30px 80px -30px rgba(0,0,0,.75);
  --font:'Inter',-apple-system,BlinkMacSystemFont,system-ui,sans-serif;
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:var(--font);color:var(--ink);background:var(--bg);-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility;overflow-x:hidden}
a{color:inherit;text-decoration:none}
html.lenis,html.lenis body{height:auto}
.lenis.lenis-smooth{scroll-behavior:auto !important}
.lenis.lenis-smooth [data-lenis-prevent]{overscroll-behavior:contain}
.lenis.lenis-stopped{overflow:hidden}
[data-reveal]{opacity:0;transform:translateY(26px);transition:opacity .7s cubic-bezier(.22,.7,.2,1),transform .7s cubic-bezier(.22,.7,.2,1);transition-delay:var(--rd,0ms);will-change:opacity,transform}
[data-reveal].in{opacity:1;transform:none}
.planet-canvas{position:fixed;inset:0;width:100vw;height:100vh;display:block;z-index:0;pointer-events:none}
body.no-webgl .planet-canvas{display:none}
body.no-webgl{background:radial-gradient(90% 60% at 70% 0%,#0c1a3d 0%,var(--bg) 60%)}
.page{position:relative;z-index:1}
.section{position:relative;z-index:1;max-width:var(--maxw);margin:0 auto;padding:clamp(80px,12vw,160px) 24px}
.eyebrow{display:inline-block;font-size:12px;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--accent);margin-bottom:18px}
.section-head{max-width:680px;margin:0 auto clamp(48px,6vw,80px);text-align:center}
.section-head h2,.showcase-copy h2,.cta-card h2{font-size:clamp(30px,4.4vw,50px);font-weight:800;line-height:1.05;letter-spacing:-.02em;text-shadow:0 2px 40px rgba(0,0,0,.6)}
.section-head p{margin-top:18px;color:var(--muted);font-size:18px;line-height:1.65;text-shadow:0 1px 24px rgba(0,0,0,.55)}
.btn{display:inline-flex;align-items:center;gap:9px;font-size:15px;font-weight:600;padding:13px 22px;border-radius:999px;border:1px solid transparent;cursor:pointer;transition:transform .18s ease,box-shadow .25s ease,background .2s ease,border-color .2s ease;white-space:nowrap}
.btn svg{width:17px;height:17px}
.btn-primary{color:var(--accent-ink);background:linear-gradient(180deg,var(--accent),var(--accent-2));box-shadow:0 10px 30px -8px rgba(93,240,168,.55),inset 0 1px 0 rgba(255,255,255,.4)}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 16px 38px -8px rgba(93,240,168,.7)}
.btn-outline{color:var(--ink);background:rgba(255,255,255,.04);border-color:var(--line-strong);backdrop-filter:blur(10px)}
.btn-outline:hover{background:rgba(255,255,255,.09);transform:translateY(-2px)}
.btn-ghost{color:var(--ink);background:rgba(255,255,255,.05);border-color:var(--line-strong);padding:9px 18px}
.btn-ghost:hover{background:rgba(255,255,255,.1)}
.ico{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
/* hero */
.hero{position:relative;z-index:1;min-height:100vh;display:flex;flex-direction:column;background:radial-gradient(125% 62% at 50% -10%,rgba(4,6,15,.82) 0%,rgba(4,6,15,.28) 44%,transparent 68%)}
.nav{display:flex;align-items:center;justify-content:space-between;max-width:var(--maxw);width:100%;margin:0 auto;padding:22px 24px}
.brand{display:inline-flex;align-items:center;gap:10px;font-weight:800;font-size:19px;letter-spacing:.02em}
.brand img{height:30px;width:auto;display:block}
.nav-links{display:flex;gap:30px;font-size:14.5px;color:var(--muted)}
.nav-links a:hover{color:var(--ink)}
.hero-inner{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:0 24px;transform:translateY(-10vh)}
.hero-title{font-size:clamp(34px,5.2vw,62px);font-weight:800;line-height:1.04;letter-spacing:-.03em;max-width:16ch;text-shadow:0 2px 50px rgba(0,0,0,.55)}
.hero-title em{font-style:normal;background:linear-gradient(180deg,var(--accent),var(--accent-2));-webkit-background-clip:text;background-clip:text;color:transparent}
.hero-sub{margin-top:24px;max-width:580px;font-size:clamp(16px,2vw,19px);line-height:1.6;color:var(--muted);text-shadow:0 1px 24px rgba(0,0,0,.6)}
.hero-actions{margin-top:38px;display:flex;gap:14px;justify-content:center;flex-wrap:wrap}
.hero-note{margin-top:22px;font-size:13.5px;color:var(--muted-2)}
.built{padding:0 24px clamp(36px,6vw,64px);text-align:center}
.built-label{font-size:12px;letter-spacing:.16em;text-transform:uppercase;color:var(--muted-2)}
.built-row{margin-top:18px;display:flex;flex-wrap:wrap;justify-content:center;gap:clamp(18px,3.5vw,40px)}
.built-row span{font-size:16px;font-weight:700;color:var(--muted-2);opacity:.85}
/* features */
.feature-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.card{position:relative;padding:30px;border-radius:var(--radius);background:var(--glass);border:1px solid var(--line);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);transition:transform .35s ease,border-color .35s ease,background .35s ease;overflow:hidden}
.card::before{content:"";position:absolute;inset:0;background:radial-gradient(120% 120% at 0% 0%,rgba(93,240,168,.08),transparent 45%);opacity:0;transition:opacity .35s ease;pointer-events:none}
.card:hover{transform:translateY(-4px);border-color:var(--line-strong);background:var(--glass-2)}
.card:hover::before{opacity:1}
.card-icon{width:46px;height:46px;border-radius:12px;display:grid;place-items:center;color:var(--accent);background:rgba(93,240,168,.1);border:1px solid rgba(93,240,168,.18);margin-bottom:20px}
.card-icon svg{width:22px;height:22px}
.card h3{font-size:19px;font-weight:700;margin-bottom:10px}
.card p{font-size:15px;color:var(--muted);line-height:1.6}
/* showcase */
.showcase-grid{display:grid;grid-template-columns:1fr 1.05fr;gap:clamp(36px,6vw,72px);align-items:center}
.showcase-copy p{margin-top:20px;color:var(--muted);font-size:17px;line-height:1.65;text-shadow:0 1px 24px rgba(0,0,0,.55)}
.showcase-copy .btn{margin-top:30px}
.dashboard{position:relative;padding:24px;border-radius:var(--radius-lg);background:var(--glass-2);border:1px solid var(--line-strong);box-shadow:var(--shadow);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.dashboard::after{content:"";position:absolute;inset:0;border-radius:inherit;padding:1px;background:linear-gradient(160deg,rgba(93,240,168,.35),transparent 40%);-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;pointer-events:none}
.dash-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}
.dash-top strong{font-size:15px;font-weight:700}
.dash-live{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:var(--accent)}
.dash-live::before{content:"";width:7px;height:7px;border-radius:50%;background:var(--accent);box-shadow:0 0 0 4px rgba(93,240,168,.18)}
.dash-bars{display:flex;align-items:flex-end;gap:10px;height:150px;padding:16px 14px 0;background:rgba(0,0,0,.25);border:1px solid var(--line);border-radius:14px;margin-bottom:22px}
.dash-bar{flex:1;border-radius:6px 6px 3px 3px;background:linear-gradient(180deg,var(--accent),rgba(47,211,138,.25));transform-origin:bottom;animation:grow .9s cubic-bezier(.22,.7,.2,1) both;animation-delay:calc(var(--i)*90ms)}
@keyframes grow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
.dash-rows{display:flex;flex-direction:column;gap:14px}
.dash-row{display:grid;grid-template-columns:150px 1fr;align-items:center;gap:14px;font-size:13.5px;color:var(--muted)}
.dash-track{height:8px;border-radius:999px;background:rgba(255,255,255,.06);overflow:hidden}
.dash-fill{height:100%;width:var(--w);border-radius:999px;background:linear-gradient(90deg,var(--accent-2),var(--accent));animation:fill 1s cubic-bezier(.22,.7,.2,1) both;animation-delay:.3s}
@keyframes fill{from{width:0}to{width:var(--w)}}
.dash-note{margin-top:18px;font-size:12.5px;color:var(--muted-2)}
/* principles */
.stats{margin-top:clamp(56px,8vw,96px);display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.stat{text-align:center;padding:30px 18px;border-radius:var(--radius);background:var(--glass);border:1px solid var(--line);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
.stat-value{font-size:clamp(30px,4vw,44px);font-weight:800;letter-spacing:-.02em;background:linear-gradient(180deg,#fff,var(--accent));-webkit-background-clip:text;background-clip:text;color:transparent}
.stat-label{margin-top:8px;font-size:14px;color:var(--muted);line-height:1.5}
/* cta and footer */
.cta-card{max-width:760px;margin:0 auto;text-align:center;padding:clamp(48px,7vw,80px) clamp(28px,5vw,64px);border-radius:var(--radius-lg);background:radial-gradient(120% 140% at 50% 0%,rgba(93,240,168,.12),transparent 55%),var(--glass-2);border:1px solid var(--line-strong);box-shadow:var(--shadow);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.cta-card p{margin-top:18px;color:var(--muted);font-size:17px;line-height:1.65}
.cta-card .hero-actions{margin-top:34px}
.footer{position:relative;z-index:1;max-width:var(--maxw);margin:0 auto;padding:48px 24px 0;display:flex;justify-content:space-between;gap:48px;flex-wrap:wrap;margin-top:clamp(64px,9vw,110px);border-top:1px solid var(--line)}
.footer-brand{max-width:340px}
.footer-brand p{margin-top:14px;color:var(--muted);font-size:14.5px;line-height:1.6}
.footer-cols{display:flex;gap:clamp(32px,6vw,80px);flex-wrap:wrap}
.footer-cols h4{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted-2);font-weight:600;margin-bottom:14px}
.footer-cols a{display:block;font-size:14.5px;color:var(--muted);margin-bottom:10px}
.footer-cols a:hover{color:var(--ink)}
.copyright{position:relative;z-index:1;text-align:center;margin:56px auto 40px;font-size:13px;color:var(--muted-2);padding:0 24px}
.copyright small{display:block;margin-top:8px;font-size:12px}
/* responsive */
@media (max-width:980px){
  .feature-grid{grid-template-columns:repeat(2,1fr)}
  .showcase-grid{grid-template-columns:1fr;text-align:center}
  .showcase-copy p{margin-left:auto;margin-right:auto}
  .stats{grid-template-columns:repeat(2,1fr)}
}
@media (max-width:720px){
  .nav-links{display:none}
  .nav{padding:18px 20px}
  .section{padding:clamp(64px,16vw,110px) 20px}
}
@media (max-width:560px){
  .feature-grid{grid-template-columns:1fr}
  .dash-row{grid-template-columns:110px 1fr}
  .hero-actions .btn{flex:1;justify-content:center}
  .cta-card{padding:40px 22px}
}
@media (max-width:380px){ .stats{grid-template-columns:1fr} }
@media (prefers-reduced-motion:reduce){
  [data-reveal]{opacity:1;transform:none;transition:none}
  .dash-bar,.dash-fill{animation:none}
  html{scroll-behavior:auto}
}
</style>
</head>
<body>
<canvas class="planet-canvas" aria-hidden="true"></canvas>
<div id="scene-config" data-assets="{{ rtrim((string) config('payhub.home_assets_url'), '/') }}" hidden></div>

<div class="page" id="top">
<header class="hero">
  <nav class="nav">
    <a class="brand" href="{{ url('/') }}" aria-label="{{ config('payhub.brand') }} home">
      <img src="{{ asset('images/payhub-logo.png') }}" alt="{{ config('payhub.brand') }}">
    </a>
    <div class="nav-links">
      <a href="#features">Features</a>
      <a href="#how">How it works</a>
      <a href="#who">Who it is for</a>
      <a href="#contact">Contact</a>
    </div>
    <a class="btn btn-ghost" href="{{ url('/admin') }}">Sign in</a>
  </nav>

  <div class="hero-inner">
    <h1 class="hero-title" data-reveal style="--rd:60ms">Get paid by M-PESA and card, straight into <em>your own accounts</em></h1>
    <p class="hero-sub" data-reveal style="--rd:180ms">Send a payment link. Your customer pays by M-PESA prompt, Till or card. Every sale is recorded against its order, and your money settles in your own account, never ours.</p>
    <div class="hero-actions" data-reveal style="--rd:300ms">
      <a class="btn btn-primary" href="mailto:{{ config('payhub.support_email') }}?subject=Request%20access">Request access
        <svg class="ico" viewBox="0 0 24 24" style="stroke-width:2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>
      <a class="btn btn-outline" href="{{ url('/admin') }}">Sign in</a>
    </div>
    <p class="hero-note" data-reveal style="--rd:360ms">{{ config('payhub.brand') }} is in early access. Accounts are set up for each business by invitation.</p>
  </div>

  <div class="built" data-reveal style="--rd:420ms">
    <div class="built-label">Built for</div>
    <div class="built-row">
      <span>Shops</span><span>Cafés</span><span>Service businesses</span><span>Developers</span>
    </div>
  </div>
</header>

<section class="section" id="features">
  <div class="section-head" data-reveal>
    <span class="eyebrow">What it does</span>
    <h2>Everything from the first payment to the last receipt</h2>
    <p>Payment links, M-PESA matching, card checkout and clear records in one place. Built to be checked, not trusted.</p>
  </div>
  <div class="feature-grid">
    <div class="card" data-reveal style="--rd:0ms"><div class="card-icon"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="15" y="15" width="6" height="6" rx="1.5"/><path d="M6 9v3a3 3 0 0 0 3 3h3"/></svg></div><h3>Payment links</h3><p>Send a link for an order or invoice. The customer pays by M-PESA prompt, Till or card.</p></div>
    <div class="card" data-reveal style="--rd:90ms"><div class="card-icon"><svg class="ico" viewBox="0 0 24 24"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 16v-4"/><path d="M13 16V8"/><path d="M18 16v-7"/></svg></div><h3>Live status</h3><p>Every payment is paid, waiting, under review or closed. No guessing from the bank statement.</p></div>
    <div class="card" data-reveal style="--rd:180ms"><div class="card-icon"><svg class="ico" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><h3>Till matching</h3><p>M-PESA Till statements are matched to the orders they pay for. A person decides anything unclear.</p></div>
    <div class="card" data-reveal style="--rd:270ms"><div class="card-icon"><svg class="ico" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/></svg></div><h3>Instant M-PESA prompts</h3><p>The customer's phone shows a PIN prompt within seconds, and the result is confirmed before it counts.</p></div>
    <div class="card" data-reveal style="--rd:360ms"><div class="card-icon"><svg class="ico" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg></div><h3>Checked, never assumed</h3><p>Every result is confirmed with the provider. A payer's claim alone never marks a sale as paid.</p></div>
    <div class="card" data-reveal style="--rd:450ms"><div class="card-icon"><svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z"/></svg></div><h3>Webhooks and API</h3><p>Signed webhooks tell your system what happened, with retries. Try everything in the sandbox first.</p></div>
  </div>
</section>

<section class="section" id="how">
  <div class="showcase-grid">
    <div class="showcase-copy" data-reveal>
      <span class="eyebrow">Your sales, at a glance</span>
      <h2>See what is paid and what is still waiting</h2>
      <p>Each business sees its own sales: paid, waiting for a statement, under review. Nothing counts as paid until the provider confirms it.</p>
      <a class="btn btn-primary" href="#who">Who it is for
        <svg class="ico" viewBox="0 0 24 24" style="stroke-width:2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>
    </div>
    <div class="dashboard" data-reveal style="--rd:160ms">
      <div class="dash-top"><strong>Payments · example week</strong><span class="dash-live">Live</span></div>
      <div class="dash-bars">
        <div class="dash-bar" style="height:62%;--i:0"></div>
        <div class="dash-bar" style="height:88%;--i:1"></div>
        <div class="dash-bar" style="height:47%;--i:2"></div>
        <div class="dash-bar" style="height:95%;--i:3"></div>
        <div class="dash-bar" style="height:71%;--i:4"></div>
        <div class="dash-bar" style="height:80%;--i:5"></div>
        <div class="dash-bar" style="height:58%;--i:6"></div>
      </div>
      <div class="dash-rows">
        <div class="dash-row"><span>Paid</span><div class="dash-track"><div class="dash-fill" style="--w:90%"></div></div></div>
        <div class="dash-row"><span>Waiting for statement</span><div class="dash-track"><div class="dash-fill" style="--w:48%"></div></div></div>
        <div class="dash-row"><span>Under review</span><div class="dash-track"><div class="dash-fill" style="--w:14%"></div></div></div>
        <div class="dash-row"><span>Refunded</span><div class="dash-track"><div class="dash-fill" style="--w:6%"></div></div></div>
      </div>
      <p class="dash-note">Illustration only, not real figures.</p>
    </div>
  </div>

  <div class="stats">
    <div class="stat" data-reveal style="--rd:0ms"><div class="stat-value">0</div><div class="stat-label">shillings held by {{ config('payhub.brand') }}</div></div>
    <div class="stat" data-reveal style="--rd:80ms"><div class="stat-value">3</div><div class="stat-label">ways to pay: M-PESA prompt, Till or card</div></div>
    <div class="stat" data-reveal style="--rd:160ms"><div class="stat-value">8</div><div class="stat-label">delivery attempts for each webhook</div></div>
    <div class="stat" data-reveal style="--rd:240ms"><div class="stat-value">100%</div><div class="stat-label">of payments confirmed with the provider before they count as paid</div></div>
  </div>
</section>

<section class="section" id="who">
  <div class="section-head" data-reveal>
    <span class="eyebrow">Who it is for</span>
    <h2>Built for businesses that take money every day</h2>
    <p>Shops and cafés that match their till and M-PESA. Service businesses that invoice. Developers who build payments into a client's site.</p>
  </div>
  <div class="feature-grid">
    <div class="card" data-reveal style="--rd:0ms"><h3>Shops and cafés</h3><p>Take payment for the sale, the delivery or the bill, and match the M-PESA statement at the end of the day.</p></div>
    <div class="card" data-reveal style="--rd:90ms"><h3>Service businesses</h3><p>Invoice clients and see which invoices are paid and which need a follow-up.</p></div>
    <div class="card" data-reveal style="--rd:180ms"><h3>Developers and agencies</h3><p>Add payments to a client's site through the API, with signed webhooks and a sandbox to test in.</p></div>
  </div>
</section>

<section class="section" id="principles">
  <div class="section-head" data-reveal>
    <span class="eyebrow">What we do not do</span>
    <h2>We never hold your money</h2>
    <p>Payments settle in your own M-PESA Till or Paystack account. We charge for the software and its support, not a cut of your sales.</p>
  </div>
</section>

<section class="section" id="contact">
  <div class="cta-card" data-reveal>
    <span class="eyebrow">Ready when you are</span>
    <h2>Put your payments in order</h2>
    <p>Access is by invitation while we are in early access. Tell us about your business and we will set up your account.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="mailto:{{ config('payhub.support_email') }}?subject=Request%20access">Request access
        <svg class="ico" viewBox="0 0 24 24" style="stroke-width:2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>
      <a class="btn btn-outline" href="{{ url('/admin') }}">Sign in</a>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="footer-brand">
    <a class="brand" href="{{ url('/') }}"><img src="{{ asset('images/payhub-logo.png') }}" alt="{{ config('payhub.brand') }}"></a>
    <p>Payments for businesses in Kenya. Early access.</p>
  </div>
  <div class="footer-cols">
    <div>
      <h4>Product</h4>
      <a href="#features">Features</a>
      <a href="#how">How it works</a>
      <a href="#who">Who it is for</a>
    </div>
    <div>
      <h4>Company</h4>
      <a href="mailto:{{ config('payhub.support_email') }}">Contact</a>
    </div>
    <div>
      <h4>Legal</h4>
      <a href="{{ url('/privacy') }}">Privacy</a>
      <a href="{{ url('/terms') }}">Terms</a>
    </div>
  </div>
</footer>
<div class="copyright">
  © <span id="year">{{ date('Y') }}</span> {{ config('payhub.brand') }}. All rights reserved.
  <small>{{ config('payhub.brand') }} is not a bank or a licensed payment service in Kenya. Read the terms before you use it.</small>
</div>
</div>

@verbatim
<script type="module">
import * as THREE from 'three';
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/examples/jsm/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/examples/jsm/postprocessing/UnrealBloomPass.js';
import { ShaderPass } from 'three/examples/jsm/postprocessing/ShaderPass.js';
import { GammaCorrectionShader } from 'three/examples/jsm/shaders/GammaCorrectionShader.js';
import { CopyShader } from 'three/examples/jsm/shaders/CopyShader.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import Lenis from 'https://unpkg.com/lenis@1.3.23/dist/lenis.mjs';

const ASSET_BASE = document.getElementById('scene-config').dataset.assets;
const A = {
  PLANET_GLB: ASSET_BASE + '/planet.glb',
  PLANET_LIGHTS_GLB: ASSET_BASE + '/planet-lights.glb',
  PLANET_CLOUDS_PNG: ASSET_BASE + '/planet-clouds.png',
};

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- reveal on scroll (always runs, works without WebGL) ---------- */
const revealEls = document.querySelectorAll('[data-reveal]');
if (reduceMotion || !('IntersectionObserver' in window)) {
  revealEls.forEach((el) => el.classList.add('in'));
} else {
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
  }, { threshold: 0.18, rootMargin: '0px 0px -8% 0px' });
  revealEls.forEach((el) => io.observe(el));
}
document.getElementById('year').textContent = new Date().getFullYear();

/* ---------- WebGL scene: skipped for reduced motion or when WebGL is missing ---------- */
const canvas = document.querySelector('.planet-canvas');
const hasWebGL = (() => { try { const c = document.createElement('canvas'); return !!(c.getContext('webgl') || c.getContext('experimental-webgl')); } catch (e) { return false; } })();
if (reduceMotion || !hasWebGL) {
  document.body.classList.add('no-webgl');
} else {
  startScene();
}

function startScene() {
const CONFIG = {
  rimColor:'#c1faff', rimPower:2.4, nightLights:10, terrainDepth:0.33, terrainShade:1.3,
  oceanGlint:0.45, oceanDeep:0.12, oceanFlow:3, oceanFlowSpeed:0.8, oceanFlowScale:2.1,
  glowColor:'#3a6cff', glowIntensity:3.35, planetRadius:1.95, spin:0.03, initRotation:2.07,
  tilt:0.37, autoRotate:0,
  cloud1Height:1.005, cloud1Opacity:0.6, cloud1Spin:0.06,
  cloud2Height:1.03, cloud2Opacity:0.5, cloud2Spin:0.14,
  cloud3Height:1.075, cloud3Opacity:0.5, cloud3Spin:0.1,
  bgColor:'#040a1e', flameColor:'#3a6cff', flameColor2:'#c1faff', flameAmt:0.15,
  atmoColor:'#9fc4ff', atmoCount:320, atmoSize:22, atmoSpeed:0.8,
  starColor:'#cfe0ff', starCount:1400, starSize:1.6, starFlicker:1,
  markerColor:'#ffd27a', markerCount:60, markerSize:16, markerSpeed:0.5,
};
const LAYERS = { NONE:0, TORUS_SCENE:1, BLOOM_SCENE:2, ENTIRE_SCENE:3 };

const Lerp = (a, b, t) => a + (b - a) * t;
const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
const hexToVec3 = (hex) => { const c = new THREE.Color(hex); return new THREE.Vector3(c.r, c.g, c.b); };
const sample = (stops, p) => {
  for (let i = 0; i < stops.length - 1; i++) {
    const a = stops[i], b = stops[i + 1];
    if (p <= b.p) { const t = clamp((p - a.p) / (b.p - a.p), 0, 1); const s = t * t * (3 - 2 * t); return a.v + (b.v - a.v) * s; }
  }
  return stops[stops.length - 1].v;
};

const SNOISE = `
vec4 permute(vec4 x){return mod(((x*34.0)+1.0)*x, 289.0);}
vec4 taylorInvSqrt(vec4 r){return 1.79284291400159 - 0.85373472095314 * r;}
float snoise(vec3 v){
  const vec2 C = vec2(1.0/6.0, 1.0/3.0); const vec4 D = vec4(0.0, 0.5, 1.0, 2.0);
  vec3 i = floor(v + dot(v, C.yyy)); vec3 x0 = v - i + dot(i, C.xxx);
  vec3 g = step(x0.yzx, x0.xyz); vec3 l = 1.0 - g;
  vec3 i1 = min(g.xyz, l.zxy); vec3 i2 = max(g.xyz, l.zxy);
  vec3 x1 = x0 - i1 + 1.0 * C.xxx; vec3 x2 = x0 - i2 + 2.0 * C.xxx; vec3 x3 = x0 - 1.0 + 3.0 * C.xxx;
  i = mod(i, 289.0);
  vec4 p = permute(permute(permute(i.z + vec4(0.0, i1.z, i2.z, 1.0)) + i.y + vec4(0.0, i1.y, i2.y, 1.0)) + i.x + vec4(0.0, i1.x, i2.x, 1.0));
  float n_ = 1.0/7.0; vec3 ns = n_ * D.wyz - D.xzx;
  vec4 j = p - 49.0 * floor(p * ns.z *ns.z);
  vec4 x_ = floor(j * ns.z); vec4 y_ = floor(j - 7.0 * x_);
  vec4 x = x_ *ns.x + ns.yyyy; vec4 y = y_ *ns.x + ns.yyyy; vec4 h = 1.0 - abs(x) - abs(y);
  vec4 b0 = vec4(x.xy, y.xy); vec4 b1 = vec4(x.zw, y.zw);
  vec4 s0 = floor(b0)*2.0 + 1.0; vec4 s1 = floor(b1)*2.0 + 1.0; vec4 sh = -step(h, vec4(0.0));
  vec4 a0 = b0.xzyw + s0.xzyw*sh.xxyy; vec4 a1 = b1.xzyw + s1.xzyw*sh.zzww;
  vec3 p0 = vec3(a0.xy,h.x); vec3 p1 = vec3(a0.zw,h.y); vec3 p2 = vec3(a1.xy,h.z); vec3 p3 = vec3(a1.zw,h.w);
  vec4 norm = taylorInvSqrt(vec4(dot(p0,p0), dot(p1,p1), dot(p2, p2), dot(p3,p3)));
  p0 *= norm.x; p1 *= norm.y; p2 *= norm.z; p3 *= norm.w;
  vec4 m = max(0.5 - vec4(dot(x0,x0), dot(x1,x1), dot(x2,x2), dot(x3,x3)), 0.0); m = m * m;
  return 42.0 * dot(m*m, vec4(dot(p0,x0), dot(p1,x1), dot(p2,x2), dot(p3,x3)));
}`;

/* ---------- renderer, scene, camera ---------- */
const renderer = new THREE.WebGL1Renderer({ canvas, antialias: true });
renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
renderer.setSize(window.innerWidth, window.innerHeight, false);
renderer.outputEncoding = THREE.sRGBEncoding;
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.VSMShadowMap;

const scene = new THREE.Scene();
scene.background = new THREE.Color(0x000000);
const camera = new THREE.PerspectiveCamera(40, window.innerWidth / window.innerHeight, 0.1, 200);
camera.position.set(0, 0, 8);
camera.layers.enable(LAYERS.TORUS_SCENE);
camera.layers.enable(LAYERS.BLOOM_SCENE);
camera.layers.enable(LAYERS.ENTIRE_SCENE);
scene.add(camera);

const ambient = new THREE.AmbientLight(0xffffff, 1.8);
const sun = new THREE.DirectionalLight(0xffffff, 0.8);
sun.position.set(0, 10, 2);
ambient.layers.set(LAYERS.ENTIRE_SCENE);
sun.layers.set(LAYERS.ENTIRE_SCENE);
scene.add(ambient, sun);

const size = () => new THREE.Vector2(window.innerWidth, window.innerHeight);

/* ---------- final composite pass (background + corner flame) ---------- */
const FinalPass = {
  uniforms: {
    iTime:{value:0}, tDiffuse:{value:null}, torusTexture:{value:null}, bloomTexture:{value:null}, haloTexture:{value:null},
    uBg:{value:hexToVec3(CONFIG.bgColor)}, uFlameA:{value:hexToVec3(CONFIG.flameColor)},
    uFlameB:{value:hexToVec3(CONFIG.flameColor2)}, uFlameAmt:{value:CONFIG.flameAmt},
  },
  vertexShader: `varying vec2 vUv; void main(){ vUv = uv; gl_Position = vec4(position, 1.0); }`,
  fragmentShader: `
    uniform float iTime; uniform sampler2D tDiffuse; uniform sampler2D bloomTexture; uniform sampler2D torusTexture; uniform sampler2D haloTexture;
    uniform vec3 uBg; uniform vec3 uFlameA; uniform vec3 uFlameB; uniform float uFlameAmt;
    varying vec2 vUv;
    vec3 warp3d(vec3 pos, float t){ float curv=.8,a=1.9,b=0.7; pos*=2.;
      pos.x+=curv*sin(t+a*pos.y)+t*b; pos.y+=curv*cos(t+a*pos.x);
      pos.y+=curv*sin(t+a*pos.z)+t*b; pos.z+=curv*cos(t+a*pos.y);
      pos.z+=curv*sin(t+a*pos.x)+t*b; pos.x+=curv*cos(t+a*pos.z);
      return 0.5+0.5*cos(pos.xyz+vec3(1,2,4)); }
    void main(){
      vec2 uv = 2.*vUv - 1.;
      vec3 w = pow(warp3d(vec3(uv.x, sin(uv.y), uv.y), iTime*1.5), vec3(1.5));
      vec3 flame = 1.5*uFlameA*w.x; flame*=w.y; flame += uFlameB*w.z;
      flame *= smoothstep(0.25, 1., abs(uv.y));
      float md = smoothstep(-0.7, 1., -uv.y*uv.x); flame *= md*md;
      vec3 bg = uBg * (1.0 - 0.4 * length(uv));
      vec3 halo = texture2D(haloTexture, vUv).xyz;
      gl_FragColor = vec4(bg + flame*uFlameAmt + texture2D(bloomTexture, vUv).xyz + texture2D(torusTexture, vUv).xyz + texture2D(tDiffuse, vUv).xyz + halo, 1.);
    }`,
};

/* ---------- three composers ---------- */
const torusComposer = new EffectComposer(renderer);
torusComposer.renderToScreen = false;
torusComposer.addPass(new RenderPass(scene, camera));
torusComposer.addPass(new ShaderPass(GammaCorrectionShader));
torusComposer.addPass(new UnrealBloomPass(size(), 0.22, 0.2, 0));
torusComposer.addPass(new ShaderPass(CopyShader));

const bloomComposer = new EffectComposer(renderer);
bloomComposer.renderToScreen = false;
bloomComposer.addPass(new RenderPass(scene, camera));
bloomComposer.addPass(new UnrealBloomPass(size(), 0.5, 0.6, 0));
bloomComposer.addPass(new ShaderPass(GammaCorrectionShader));

const finalComposer = new EffectComposer(renderer);
finalComposer.addPass(new RenderPass(scene, camera));
const finalPass = new ShaderPass(FinalPass);
finalComposer.addPass(finalPass);
finalPass.uniforms.bloomTexture.value = bloomComposer.renderTarget1.texture;
finalPass.uniforms.torusTexture.value = torusComposer.renderTarget1.texture;

/* ---------- controls: the page scrolls, the planet only turns ---------- */
const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;
controls.dampingFactor = 0.06;
controls.enablePan = false;
controls.enabled = false;
controls.autoRotate = true;
controls.autoRotateSpeed = CONFIG.autoRotate;
controls.minDistance = 3.5;
controls.maxDistance = 16;
controls.target.set(0, 0, 0);

/* ---------- scene hierarchy ---------- */
const worldGroup = new THREE.Group();
const planetGroup = new THREE.Group();
const cloudGroup = new THREE.Group();
planetGroup.rotation.z = CONFIG.tilt;
cloudGroup.rotation.z = CONFIG.tilt;
cloudGroup.visible = false;
worldGroup.add(planetGroup, cloudGroup);
scene.add(worldGroup);

/* ---------- atmosphere halo (billboard) ---------- */
const glowMat = new THREE.ShaderMaterial({
  uniforms: { uGlow:{value:hexToVec3(CONFIG.glowColor)}, uIntensity:{value:CONFIG.glowIntensity} },
  vertexShader: `varying vec2 vUv; void main(){ vUv=uv; gl_Position = projectionMatrix*modelViewMatrix*vec4(position,1.0); }`,
  fragmentShader: `
    uniform vec3 uGlow; uniform float uIntensity; varying vec2 vUv;
    void main(){
      float d = length(vUv - 0.5) * 2.0;
      float a = pow(clamp(1.0 - d, 0.0, 1.0), 2.2);
      gl_FragColor = vec4(uGlow * a * uIntensity, a);
    }`,
  transparent: true, side: THREE.DoubleSide, depthWrite: false, blending: THREE.AdditiveBlending,
});
const glowMesh = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), glowMat);
glowMesh.scale.setScalar(CONFIG.planetRadius * 2.3);
worldGroup.add(glowMesh);

/* ---------- starfield ---------- */
const starGeo = new THREE.BufferGeometry();
{
  const pos = new Float32Array(CONFIG.starCount * 3), seed = new Float32Array(CONFIG.starCount), bright = new Float32Array(CONFIG.starCount);
  for (let i = 0; i < CONFIG.starCount; i++) {
    const u = Math.random() * 2 - 1, th = Math.random() * Math.PI * 2, r = Math.sqrt(1 - u * u);
    pos[i*3] = 90 * r * Math.cos(th); pos[i*3+1] = 90 * u; pos[i*3+2] = 90 * r * Math.sin(th);
    seed[i] = Math.random() * 100; bright[i] = 0.35 + Math.random() * 0.65;
  }
  starGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  starGeo.setAttribute('seed', new THREE.BufferAttribute(seed, 1));
  starGeo.setAttribute('bright', new THREE.BufferAttribute(bright, 1));
}
let starTime = 0;
const starMat = new THREE.ShaderMaterial({
  uniforms: { uTime:{value:0}, uSize:{value:CONFIG.starSize}, uFlicker:{value:CONFIG.starFlicker}, uColor:{value:hexToVec3(CONFIG.starColor)}, uRes:{value:size()} },
  vertexShader: `
    attribute float seed; attribute float bright;
    uniform float uTime; uniform float uSize; uniform float uFlicker; uniform vec2 uRes;
    varying float vTw;
    void main(){
      vec4 mv = modelViewMatrix * vec4(position, 1.0);
      float tw = 0.6 + 0.4 * sin(uTime * uFlicker + seed);
      vTw = bright * tw;
      gl_PointSize = max(uSize * uRes.y / 900.0 * (90.0 / max(-mv.z, 1.0)), 1.0);
      gl_Position = projectionMatrix * mv;
    }`,
  fragmentShader: `
    uniform vec3 uColor; varying float vTw;
    void main(){
      vec2 p = gl_PointCoord - 0.5; float l = length(p); if (l > 0.5) discard;
      float core = smoothstep(0.5, 0.0, l);
      gl_FragColor = vec4(uColor, core * vTw);
    }`,
  transparent: true, depthWrite: false, depthTest: true, blending: THREE.AdditiveBlending,
});
const stars = new THREE.Points(starGeo, starMat);
stars.frustumCulled = false;
scene.add(stars);

/* ---------- ambient motes ---------- */
let planetTime = 0, cloudTime = 0, markerTime = 0;
const moteGeo = new THREE.BufferGeometry();
{
  const pos = new Float32Array(CONFIG.atmoCount * 3), sz = new Float32Array(CONFIG.atmoCount), seed = new Float32Array(CONFIG.atmoCount);
  for (let i = 0; i < CONFIG.atmoCount; i++) {
    pos[i*3] = Math.random()*2-1; pos[i*3+1] = Math.random()*2-1; pos[i*3+2] = Math.random()*2-1;
    sz[i] = CONFIG.atmoSize * (0.4 + Math.random()); seed[i] = Math.random() * 100;
  }
  moteGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  moteGeo.setAttribute('size', new THREE.BufferAttribute(sz, 1));
  moteGeo.setAttribute('seed', new THREE.BufferAttribute(seed, 1));
}
const moteMat = new THREE.ShaderMaterial({
  uniforms: { uTime:{value:0}, uColor:{value:hexToVec3(CONFIG.atmoColor)}, uRes:{value:size()} },
  vertexShader: `
    attribute float size; attribute float seed; uniform float uTime; uniform vec2 uRes;
    varying float vA;
    vec3 warp(vec3 p, float t){ float c=0.9,a=1.9,b=0.02,s=0.05; p*=2.;
      p.x+=c*sin(s*t+a*p.y)+t*b; p.y+=c*cos(s*t+a*p.x); p.y+=c*sin(s*t+a*p.z)+t*b;
      p.z+=c*cos(s*t+a*p.y); p.z+=c*sin(s*t+a*p.x)+t*b; p.x+=c*cos(s*t+a*p.z);
      return cos(p+vec3(1,2,4)); }
    void main(){
      vec3 v = position*4.0 + warp(position, uTime)*1.2;
      vec4 mv = modelViewMatrix * vec4(v, 1.0);
      float r = length(v); float farF = 1.0 - smoothstep(5.0, 6.5, r); float nearF = smoothstep(0.0, 0.5, -mv.z);
      vA = farF * nearF;
      gl_PointSize = size * uRes.y / 900.0 / -mv.z; gl_PointSize = max(gl_PointSize, 1.0);
      gl_Position = projectionMatrix * mv;
    }`,
  fragmentShader: `
    uniform vec3 uColor; varying float vA;
    void main(){ vec2 p = gl_PointCoord - 0.5; float l = length(p); if (l > 0.5) discard;
      float tex = smoothstep(0.5, 0.0, l); gl_FragColor = vec4(uColor * tex, tex * vA * 0.55); }`,
  transparent: true, depthWrite: false, depthTest: false, blending: THREE.AdditiveBlending,
});
const motes = new THREE.Points(moteGeo, moteMat);
motes.frustumCulled = false;
scene.add(motes);
motes.onBeforeRender = () => {
  moteMat.uniforms.uTime.value = performance.now() * 0.001 * CONFIG.atmoSpeed * 8;
  motes.position.copy(camera.position);
  finalPass.uniforms.iTime.value = performance.now() * 0.001 * CONFIG.atmoSpeed * 8;
};

/* ---------- planet and clouds (GLTF, loaded in the background) ---------- */
const dracoLoader = new DRACOLoader();
dracoLoader.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.5/');
const gltfLoader = new GLTFLoader();
gltfLoader.setDRACOLoader(dracoLoader);

const firstMesh = (root) => { let m = null; root.traverse((o) => { if (!m && o.isMesh) m = o; }); return m; };
let planetMesh = null;
let nightTex = null;
let entryStart = null;
const ENTRY_DUR = 1.9, ENTRY_START_Y = -6.5;

const planetMat = (base, nightTexture) => {
  const mat = base.clone();
  mat.metalness = 0; mat.roughness = 1; mat.envMapIntensity = 0;
  const uniforms = {
    time: { value: 0 }, noiseScale: { value: 30 }, speedX: { value: 1.5 }, speedY: { value: 2.0 }, speedZ: { value: 2.5 },
    rimColor: { value: hexToVec3(CONFIG.rimColor) }, rimPower: { value: CONFIG.rimPower },
    nightBlendTexture: { value: nightTexture }, nightLights: { value: CONFIG.nightLights },
    terrainDepth: { value: CONFIG.terrainDepth }, terrainShade: { value: CONFIG.terrainShade },
    oceanGlint: { value: CONFIG.oceanGlint }, oceanDeep: { value: CONFIG.oceanDeep },
    oceanFlow: { value: CONFIG.oceanFlow }, oceanFlowSpeed: { value: CONFIG.oceanFlowSpeed }, oceanFlowScale: { value: CONFIG.oceanFlowScale },
  };
  mat.userData.uniforms = uniforms;
  mat.onBeforeCompile = (shader) => {
    Object.assign(shader.uniforms, uniforms);
    shader.vertexShader = 'varying vec2 vCustomUv;\n' + shader.vertexShader.replace('void main() {', 'void main() {\n  vCustomUv = uv;');
    shader.fragmentShader = `
      uniform float time; uniform float noiseScale; uniform float speedX; uniform float speedY; uniform float speedZ;
      uniform vec3 rimColor; uniform float rimPower; uniform sampler2D nightBlendTexture; uniform float nightLights;
      uniform float terrainDepth; uniform float terrainShade; uniform float oceanGlint; uniform float oceanDeep;
      uniform float oceanFlow; uniform float oceanFlowSpeed; uniform float oceanFlowScale;
      varying vec2 vCustomUv;
      ${SNOISE}
    ` + shader.fragmentShader.replace('#include <dithering_fragment>', `
      #include <dithering_fragment>
      vec3 normalizedNormal = normalize(vNormal);
      vec3 viewDir = normalize(vViewPosition);
      float rim = 1.0 - max(dot(viewDir, normalizedNormal), 0.0);
      rim = pow(rim, rimPower); rim = pow(rim, 1.5); rim *= 0.7;
      vec3 currentColor = gl_FragColor.rgb;
      float blueDom = currentColor.b - max(currentColor.r, currentColor.g);
      float waterMask = clamp(smoothstep(-0.005, 0.03, blueDom), 0.0, 1.0);
      float shimmer = snoise(vec3(vCustomUv.x * noiseScale + time * speedX, vCustomUv.y * noiseScale - time * speedY, time * speedZ));
      gl_FragColor.rgb += waterMask * shimmer * 0.025;
      float fT = time * oceanFlowSpeed * 4.0;
      float fS = 4.0 * oceanFlowScale;
      float warp = snoise(vec3(vCustomUv.x * fS - fT * 0.5, vCustomUv.y * fS + fT * 0.4, fT * 0.5));
      float flow = snoise(vec3(vCustomUv.x * fS * 2.0 + fT * 0.6 + warp, vCustomUv.y * fS * 2.0 - fT * 0.5, fT * 0.7));
      flow = warp * 0.6 + flow * 0.4;
      gl_FragColor.rgb += waterMask * flow * 0.12 * oceanFlow;
      gl_FragColor.rgb = mix(gl_FragColor.rgb, vec3(0.01, 0.06, 0.16), waterMask * oceanDeep);
      vec3 finalColor = mix(gl_FragColor.rgb, rimColor, rim);
      gl_FragColor = vec4(finalColor, 1.0);
      vec3 surfPos = -vViewPosition;
      float terrH = dot(texture2D(map, vCustomUv).rgb, vec3(0.299, 0.587, 0.114));
      vec3 sigX = dFdx(surfPos), sigY = dFdy(surfPos);
      vec3 vR1 = cross(sigY, normalizedNormal), vR2 = cross(normalizedNormal, sigX);
      float fDet = dot(sigX, vR1);
      vec3 vGrad = sign(fDet) * (dFdx(terrH) * vR1 + dFdy(terrH) * vR2);
      vec3 bumpedNormal = normalize(abs(fDet) * normalizedNormal - terrainDepth * vGrad);
      vec3 shadeNormal = mix(bumpedNormal, normalizedNormal, waterMask);
      vec3 cityLights = texture2D(nightBlendTexture, vCustomUv).rgb * gl_FragColor.rgb * nightLights;
      vec3 viewSunDir = normalize(vec3(-0.9, 0.18, 0.4));
      float ndl = dot(normalizedNormal, viewSunDir);
      float dayAmt = smoothstep(-0.05, 0.35, ndl);
      float relief = dot(shadeNormal, viewSunDir) - ndl;
      gl_FragColor.rgb *= clamp(1.0 + relief * terrainShade * dayAmt, 0.55, 1.6);
      float nightFactor  = smoothstep(0.18, -0.30, ndl);
      float lightsFactor = smoothstep(0.30, -0.35, ndl);
      gl_FragColor.rgb = mix(gl_FragColor.rgb, gl_FragColor.rgb * 0.08, nightFactor);
      gl_FragColor.rgb += cityLights * lightsFactor;
      vec3 halfDir = normalize(viewSunDir + viewDir);
      float ripple = snoise(vec3(vCustomUv * 240.0, time * 4.0));
      float ndh = max(dot(normalizedNormal, halfDir) + ripple * 0.02, 0.0);
      float glint = pow(ndh, 140.0);
      gl_FragColor.rgb += glint * waterMask * dayAmt * oceanGlint * vec3(1.0, 0.97, 0.88);
    `);
  };
  return mat;
};

function centreAndScale(mesh) {
  mesh.geometry.computeBoundingSphere();
  const bs = mesh.geometry.boundingSphere;
  mesh.geometry.translate(-bs.center.x, -bs.center.y, -bs.center.z);
  mesh.geometry.computeBoundingSphere();
  mesh.scale.setScalar(CONFIG.planetRadius / mesh.geometry.boundingSphere.radius);
}

gltfLoader.load(A.PLANET_LIGHTS_GLB, (lg) => {
  const lightMesh = firstMesh(lg.scene);
  nightTex = lightMesh && lightMesh.material ? lightMesh.material.map : null;
  gltfLoader.load(A.PLANET_GLB, (gltf) => {
    const mesh = firstMesh(gltf.scene);
    if (!mesh) return;
    centreAndScale(mesh);
    mesh.material = planetMat(mesh.material, nightTex);
    planetGroup.add(mesh);
    planetMesh = mesh;
    entryStart = performance.now();
    buildMarkers(mesh);
  });
}, undefined, () => {});

const texLoader = new THREE.TextureLoader();
texLoader.load(A.PLANET_CLOUDS_PNG, (tex) => {
  tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
  tex.repeat.set(5, 5);
  const layers = [
    { h: CONFIG.cloud1Height, o: CONFIG.cloud1Opacity, s: 'cloud1Spin', ry: 0.0, phase: 0.0 },
    { h: CONFIG.cloud2Height, o: CONFIG.cloud2Opacity, s: 'cloud2Spin', ry: 2.2, phase: 13.0 },
    { h: CONFIG.cloud3Height, o: CONFIG.cloud3Opacity, s: 'cloud3Spin', ry: 4.3, phase: 27.0 },
  ];
  layers.forEach((layer) => {
    const mat = new THREE.MeshStandardMaterial({ map: tex, transparent: true, depthWrite: false });
    const uniforms = { uTime:{value:0}, noiseScale:{value:20}, uSpeedX:{value:1}, uSpeedY:{value:2}, uSpeedZ:{value:2}, uOpacity:{value:layer.o}, uPhase:{value:layer.phase} };
    mat.onBeforeCompile = (shader) => {
      Object.assign(shader.uniforms, uniforms);
      shader.vertexShader = 'varying vec2 vCloudUv;\n' + shader.vertexShader.replace('void main() {', 'void main() {\n  vCloudUv = uv;');
      shader.fragmentShader = `
        uniform float uTime; uniform float noiseScale; uniform float uSpeedX; uniform float uSpeedY; uniform float uSpeedZ;
        uniform float uOpacity; uniform float uPhase;
        varying vec2 vCloudUv;
        ${SNOISE}
      ` + shader.fragmentShader.replace('#include <dithering_fragment>', `
        #include <dithering_fragment>
        gl_FragColor.rgb = vec3(1.0);
        float cloudNoise = snoise(vec3(vCloudUv.x * noiseScale + uTime * uSpeedX + uPhase, vCloudUv.y * noiseScale - uTime * uSpeedY + uPhase, uTime * uSpeedZ + uPhase));
        float cloudNdv = max(dot(normalize(vNormal), normalize(vViewPosition)), 0.0);
        float cloudEdge = pow(1.0 - cloudNdv, 3.0);
        float cloudMod = mix(cloudNoise, 1.0, cloudEdge);
        float cloudNdl = dot(normalize(vNormal), normalize(vec3(-0.9, 0.18, 0.4)));
        float cloudDay = 1.0 - smoothstep(0.30, -0.30, cloudNdl) * 0.9;
        gl_FragColor.a *= cloudMod * uOpacity * cloudDay;
      `);
    };
    const mesh = new THREE.Mesh(new THREE.SphereGeometry(CONFIG.planetRadius * layer.h, 64, 64), mat);
    mesh.rotation.y = layer.ry;
    mesh.renderOrder = 2;
    mesh.userData = { uniforms, spinKey: layer.s };
    cloudGroup.add(mesh);
  });
  cloudGroup.visible = true;
});

/* ---------- land markers: golden pings sampled on land only ---------- */
function buildMarkers(mesh) {
  try {
    const map = mesh.material.map;
    if (!map || !map.image) return;
    const img = map.image, w = img.width, h = img.height;
    const cv = document.createElement('canvas'); cv.width = w; cv.height = h;
    const ctx = cv.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(img, 0, 0, w, h);
    const data = ctx.getImageData(0, 0, w, h).data;
    const isLand = (u, v) => {
      const x = clamp(Math.floor(u * (w - 1)), 0, w - 1), y = clamp(Math.floor((1 - v) * (h - 1)), 0, h - 1);
      const i = (y * w + x) * 4; const r = data[i], g = data[i+1], b = data[i+2];
      return !(b > r + 6 && b > g + 6);
    };
    const geo = mesh.geometry;
    const pos = geo.attributes.position, uv = geo.attributes.uv;
    const index = geo.index;
    const triCount = index ? index.count / 3 : pos.count / 3;
    const areas = new Float32Array(triCount); let total = 0;
    const idx = (t, k) => (index ? index.getX(t * 3 + k) : t * 3 + k);
    const a = new THREE.Vector3(), b = new THREE.Vector3(), c = new THREE.Vector3();
    for (let t = 0; t < triCount; t++) {
      a.fromBufferAttribute(pos, idx(t,0)); b.fromBufferAttribute(pos, idx(t,1)); c.fromBufferAttribute(pos, idx(t,2));
      const area = b.clone().sub(a).cross(c.clone().sub(a)).length() * 0.5;
      areas[t] = area; total += area;
    }
    const cum = new Float32Array(triCount); let acc = 0;
    for (let t = 0; t < triCount; t++) { acc += areas[t] / total; cum[t] = acc; }
    const pick = () => { const r = Math.random(); let lo = 0, hi = triCount - 1; while (lo < hi) { const m = (lo + hi) >> 1; if (cum[m] < r) lo = m + 1; else hi = m; } return lo; };
    const out = new Float32Array(CONFIG.markerCount * 3), seeds = new Float32Array(CONFIG.markerCount);
    let placed = 0, guard = 0;
    while (placed < CONFIG.markerCount && guard++ < CONFIG.markerCount * 60) {
      const t = pick();
      let u = Math.random(), v = Math.random(); if (u + v > 1) { u = 1 - u; v = 1 - v; }
      const w0 = 1 - u - v;
      const i0 = idx(t,0), i1 = idx(t,1), i2 = idx(t,2);
      const uvx = uv.getX(i0)*w0 + uv.getX(i1)*u + uv.getX(i2)*v;
      const uvy = uv.getY(i0)*w0 + uv.getY(i1)*u + uv.getY(i2)*v;
      if (!isLand(uvx, uvy)) continue;
      const px = pos.getX(i0)*w0 + pos.getX(i1)*u + pos.getX(i2)*v;
      const py = pos.getY(i0)*w0 + pos.getY(i1)*u + pos.getY(i2)*v;
      const pz = pos.getZ(i0)*w0 + pos.getZ(i1)*u + pos.getZ(i2)*v;
      // Markers are children of the planet mesh, so they are placed in its own units, lifted just above the surface.
      const L = Math.hypot(px, py, pz) || 1; const R = mesh.geometry.boundingSphere.radius * 1.012;
      out[placed*3] = px / L * R; out[placed*3+1] = py / L * R; out[placed*3+2] = pz / L * R;
      seeds[placed] = Math.random() * 100; placed++;
    }
    const mGeo = new THREE.BufferGeometry();
    mGeo.setAttribute('position', new THREE.BufferAttribute(out.slice(0, placed*3), 3));
    mGeo.setAttribute('seed', new THREE.BufferAttribute(seeds.slice(0, placed), 1));
    const mMat = new THREE.ShaderMaterial({
      uniforms: { uTime:{value:0}, uColor:{value:hexToVec3(CONFIG.markerColor)}, uSize:{value:CONFIG.markerSize}, uSpeed:{value:CONFIG.markerSpeed}, uRes:{value:size()} },
      vertexShader: `
        attribute float seed; uniform float uSize; uniform vec2 uRes;
        varying float vSeed; varying float vFade;
        void main(){
          vSeed = seed;
          vec4 mv = modelViewMatrix * vec4(position, 1.0);
          vec3 vn = normalize(normalMatrix * normalize(position));
          vec3 vd = normalize(-mv.xyz);
          vFade = smoothstep(0.15, 0.5, dot(vn, vd));
          gl_PointSize = max(uSize * uRes.y / 900.0 * (7.0 / max(-mv.z, 1.0)), 2.0);
          gl_Position = projectionMatrix * mv;
        }`,
      fragmentShader: `
        uniform vec3 uColor; uniform float uTime; uniform float uSpeed;
        varying float vSeed; varying float vFade;
        void main(){
          if (vFade <= 0.001) discard;
          vec2 p = gl_PointCoord - 0.5;
          float d = length(p) * 2.0;
          if (d > 1.0) discard;
          float core = smoothstep(0.30, 0.0, d) * 1.2;
          float ph = fract(uTime * uSpeed + vSeed);
          float ring = smoothstep(0.07, 0.0, abs(d - ph)) * (1.0 - ph);
          gl_FragColor = vec4(uColor, clamp(core + ring, 0.0, 1.0) * vFade);
        }`,
      transparent: true, depthTest: true, depthWrite: false, blending: THREE.AdditiveBlending,
    });
    const markers = new THREE.Points(mGeo, mMat);
    markers.userData.mat = mMat;
    mesh.add(markers);
  } catch (e) {
    // Reading the texture can be blocked by the host. The planet still works without the pings.
  }
}

/* ---------- scroll choreography: the globe enters low and huge, zooms out and swings side to side ---------- */
const STOPS_X = [{p:0,v:0},{p:0.32,v:-3.1},{p:0.64,v:3.2},{p:1,v:0}];
const STOPS_Y = [{p:0,v:-4.5},{p:0.32,v:0.55},{p:0.64,v:0.45},{p:1,v:0.15}];
const STOPS_S = [{p:0,v:2.15},{p:0.32,v:1.0},{p:0.64,v:0.92},{p:1,v:1.12}];
let curP = 0, curX = STOPS_X[0].v, curY = STOPS_Y[0].v, curS = STOPS_S[0].v;
let spinPhase = 0;
worldGroup.position.set(curX, curY, 0);
worldGroup.scale.setScalar(curS);

/* ---------- smooth scroll ---------- */
const lenis = new Lenis({ duration: 1.15, smoothWheel: true, touchMultiplier: 1.5 });

/* ---------- resize ---------- */
function onResize() {
  const w = window.innerWidth, h = window.innerHeight;
  camera.aspect = w / h; camera.updateProjectionMatrix();
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.setSize(w, h, false);
  torusComposer.setSize(w, h); bloomComposer.setSize(w, h); finalComposer.setSize(w, h);
  [starMat, moteMat].forEach((m) => m.uniforms.uRes.value.set(w, h));
}
window.addEventListener('resize', onResize);

/* ---------- frame loop ---------- */
let last = performance.now();
function frame(now) {
  const dt = Math.min(0.05, (now - last) / 1000); last = now;
  lenis.raf(now);
  const span = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
  const pTarget = clamp(window.scrollY / span, 0, 1);
  curP += (pTarget - curP) * Math.min(1, dt * 4.5);
  const sideScale = clamp(window.innerWidth / 1200, 0.5, 1);
  const k = Math.min(1, dt * 3.2);
  curX += (sample(STOPS_X, curP) * sideScale - curX) * k;
  curY += (sample(STOPS_Y, curP) - curY) * k;
  curS += (sample(STOPS_S, curP) - curS) * k;
  let entryY = 0;
  if (entryStart !== null) {
    const t = clamp((now - entryStart) / 1000 / ENTRY_DUR, 0, 1);
    entryY = (ENTRY_START_Y) * (1 - (1 - (1 - t) * (1 - t) * (1 - t)));
    if (t >= 1) entryY = 0;
  }
  worldGroup.position.set(curX, curY + entryY, 0);
  worldGroup.scale.setScalar(curS);
  spinPhase += dt * CONFIG.spin;
  if (planetMesh) planetGroup.rotation.y = CONFIG.initRotation + spinPhase + curP * Math.PI * 1.6;
  cloudGroup.children.forEach((c) => { c.rotation.y += dt * CONFIG[c.userData.spinKey]; });
  planetTime += dt / 12; cloudTime += dt / 20; starTime += dt; markerTime += dt;
  if (planetMesh && planetMesh.material.userData.uniforms) planetMesh.material.userData.uniforms.time.value = planetTime;
  cloudGroup.children.forEach((c) => { c.userData.uniforms.uTime.value = cloudTime; });
  starMat.uniforms.uTime.value = starTime;
  if (planetMesh) planetMesh.children.forEach((c) => { if (c.userData.mat) c.userData.mat.uniforms.uTime.value = markerTime; });
  glowMesh.quaternion.copy(camera.quaternion);
  controls.update();
  camera.layers.set(LAYERS.TORUS_SCENE); torusComposer.render();
  camera.layers.set(LAYERS.BLOOM_SCENE); bloomComposer.render();
  camera.layers.set(LAYERS.ENTIRE_SCENE); finalComposer.render();
  requestAnimationFrame(frame);
}
requestAnimationFrame(frame);
}
</script>
@endverbatim
</body>
</html>
