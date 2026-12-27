# 07. API, inbound hooks, outbound webhooks, idempotency

## Merchant API (v1)

Base path `/api/v1`. JSON only. Auth: `Authorization: Bearer phk_test_...` or `phk_live_...`. Mode comes from the key. A test key can never touch live data.

| Method | Path | Purpose |
|---|---|---|
| POST | `/payments` | Create a payment |
| GET | `/payments/{id}` | Fetch one |
| GET | `/payments` | List, cursor pagination, filter by status and `merchant_reference` |
| POST | `/payments/{id}/cancel` | Cancel if not terminal |
| POST | `/payments/{id}/verify` | Ask Payhub to re-check with the provider (rate limited) |

Pay page and public routes (no API key):

| Method | Path | Purpose |
|---|---|---|
| GET | `/pay/{payment_public_id}` | Hosted page |
| POST | `/pay/{payment_public_id}/stk` | Request an STK prompt |
| POST | `/pay/{payment_public_id}/claim` | Submit a Till receipt code |
| POST | `/pay/{payment_public_id}/checkout` | Start Paystack hosted checkout, then redirect (303) to Paystack |
| POST | `/pay/{payment_public_id}/stk` | Send an M-PESA prompt to the payer's phone (Daraja connections), then redirect to the return page |
| GET | `/pay/{payment_public_id}/return` | Where Paystack sends the payer back. Ignores the query string and asks Paystack instead |
| GET | `/pay/{payment_public_id}/status` | JSON status for page polling |

Provider hooks:

| Method | Path |
|---|---|
| POST | `/hooks/paystack/{connection_public_id}` |
| POST | `/hooks/daraja/{connection_public_id}/{callback_token}/stk` (always answers `{"ResultCode":0,"ResultDesc":"Accepted"}`) |

### Create payment request

```json
{
  "amount": 150000,
  "currency": "KES",
  "merchant_reference": "INV-1001",
  "description": "Website maintenance, January",
  "connection": "pcn_01j...",
  "payer": { "name": "Jane Doe", "email": "jane@example.com", "phone": "0712345678" },
  "return_url": "https://client.example/thanks",
  "metadata": { "project": "site-a" }
}
```

`amount` is in minor units (KES cents): `150000` means KES 1,500.00. Whole-shilling rule applies to M-PESA channels. Response `201`:

```json
{
  "data": {
    "id": "pay_01J...",
    "status": "CREATED",
    "amount": 150000,
    "currency": "KES",
    "merchant_reference": "INV-1001",
    "pay_url": "https://payhub.example/pay/pay_01J...",
    "expires_at": "2027-01-10T10:30:00Z"
  }
}
```

### API key scopes

`payments:read` (GET) and `payments:write` (POST, cancel). A key with no scopes set has both.

### Errors

`{"error": {"code": "validation_failed", "message": "...", "fields": {...}}}`

| HTTP | code | When |
|---|---|---|
| 401 | `unauthenticated` | Missing or bad key |
| 403 | `forbidden` | Key scope or merchant suspended |
| 404 | `not_found` | Also used for objects in another merchant or mode |
| 404 | `connection_not_found` | Connection does not belong to this key's merchant and mode |
| 403 | `live_mode_disabled` | Live payments are switched off |
| 403 | `merchant_suspended` | Merchant is suspended |
| 422 | `connection_unavailable` | Connection is disabled, or not verified in live mode |
| 409 | `idempotency_conflict` | Same key, different body |
| 409 | `invalid_state` | Transition not allowed |
| 422 | `validation_failed` | Bad input |
| 429 | `rate_limited` | Includes `Retry-After` |
| 503 | `provider_unavailable` | Provider down |

### Validation rules

- `amount`: integer, minimum 100, maximum set per connection (default KES 150,000 for M-PESA until limits are confirmed [R]).
- `currency`: `KES`.
- `payer.phone`: Kenyan mobile number, normalised.
- `return_url`: HTTPS, host in the merchant's allowlist.
- `metadata`: at most 20 keys, string values, total under 2 KB.
- `merchant_reference`: 1 to 100 characters, `[A-Za-z0-9._:-]`.

## Idempotency

Header `Idempotency-Key` (16 to 100 characters) is required on `POST /payments`.

1. Compute `request_fingerprint = sha256(canonical_json(body))`.
2. Insert the payment with the key. The unique index `(merchant_id, mode, idempotency_key)` decides who wins a race.
3. If the key exists and the fingerprint matches: return the existing payment with `200` and header `Idempotent-Replay: true`.
4. If the fingerprint differs: `409 idempotency_conflict`.
5. Keys are kept as long as the payment exists.

The payment row is the stored response, so no separate cache is needed.

## Inbound hook handling (all providers)

1. Resolve the connection from the path. 
2. Store the raw body and redacted headers in `provider_events` with a dedupe key. A unique violation means "already seen": return `200`.
3. Return `200` within one second. All real work runs in `ProcessProviderEvent`.
4. The job loads the event, finds the attempt by reference or token, asks the provider for the truth, then calls the state machine.
5. Failures retry with backoff (1, 5, 15, 60 minutes), then `failed` and appear on the dashboard.

## Outbound webhooks to merchants

Events: `payment.succeeded`, `payment.failed`, `payment.expired`, `payment.requires_review`, `payment.cancelled`.

Payload:

```json
{
  "id": "evt_01J...",
  "type": "payment.succeeded",
  "created_at": "2027-01-10T10:05:00Z",
  "mode": "live",
  "data": { "payment": { "id": "pay_01J...", "status": "SUCCEEDED", "amount": 150000, "currency": "KES", "merchant_reference": "INV-1001" } }
}
```

Headers:

- `Payhub-Signature: t=1736500000,v1=<hex>` where `v1 = HMAC-SHA256(secret, t + "." + raw_body)`.
- `Payhub-Event-Id: evt_...`

Merchant must verify the signature, reject timestamps older than 5 minutes, and treat `Payhub-Event-Id` as an idempotency key.

Delivery rules:

- Success is any `2xx` within 10 seconds.
- Retry schedule: eight attempts in total, including the first. Delays after each failure: 1, 5, 15, 60 minutes, 6 hours, 24 hours, 24 hours. A failed eighth attempt makes the delivery `dead`.
- Only public HTTPS URLs. Resolve the host at save time and again at delivery; block private, loopback, link-local and metadata ranges; do not follow redirects.
- Operator can replay a delivery from the panel.
- Webhooks are a notification. Merchants should also be able to fetch `GET /payments/{id}`.

## Rate limits

| Route | Limit |
|---|---|
| API | 60 per minute per key and 120 per minute per IP |
| `/pay/*/stk` | 3 per payment, 3 per phone per 10 min, 20 per IP per hour |
| `/pay/*/claim` | 3 per payment, 10 per IP per hour |
| Hooks | 300 per minute per connection (never reject valid provider calls for being busy; queue them) |
