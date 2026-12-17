# 08. Security

Lite handles other people's money flows and stores their provider credentials. Treat it that way even at small scale.

## Controls

### Credentials and secrets

- Provider credentials use Laravel's `encrypted:array` cast. The key is `APP_KEY`.
- Rotate `APP_KEY` with `APP_PREVIOUS_KEYS` set to the old key, run `php artisan payhub:reencrypt` (to be written), then remove the old key.
- `.env` lives outside the web root on shared hosting. `APP_DEBUG=false` in production.
- Credentials are write-only in Filament: password-type fields, filled only when the operator enters a new value, never rendered on view pages, never in logs. Add a test that loads the connection page and asserts no secret appears in the HTML.
- Do not log request bodies for hooks or provider calls. Store redacted copies only.
- Secret scanning: enable GitHub secret scanning and add a pre-commit hook such as `gitleaks`.
- Never commit real statements. `tests/fixtures/real/` is git-ignored.

### Operator access

- Filament panel behind HTTPS, with login rate limiting.
- Turn on multi-factor authentication for all operators (Filament's built-in MFA if your version has it, otherwise a vetted package). Required before live mode.
- Only operators exist. No merchant logins in v1.
- Sensitive actions need re-authentication (password confirm): create or change credentials, create API key, change payment status by hand, import statements, disable a connection.
- Every manual override requires a reason text and writes to `payment_events` and `audit_logs`.

### API keys

- Format `phk_{mode}_{40 random chars}`. Store only the SHA-256 hash and a short prefix.
- Show once. Revoke instantly. Rotate on request.
- Optional per-key IP allowlist later.
- Compare hashes with `hash_equals`.

### Hooks

- Unknown connection: 404. Invalid signature: store, 401.
- Daraja: token in path, STK query before state change, optional IP allowlist once Safaricom's current ranges are confirmed [R].
- Return `200` fast; process in a queue.
- Never act on callback amounts. Compare with the verified amount.

### Public pay page

- Unguessable payment ids (ULID).
- Rate limits listed in `07-API-AND-WEBHOOKS.md`. These also stop STK spam to a victim's phone.
- CSRF on form posts. Optional Turnstile or hCaptcha on STK and claim forms.
- `Cache-Control: no-store`. No third-party scripts on the page.
- Content Security Policy that only allows self.
- Show the merchant name and amount so the payer can spot a wrong request.
- Cards only through Paystack hosted Checkout.

### Outbound webhooks

- SSRF protection as in `07-API-AND-WEBHOOKS.md`. Add automated tests for loopback, private ranges, DNS rebinding (re-resolve at delivery), redirects.
- Signed with a per-endpoint secret.

### Data

- Mask phone numbers in lists. Full numbers only on the payment detail page.
- Keyed hash of the phone for matching (`HMAC-SHA256`, key in `.env`, not `APP_KEY`).
- Database backups encrypted at rest, offline copy daily.
- Follow retention rules in `03-DATABASE.md`.

### Application hygiene

- `composer audit` and `npm audit` in CI.
- Pin dependencies through `composer.lock`. Review Filament and Laravel upgrade notes before updating.
- Keep PHP, Laravel and Filament patched.
- Disable directory listing, block `/.env`, `/storage`, `/vendor` from the web.

## Threats and mitigations

| Threat | Mitigation |
|---|---|
| Forged provider callback | Connection-scoped URL, signature (Paystack), token plus provider query (Daraja) |
| Double crediting | Unique constraints, `success_lock`, guarded update, idempotent processing |
| Stolen client credentials | Encryption, no read-back, MFA, access logging, rotation runbook |
| Operator account takeover | MFA, re-auth for sensitive actions, login throttling |
| STK spam | Rate limits, caps per phone, optional captcha |
| Fake Till receipt claims | Claim only moves to AWAITING_RECONCILIATION, success needs statement evidence |
| SSRF via webhook URL | Allowlist rules, DNS re-check, no redirects |
| Cross-merchant data access | `merchant_id` global scope on every API query, tests per endpoint |
| Test and live mixing | `mode` on every row, composite FK, key prefix checks |
| CSV formula injection in exports | Prefix cells starting with `= + - @` with `'` |
| Shared hosting neighbours | Strong file permissions, `.env` outside web root, move to VPS before merchant 2 |

## Disclosure

Create a root `SECURITY.md` with a contact email and a promise to respond within 3 business days.
