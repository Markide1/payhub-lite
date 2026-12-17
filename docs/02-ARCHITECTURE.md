# 02. Architecture

## Stack

| Layer | Choice | Notes |
|---|---|---|
| Language and framework | PHP 8.3, Laravel (current stable) | Matches local PHP 8.3.37 |
| Admin UI | Filament 5 (`filament/filament:"^5.0"`) | Operator panel at `/admin` |
| Database | MySQL 8.4 | Docker locally, shared host MySQL in the pilot |
| Queue and cache | Redis locally, `database` driver on shared hosting | Switch with `QUEUE_CONNECTION` |
| Tests | Pest, Larastan, Pint | Run in CI on `devs` and `main` |
| Payer pages | Blade + a little Alpine | No SPA |

One Laravel app, one deploy. No microservices, no separate frontend.

## Modules

All payment code lives under `app/Payments`, not in controllers or Filament classes.

```
app/
  Payments/
    Actions/            One class per use case (CreatePayment, StartStkAttempt, ApplyProviderResult...)
    Contracts/          PaymentGateway interface, StatusMapper
    Data/               Readonly DTOs (PaymentRequest, GatewayResult, NormalizedEvent)
    Enums/              PaymentStatus, AttemptStatus, Provider, Channel, Mode
    Gateways/
      Paystack/         PaystackGateway, PaystackSignature, PaystackStatusMapper
      Daraja/           DarajaStkGateway, DarajaAuth, DarajaCallbackParser
      TillManual/       StatementParser, StatementMatcher
    Services/           StateMachine, Idempotency, PhoneNormalizer, Money, CredentialVault
  Webhooks/
    Inbound/            InboxWriter, InboxProcessor (job)
    Outbound/           Signer, Dispatcher, DeliveryJob
  Http/
    Controllers/Api/    Thin: validate, call an Action, return a Resource
    Controllers/Hooks/  Thin: store raw body, queue processing, return 200
    Controllers/Pay/    Hosted payment page
  Filament/
    Resources/          Tables and forms only; logic calls Actions
    Widgets/
  Models/
  Console/Commands/     payments:expire, payments:reconcile, webhooks:dispatch
```

## Coding rules

- No file over 150 lines. Split when it grows.
- UI separate from logic: Filament resources, Blade views and controllers contain no payment rules. They call an Action or Service and render the result.
- One Action does one thing and has one public method, `handle()`.
- Every status change goes through `StateMachine::transition()`. No `$payment->update(['status' => ...])` anywhere else (enforced by a test that greps `app/`).
- Money is an integer in minor units. Never use float. A `Money` value object formats for display.
- Provider code only talks to the provider. It never touches payment models.

## Flows

### Paystack hosted checkout

```mermaid
sequenceDiagram
  participant M as Merchant / Operator
  participant H as Payhub
  participant P as Paystack
  participant C as Payer
  M->>H: POST /api/v1/payments (Idempotency-Key)
  H-->>M: payment + pay_url
  C->>H: open pay_url
  H->>P: initialize transaction
  P-->>H: authorization_url
  H-->>C: redirect
  C->>P: pays
  P->>H: POST /hooks/paystack/{connection} (signed)
  H->>H: store in inbox, return 200
  H->>P: verify transaction (server-side)
  H->>H: transition to SUCCEEDED
  H->>M: signed webhook payment.succeeded
```

### STK push to a Till through Daraja

```mermaid
sequenceDiagram
  participant C as Payer
  participant H as Payhub
  participant D as Daraja
  C->>H: enter phone on pay page
  H->>D: STK push (callback URL has attempt token)
  D-->>C: PIN prompt on phone
  D->>H: POST /hooks/daraja/{connection}/{token}/stk
  H->>H: store in inbox, return 200
  H->>D: STK query (confirm result)
  H->>H: compare amount, phone, receipt; transition
```

### Manual Till

1. Payer sees the Till number, amount and a payment code.
2. Payer pays at the Till, then enters the M-PESA receipt code on the page.
3. Payment moves to `AWAITING_RECONCILIATION`. It is **not** paid yet.
4. Operator (or merchant staff) uploads the Till statement CSV.
5. Matcher links receipt codes to claimed payments. Exact receipt plus amount match auto-confirms. Anything else goes to review.

## Background work

| Job or command | Frequency | Purpose |
|---|---|---|
| `ProcessProviderEvent` | on demand | Handle an inbox row |
| `payments:expire` | every minute | Expire payments past `expires_at` |
| `payments:reconcile` | every 2 minutes | Query provider for attempts pending longer than the timeout |
| `webhooks:dispatch` | every minute | Send due outbound webhooks |
| `model:prune` | daily | Remove old redacted logs |

Scheduler runs from cron: `* * * * * php /path/artisan schedule:run`. On shared hosting also run `php artisan queue:work --stop-when-empty --max-time=55` from the scheduler.

## Environments

- `local`: Docker MySQL and Redis, provider sandboxes, tunnel for callbacks.
- `production`: live mode only enabled when `PAYHUB_LIVE_MODE_ENABLED=true`.
- Test and live data share one database but never mix: every connection, key, payment and endpoint carries `mode`, and foreign keys include it (see `03-DATABASE.md`).

## Source of truth

| Data | Owner |
|---|---|
| Payment and attempt status | MySQL |
| Whether money actually moved | The provider (Paystack, Safaricom statement) |
| Queued jobs | Redis or the jobs table; losing them must be recoverable by `payments:reconcile` |
