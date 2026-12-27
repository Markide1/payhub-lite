# 12. Testing

Tools: Pest, Laravel's HTTP and queue fakes, Larastan (level 6 to start), Pint. Tests run on MySQL (`payhub_lite_test`), not SQLite, because unique and composite keys behave differently.

## Layers

| Layer | What | Examples |
|---|---|---|
| Unit | Pure logic | Money, PhoneNormalizer, Signature verifiers, StateMachine table, StatementParser |
| Feature | HTTP and jobs against the DB | API create payment, hook endpoints, idempotency, webhooks |
| Provider fakes | `Http::fake()` with recorded payloads | Paystack initialize and verify, Daraja token, STK push, STK query |
| Browser (optional) | Pay page smoke | Playwright or Dusk later |
| Manual | Provider sandboxes | Paystack test mode, Daraja sandbox, real KES 1 live test |

## Mandatory scenarios

| # | Scenario | Expected |
|---|---|---|
| 1 | Create payment twice with same key and body | One row, second response flagged replay |
| 2 | Same key, different body | 409 `idempotency_conflict` |
| 3 | Two concurrent creates with same key | One row, no 500 |
| 4 | Paystack hook with invalid signature | 401, stored with `signature_valid = false`, payment unchanged |
| 5 | Paystack hook replayed 5 times | Single success, single merchant webhook |
| 6 | Hook for unknown connection | 404, nothing stored against a merchant |
| 7 | `charge.success` but verify says failed | `REQUIRES_REVIEW`, alert |
| 8 | Verify amount differs from payment | `REQUIRES_REVIEW` |
| 9 | Daraja callback with wrong token | Acknowledged, ignored, logged |
| 10 | Daraja callback success, query failure | `REQUIRES_REVIEW` |
| 11 | Daraja callback arrives twice | Single success |
| 12 | STK cancelled by payer (1032) | Attempt `CANCELLED_BY_PAYER`, payment can retry |
| 13 | STK timeout (1037) then late success | Handled via query, never double success |
| 14 | Two simultaneous success events for one payment | One `success_lock`, one transition |
| 15 | Transition not in the table | Rejected, logged |
| 16 | Payment expiry job | Pending payments past `expires_at` expire, succeeded ones untouched |
| 17 | Late payment after expiry | `REQUIRES_REVIEW`, never auto-success |
| 18 | Till claim with duplicate receipt | Second claim blocked or reviewed |
| 19 | Statement import same file twice | Rejected by hash |
| 20 | Statement row matched exactly | Payment `SUCCEEDED` once |
| 21 | Statement amount differs | `REQUIRES_REVIEW` |
| 22 | Ambiguous matches | `ambiguous`, no auto-confirm |
| 23 | CSV with formula injection and bad encoding | Sanitised, no crash |
| 24 | Merchant A key reading merchant B payment | 404 |
| 25 | Test key touching live connection | Rejected |
| 26 | Outbound webhook to private IP, loopback, redirect | Blocked |
| 27 | Outbound webhook failures | Backoff schedule, then `dead` |
| 28 | Webhook signature verification sample | Matches documented algorithm |
| 29 | Credentials page | No secret in rendered HTML or logs |
| 30 | Status changed outside StateMachine | Architecture test fails the build |
| 31 | STK rate limits | 4th request in window returns 429 |
| 32 | `payment_events` update or delete | Throws |

## Architecture tests (Pest `arch()`)

- Nothing outside `app/Payments/Services/StateMachine*` writes `status` on payments.
- Controllers and Filament classes do not depend on gateway classes.
- No `float` in money classes.
- No file in `app/` over 150 lines (custom test counting lines).

## Fixtures

- `tests/fixtures/paystack/*.json`, `tests/fixtures/daraja/*.json`: recorded sanitised payloads. Update after the M1 spikes.
- `tests/fixtures/till/sample-statement.csv`: sanitised copy of a real export.

## Release gates

All mandatory scenarios pass; Larastan clean; Pint clean; manual sandbox run for each provider; one KES 1 live payment per provider and per merchant; restore drill recorded.

## Run the suite on MySQL, like CI does

`phpunit.xml` defaults to SQLite in memory, which is fast but forgiving: it accepts index names MySQL rejects, and it reports duplicate-key errors with a different code. CI uses MySQL 8.4. Before pushing anything that touches migrations or queries, run once against the Docker database:

```bash
docker compose up -d
export DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE=payhub_lite_test DB_USERNAME=payhub DB_PASSWORD=payhub_secret
php artisan migrate:fresh --force      # the step that fails first when a migration is MySQL-hostile
php artisan test
```

Variables set in the shell override the SQLite lines in `phpunit.xml`. Code that has to work on both drivers should catch `Illuminate\Database\UniqueConstraintViolationException` rather than checking a MySQL error number.

## The architecture suite

`tests/Architecture` holds four rules that scan the source. It must be listed in `phpunit.xml`, otherwise it never runs: `apply-m5.py` adds it, and `php artisan test --testsuite=Architecture` runs it alone.

| Rule | Why |
|---|---|
| No file in `app/` over 150 lines | Keeps classes small and reviewable |
| Payment status is written only by `StateMachine` | One door for every status change |
| No floating point in `app/Payments` | Money is integers |
| Pay and API controllers and Filament classes never touch `App\Payments\Gateways` | They call actions. Inbound hook controllers are exempt because verifying a provider's signature is provider specific |
