# Milestone M2a: data layer and domain core

Status: delivered as `payhub-lite-m2a.zip`. No Filament screens, no provider calls, no HTTP routes yet.

## What is in it

| Area | Files |
|---|---|
| Migrations (10 files) | merchants, provider_connections, api_keys, payments, payment_attempts, provider_events, payment_events, webhook tables, till tables, audit_logs |
| Models | Merchant, ProviderConnection, ApiKey, Payment, PaymentAttempt, ProviderEvent, PaymentEvent, WebhookEndpoint, WebhookDelivery, TillStatementImport, TillTransaction, AuditLog; traits `HasPublicId` and `Immutable` |
| Enums | Mode, Provider, Channel, PaymentStatus, AttemptStatus, ActorType |
| Domain services | Money, PhoneNormalizer, PhoneHasher, ApiKeyGenerator, TransitionTable, StateMachine |
| Pure helpers | `PaystackSignature` (legacy verified, timestamped format assumed), `OutboundSigner` |
| Config and seed | `config/payhub.php`, `MerchantSeeder` |
| Tests | 22 unit tests, 19 feature tests, 4 architecture rules |
| Docs corrected | 03, 04, 07, 10 (see "Design changes") |

## Design changes made while building it

1. Composite foreign key is now `(provider_connection_id, merchant_id, mode)`, so a payment cannot point at another merchant's connection, not only at the wrong mode.
2. `merchant_reference` is a plain index, not unique.
3. `EXPIRED` can only move to `REQUIRES_REVIEW`, never straight to `SUCCEEDED`. The earlier table contradicted its own edge-case rules.
4. `PENDING` can move to `REQUIRES_REVIEW` (callback and query disagree, amount mismatch). It was used in the edge cases but missing from the table.
5. Public id prefix for connections is `pcn_`.
6. New `PAYHUB_PHONE_HASH_KEY` setting, separate from `APP_KEY`.

## What was verified here, and what was not

| Check | How | Result |
|---|---|---|
| PHP syntax of every file | `php -l` on PHP 8.3 | Pass |
| Unit tests (22): Money, phone, transition table, signatures, API keys | Run with a small Pest-compatible shim on PHP 8.3 | 22 of 22 pass |
| Architecture rules (4) | Run against the shipped files | 4 of 4 pass |
| Schema constraints (composite FK, idempotency unique, CHECKs, `success_lock`, unique references) | Equivalent DDL run on MySQL 8.0.46 | 13 of 13 behaved as designed |
| Laravel migrations, Eloquent casts, feature tests, `StateMachine` with a real DB | **Not run.** Laravel and Pest were not installable in the sandbox | Run `php artisan test` on your machine and send me any failure |
| `PaystackSignature::verifyTimestamped` header format | Assumed from search excerpts | Confirm in the M1 spike |

## Apply it

```bash
cd ~/Builds/payhub-lite
unzip -q ~/Downloads/payhub-lite-m2a.zip -d /tmp && cp -a /tmp/payhub-lite-m2a/. . && rm -rf /tmp/payhub-lite-m2a
# .env: add PAYHUB_PHONE_HASH_KEY (php -r "echo bin2hex(random_bytes(32));")
php artisan migrate
php artisan db:seed --class=MerchantSeeder
php artisan test
./vendor/bin/pint && ./vendor/bin/phpstan analyse
```

`composer.json` already autoloads `App\` and `Tests\`, so no other change is needed. If you had run the `make:model` commands from `10-SETUP.md` section 7 earlier, delete those generated models, factories and migrations first.

## Next: M2b

Filament resources for merchants, connections (write-only credentials), API keys (shown once) and a read-only payments list; audit log writes; MFA. Generate the resources with `make:filament-resource` and paste the output if the Filament 5 API differs from what I expect.
