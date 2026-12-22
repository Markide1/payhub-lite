# 04. Payment state machine

## Payment statuses

| Status | Meaning | Terminal |
|---|---|---|
| `CREATED` | Payment exists, no attempt started | No |
| `PENDING` | An attempt is in flight (STK sent, checkout opened) | No |
| `AWAITING_RECONCILIATION` | Payer claims a Till payment; waiting for statement evidence | No |
| `REQUIRES_REVIEW` | Evidence is ambiguous or mismatched; operator must decide | No |
| `SUCCEEDED` | Provider-confirmed, amount verified | Yes |
| `FAILED` | Last attempt failed and the payment will not be retried automatically | No (can retry until expiry) |
| `EXPIRED` | Passed `expires_at` with no success | Only to `REQUIRES_REVIEW` (late payment) |
| `CANCELLED` | Cancelled by merchant or operator before success | Yes |

Refunds are not modelled in Lite. Refund in the provider dashboard and record a note.

## Attempt statuses

`INITIATED`, `PENDING_PAYER`, `SUCCEEDED`, `FAILED`, `TIMED_OUT`, `CANCELLED_BY_PAYER`, `CLAIMED` (manual Till), `MATCHED`, `REVIEW` (provider evidence exists but automation will not act on it: amount mismatch, late payment, duplicate success).

Terminal for automated processing: `SUCCEEDED`, `FAILED`, `TIMED_OUT`, `CANCELLED_BY_PAYER`, `MATCHED`, `REVIEW`. A repeated provider event for a terminal attempt changes nothing.

## Allowed payment transitions

| From | To | Trigger |
|---|---|---|
| CREATED | PENDING | Attempt started |
| CREATED | AWAITING_RECONCILIATION | Till receipt claimed |
| CREATED, PENDING, FAILED | CANCELLED | Merchant or operator cancels |
| CREATED, PENDING, FAILED, AWAITING_RECONCILIATION | EXPIRED | `expires_at` reached and no provider evidence (see late payments) |
| PENDING | SUCCEEDED | Verified provider success |
| PENDING | FAILED | Verified provider failure, or STK timeout confirmed by query |
| PENDING | REQUIRES_REVIEW | Callback and provider query disagree, or verified amount differs |
| FAILED | PENDING | New attempt started before expiry |
| FAILED, EXPIRED, CANCELLED | REQUIRES_REVIEW | Provider or statement evidence of money arrives after the payment closed |
| AWAITING_RECONCILIATION | SUCCEEDED | Statement row matched exactly |
| AWAITING_RECONCILIATION | REQUIRES_REVIEW | Ambiguous or amount mismatch |
| REQUIRES_REVIEW | SUCCEEDED, FAILED, CANCELLED | Operator decision, with reason and audit entry |
| EXPIRED | REQUIRES_REVIEW | Provider or statement evidence of a late payment appears. An operator then resolves it |

Anything not in this table is rejected and logged.

## Guard rules

1. A transition to `SUCCEEDED` requires: provider verification call or statement match, amount equal to payment amount, currency `KES`, and no other succeeded attempt (`success_lock`).
2. Guarded update: `UPDATE payments SET status = :new WHERE id = :id AND status = :expected`. If zero rows changed, reload and re-evaluate, do not force.
3. Callback content is a hint. The provider query is the evidence.
4. Setting `success_lock` and the payment status happen in one DB transaction.
5. A merchant webhook is queued in the same transaction as the transition (outbox pattern using `webhook_deliveries`).

## Provider status mapping

Filled in during milestone M1 after the provider spikes. Initial mapping [R]:

| Provider signal | Attempt status |
|---|---|
| Paystack `charge.success`, verified `success` | SUCCEEDED |
| Paystack `pay_offline` | PENDING_PAYER |
| Paystack `failed` | FAILED |
| Paystack `abandoned`, `ongoing`, `pending`, `queued` | PENDING_PAYER (`abandoned` is what a fresh, unpaid checkout reports, so it is never a failure) |
| Paystack `reversed` | REVIEW |
| Daraja STK result code `0` | SUCCEEDED (after STK query) |
| Daraja result code `1032` (cancelled by payer) | CANCELLED_BY_PAYER |
| Daraja result code `1037` (timeout) | TIMED_OUT |
| Daraja result code `2001` (wrong PIN), `1` (insufficient funds) | FAILED |

Unknown Paystack statuses map to `PENDING_PAYER` with the raw value stored under `unmapped_status`. Automation never concludes from a status it does not know. Unknown Daraja result codes are handled the same way when Daraja is built.

## Edge cases

| Case | Handling |
|---|---|
| Duplicate callback | Inbox dedupe key rejects it. Processing is idempotent anyway |
| Callback arrives before the API response of the STK request | Attempt is created before calling the provider, so lookup by token works |
| Callback says success but query says failure | `REQUIRES_REVIEW`, alert operator |
| Payer pays after expiry | Statement or provider shows the money. Payment moves `EXPIRED` to `REQUIRES_REVIEW`, operator decides. Never auto-succeed after expiry |
| Underpayment or overpayment (Till) | `REQUIRES_REVIEW`. Never auto-confirm |
| Same receipt code claimed twice | Unique constraint blocks it; second claim goes to review |
| Two pending payments with the same amount | Match by receipt code and phone hash first. If still ambiguous, `ambiguous` and review |
| Till payment later reversed | Mark the `till_transaction` `reversed`; move payment to `REQUIRES_REVIEW` and notify merchant |
| Provider outage | Attempts stay `PENDING`; `payments:reconcile` retries queries; payment expires only if provider confirms no success |
