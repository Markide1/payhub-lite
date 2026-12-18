# 03. Database

MySQL 8.4, InnoDB, `utf8mb4`, all timestamps stored in UTC. Display in `Africa/Nairobi` only in the UI. M-PESA statement times are East Africa Time [R] and must be converted on import.

Primary keys are auto-increment `bigint`. Every externally visible object also has a `public_id` (prefixed ULID, for example `pay_01J...`). Public IDs are unique and never reused.

Provider time zone note: Daraja timestamps for the STK password use the format `YYYYMMDDHHmmss` [R]. Generate them in `Africa/Nairobi`.

## Tables

### users
Laravel default. Operators only. Add `role` (`operator`) and `mfa` fields as required by the Filament version in use.

### merchants
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| public_id | char(30) unique | `mer_...` |
| name | varchar(120) | |
| status | enum(`active`,`suspended`) | Suspended merchants cannot create payments |
| contact_email | varchar(190) | Receives notifications |
| allowed_return_hosts | json null | Hosts a payment's `return_url` may use (exact match, https only). Empty means no return URL is accepted |
| created_at, updated_at | timestamp | |

### provider_connections
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| public_id | char(30) unique | Used in hook URLs. Unguessable ULID |
| merchant_id | FK merchants | |
| mode | enum(`test`,`live`) | |
| provider | enum(`paystack`,`daraja_stk`,`till_manual`) | |
| label | varchar(80) | |
| credentials | text | Laravel `encrypted:array`. Never logged, never shown after save |
| till_number, shortcode | varchar(20) null | Non-secret identifiers |
| status | enum(`draft`,`verified`,`disabled`) | |
| verified_at | timestamp null | Set after a successful test call |
| key_version | smallint default 1 | Bump after rotating `APP_KEY` |

Constraints: unique `(id, merchant_id, mode)` (target of composite foreign keys, so a payment's connection must belong to the same merchant and mode), unique `(merchant_id, provider, mode, label)`.

### api_keys
`id`, `merchant_id`, `mode`, `name`, `prefix` (first 8 chars, indexed), `key_hash` (SHA-256 of the full key, unique), `scopes` (json), `last_used_at`, `revoked_at`. The full key is shown once at creation.

### payments
| Column | Type | Notes |
|---|---|---|
| id, public_id | | `pay_...` |
| merchant_id | FK | |
| mode | enum | |
| provider_connection_id | FK | Composite FK `(provider_connection_id, merchant_id, mode)` references `provider_connections(id, merchant_id, mode)` |
| amount_minor | bigint unsigned | Check `> 0` |
| currency | char(3) | `KES` |
| status | varchar(30) | See state machine |
| merchant_reference | varchar(100) | Merchant's own order or invoice id |
| description | varchar(190) null | |
| payer_name, payer_email | varchar null | |
| payer_phone | varchar(15) null | Normalised `2547XXXXXXXX` / `2541XXXXXXXX` |
| payer_phone_hash | char(64) null | HMAC-SHA256 of the normalised phone using `PAYHUB_PHONE_HASH_KEY` (separate from `APP_KEY`) |
| idempotency_key | varchar(100) null | |
| request_fingerprint | char(64) null | SHA-256 of canonical request body |
| return_url | varchar(500) null | Must match merchant allowlist |
| metadata | json null | Size capped |
| expires_at | timestamp | |
| succeeded_at | timestamp null | |
| created_at, updated_at | | |

Constraints: unique `(merchant_id, mode, idempotency_key)` (many NULL keys allowed); plain index `(merchant_id, mode, merchant_reference)` (make it unique later only if a merchant needs it); CHECK `amount_minor > 0`; index `(status, expires_at)`; index `(provider_connection_id, status)`.

### payment_attempts
| Column | Type | Notes |
|---|---|---|
| id, public_id | | `att_...` |
| payment_id | FK | |
| provider_connection_id | FK | |
| channel | enum(`paystack_checkout`,`paystack_stk`,`daraja_stk`,`till_manual`) | |
| status | varchar(30) | |
| provider_reference | varchar(120) null | Paystack reference, Daraja CheckoutRequestID |
| receipt_reference | varchar(40) null | M-PESA receipt code |
| callback_token | char(40) null unique | Unguessable, per attempt, used in Daraja callback path |
| amount_minor | bigint unsigned | Must equal payment amount |
| phone | varchar(15) null | |
| raw_response | json null | Redacted |
| initiated_at, completed_at, verified_at | timestamp null | |
| success_lock | bigint unsigned null | Set to `payment_id` only when the attempt succeeds |

Constraints:
- unique `(provider_connection_id, provider_reference)`
- unique `(provider_connection_id, receipt_reference)`
- unique `success_lock` (MySQL allows many NULLs, so this enforces **one succeeded attempt per payment** without partial indexes)
- CHECK `success_lock IS NULL OR success_lock = payment_id`
- CHECK `amount_minor > 0`

### provider_events (inbox)
`id`, `provider_connection_id`, `provider`, `event_type`, `dedupe_key` char(64), `signature_valid` bool, `raw_body` longtext, `headers` json (redacted), `status` (`received`,`processing`,`processed`,`ignored`,`failed`), `error` text null, `received_at`, `processed_at`. Unique `(provider_connection_id, dedupe_key)`.

Dedupe key: provider event id if present, otherwise `sha256(event_type + provider_reference + status + amount)`, and as a last resort `sha256(raw_body)`.

### payment_events (append-only audit)
`id`, `payment_id`, `attempt_id` null, `type`, `from_status`, `to_status`, `actor_type` (`system`,`operator`,`provider`,`merchant_api`), `actor_id` null, `data` json, `created_at`. The app database user must not be able to update or delete rows. On shared hosting where that is not possible, enforce it in the model (`updating` and `deleting` throw) and test it.

### webhook_endpoints
`id`, `merchant_id`, `mode`, `url`, `secret` (encrypted), `enabled`, `events` (json), `disabled_reason`.

### webhook_deliveries
`id`, `webhook_endpoint_id`, `event_id` (ULID), `event_type`, `payload` json, `status` (`pending`,`delivered`,`failed`,`dead`), `attempts`, `next_attempt_at`, `last_http_status`, `last_error`, `delivered_at`. Unique `(webhook_endpoint_id, event_id)`; index `(status, next_attempt_at)`.

### till_statement_imports
`id`, `provider_connection_id`, `file_sha256`, `original_name`, `storage_path`, `uploaded_by`, `rows_total`, `rows_new`, `status`, `created_at`. Unique `(provider_connection_id, file_sha256)`.

### till_transactions
`id`, `import_id`, `provider_connection_id`, `receipt_reference`, `amount_minor`, `paid_at` (UTC), `payer_phone_hash`, `payer_phone_masked`, `raw_row` json, `match_status` (`unmatched`,`matched`,`ambiguous`,`ignored`,`reversed`), `matched_attempt_id` null, `decided_by` null, `decided_at` null. Unique `(provider_connection_id, receipt_reference)`.

### audit_logs
`id`, `actor_id`, `action`, `subject_type`, `subject_id`, `ip`, `user_agent`, `data` json, `created_at`. Logs credential changes, key creation, manual status overrides, imports, login events.

### Laravel framework tables
`jobs`, `failed_jobs`, `cache`, `sessions`, `password_reset_tokens`, `migrations`.

## Rules that must be enforced in code and tests

1. A payment's `mode` and `merchant_id` equal its connection's (composite FK, verified on MySQL 8.0).
2. Attempt amount equals payment amount.
3. `amount_minor` for M-PESA channels is a multiple of 100 [S: STK amounts are whole shillings].
4. Status changes only through `StateMachine`.
5. `payment_events` rows are never edited.
6. Credentials are never selected into logs, exceptions or Filament view pages.

## Retention [Rec]

| Data | Keep |
|---|---|
| payments, attempts, payment_events | 7 years (confirm with your accountant) |
| provider_events.raw_body | 90 days, then keep a hash and redacted summary |
| till statement files | 12 months, then delete the file and keep parsed rows |
| webhook_deliveries payloads | 30 days |
| payer phone and email | Delete or anonymise on merchant request after the retention period |

## Migration order

1. merchants, users additions
2. provider_connections, api_keys
3. payments
4. payment_attempts
5. provider_events, payment_events
6. webhook_endpoints, webhook_deliveries
7. till_statement_imports, till_transactions
8. audit_logs
