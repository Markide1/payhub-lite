# 05. Paystack integration

References: https://paystack.com/docs/ and https://paystack.com/docs/api/. Kenya pages: `https://paystack.com/docs/v2/ke/payments`.

## Verified facts [V]

- M-PESA in Kenya uses the `mobile_money` object with currency `KES`.
- Three M-PESA flows exist: STK push, offline payment to Paystack's Paybill with a generated reference, and Till collection from *another business's* Till (`mptill`). The Till flow is **not** for receiving into your own Till.
- STK push returns `pay_offline`; the payer has about 180 seconds.
- Offline payment fails if the amount is wrong.
- Wait for the `charge.success` webhook before fulfilling. Keep verify as a fallback for reconciliation and recovery.
- Hosted Checkout and the Charge API are both available. STK inside your own page needs the Charge API.
- Newer webhook scheme: `Paystack-Signature` header with timestamp, separate test and live signing secrets, 300 second tolerance, HMAC-SHA512 over `timestamp.body`. The older `X-Paystack-Signature` (HMAC-SHA512 of the raw body with the secret key) is deprecated. (Source: search excerpt of Paystack's webhook page.)

## To confirm in milestone M1 (spike) [R]

1. Amount unit for KES (subunits, so KES 300 is `30000`?).
2. Minimum and maximum amount per channel.
3. Whether M-PESA STK works in test mode in Kenya.
4. Exact `charge.success` payload fields and whether any event id exists.
5. Webhook source IP list currently published.
6. Whether Paystack restricts keys by permission (affects risk of storing a client's secret key).
7. Fees and settlement timing, for your own quoting.

Record results in `docs/05-PROVIDER-PAYSTACK.md` under "Spike results" with the date.

## Lite integration plan

### Phase A: hosted checkout (first)

1. `POST /transaction/initialize` with `email`, `amount`, `currency: KES`, `reference` (our attempt public id), `callback_url` (our return page), `metadata.attempt_id`.
2. Redirect the payer to `authorization_url`.
3. Return page shows "processing" and polls our own status endpoint. It never marks success itself.
4. Webhook `charge.success` lands in the inbox.
5. Processor calls `GET /transaction/verify/:reference`, checks `status = success`, amount, currency, reference. Then transitions.

### Phase B: STK through the Charge API (after Phase A works)

1. `POST /charge` with `mobile_money: { phone, provider: "mpesa" }` and the amount, reference, email.
2. Expect `pay_offline`. Show "check your phone".
3. Same webhook and verify path as Phase A.
4. If no result after 180 seconds plus a grace period, call verify. If still pending, mark attempt `TIMED_OUT`.

Do not use the Charge API for cards. Cards go through hosted Checkout only, to keep the app out of PCI scope [R, confirm].

## Webhook route

`POST /hooks/paystack/{connection_public_id}`

1. Look up the connection by public id. Unknown id: return 404.
2. Read the raw body (`$request->getContent()`). Never re-encode JSON before hashing.
3. Verify the signature using this connection's stored secret. Support both header formats during the transition.
4. Insert into `provider_events` with `signature_valid` set. Invalid signature: store, return 401, alert after repeated failures.
5. Return `200` quickly. Process in a queued job.

Each merchant must paste the webhook URL into their own Paystack dashboard. Add that step to the onboarding checklist.

## Reference rules

- `reference` is our `attempt` public id. It is unique per attempt, never reused.
- Never trust the amount in the callback. Compare the verified amount to the payment.

## Errors and retries

- Network error on initialize: attempt stays `INITIATED`; retry up to 2 times with the same reference only if Paystack documents safe retries for that endpoint, otherwise create a new attempt.
- Paystack 4xx: fail the attempt, show a generic message, store the provider message in `raw_response`.
- Paystack 5xx or timeout on verify: keep `PENDING`, retry via `payments:reconcile`.

## M4 implementation notes

Built in milestone M4 (`docs/milestones/M4.md`): hosted checkout, connection-scoped hook, inbox processing, verify, reconciliation. The STK push through the Charge API (Phase B above) is not built yet.

Credentials are stored on the connection as `{"secret_key": "sk_...", "webhook_signing_secret": "whsec_..." }`. The signing secret is optional. A hook is accepted if either the legacy header (`X-Paystack-Signature`, HMAC-SHA512 of the raw body with the secret key) or the timestamped header (`Paystack-Signature`, format assumed) is valid.

### Assumptions that live in one place each

| Assumption | Where | How to change it |
|---|---|---|
| Paystack amount equals Payhub minor units (factor 1) | `PAYHUB_PAYSTACK_AMOUNT_FACTOR` | Set to 100 if a KES 1,500.00 test payment shows as KES 15.00 on Paystack |
| Timestamped header is `t=<unix>,v1=<hex>`, HMAC-SHA512 over `t.body` | `PaystackSignature::verifyTimestamped` | Edit that one method after reading the live webhook page |
| Verify status values: success, failed, abandoned, ongoing, pending, queued, reversed | `PaystackStatusMapper` | Add a row to the match and its test |
| No stable event id in the payload, so the key is event, reference, status and id | `PaystackEventKey` | Use the real id if one exists |
| An unknown reference on verify answers HTTP 404 | `PaystackGateway::verify` | Adjust if Paystack answers differently |

### Spike results (fill in, with dates)

| Question | Answer | Date |
|---|---|---|
| Amount unit for KES | | |
| Minimum and maximum amounts per channel | | |
| Does M-PESA work in test mode in Kenya | | |
| Exact webhook signature header and format | | |
| Does the payload carry an event id | | |
| Webhook source IPs | | |
| Verify status of an unpaid, freshly initialised transaction | | |
