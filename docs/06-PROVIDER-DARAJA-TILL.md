# 06. Daraja STK and manual Till

References: https://developer.safaricom.co.ke/apis/GettingStarted and Safaricom's Buy Goods guide (https://www.safaricom.co.ke/images/Downloads/Buy-goods-guides.pdf).

## Verified facts from the Buy Goods guide [V]

- A Buy Goods payer does not need an account number. Receipts cannot carry our payment reference.
- Statements can be exported from the M-PESA organisation portal, up to 6 months back, by operator, manager or auditor roles. The Business App is view-only.
- The guide does not list the export columns or file formats. Collect real samples in M1.
- Tariff: maximum 0.55% and not more than KES 200 per transaction; KES 200 and below free; no customer charge except at fuel stations (2024 edition).
- API integration is "through a qualified integrating company" or Safaricom API support.

## Daraja facts to confirm in M1 [R / S]

1. Go-live is per shortcode, started by the business that owns the Till or Paybill; it needs a Business Administrator or Manager operator. Credentials (consumer key, consumer secret, passkey) belong to that business.
2. STK push (M-PESA Express): transaction type `CustomerBuyGoodsOnline` for a Till, `CustomerPayBillOnline` for Paybill. For a Till, the business shortcode may be the Head Office or Store number while the receiving party is the Till number.
3. Amount: whole shillings.
4. `AccountReference` max 12 characters; `TransactionDesc` max 13 [R].
5. Password: `base64(shortcode + passkey + timestamp)`, timestamp `YYYYMMDDHHmmss` (Africa/Nairobi).
6. Callbacks are not signed. Authenticate with an unguessable per-attempt token in the URL, optional source IP check, and confirm with an STK query before changing state.
7. Registered or supplied callback URLs must not contain keywords such as "mpesa" or "safaricom". Our route names avoid them.
8. A shortcode normally has one registered C2B confirmation URL. STK push is less affected. Do not register C2B in Lite.
9. Sandbox uses a shared test shortcode (174379) and test phone numbers [S]. Sandbox callbacks can be unreliable.
10. Whether Safaricom allows a third-party app to hold a client's Daraja credentials. Ask Safaricom API support in writing before merchant 2 goes live.

## STK flow

1. Operator creates a `daraja_stk` connection: Till number, shortcode, consumer key, consumer secret, passkey. Credentials are encrypted.
2. Payer opens the pay page and enters a phone number. Normalise to `2547XXXXXXXX`.
3. Rate limit: 3 STK attempts per payment, 3 per phone number per 10 minutes, 20 per IP per hour.
4. Create the attempt with a random `callback_token` (40 chars) *before* calling Daraja.
5. Get an access token (cache for 50 minutes, keyed per connection).
6. Send STK push with `CallBackURL = https://host/hooks/daraja/{connection_public_id}/{callback_token}/stk`.
7. Store `MerchantRequestID` and `CheckoutRequestID`. Attempt becomes `PENDING_PAYER`.
8. Callback lands in the inbox. A job runs STK Query with `CheckoutRequestID`.
9. If query result code is `0`: read receipt number, amount and phone from the callback metadata, compare to the payment, then transition.
10. If no callback after 90 seconds, `payments:reconcile` runs the query anyway.

Result codes and mapping live in `04-PAYMENT-STATE-MACHINE.md`.

## Callback route

`POST /hooks/daraja/{connection_public_id}/{callback_token}/stk`

- Unknown connection or token: return 200 with an empty acknowledgement and do nothing (avoids revealing valid tokens), but log it.
- Known token: store raw body in the inbox, return `{"ResultCode":0,"ResultDesc":"Accepted"}`.
- Token is single purpose: it only identifies one attempt.

## Manual Till flow

1. Operator creates a `till_manual` connection with the Till number.
2. Payer sees: Till number, exact amount, and a short payment code (the payment public id suffix) to quote as "payer note".
3. Payer pays through M-PESA, then enters the M-PESA receipt code (format 10 characters, letters and digits, uppercase) and the phone used.
4. Claim creates an attempt in `CLAIMED` and the payment in `AWAITING_RECONCILIATION`. Claim attempts per payment are capped at 3.
5. Statement import (operator, auditor-level export only):
   - Upload CSV. Reject files over 5 MB or 20,000 rows.
   - Hash the file; a duplicate hash is rejected.
   - Parse in a job. Convert times from East Africa Time to UTC. Parse amounts into minor units.
   - Store phone as masked text and keyed hash.
   - Insert rows with unique `(connection, receipt_reference)`.
6. Matching, in this order:
   1. Exact receipt code and exact amount: auto-match, payment `SUCCEEDED`.
   2. Receipt code found but amount differs: `REQUIRES_REVIEW`.
   3. No receipt claim but one pending payment with the same amount, same phone hash and within 30 minutes: suggest match, needs operator click.
   4. Anything else: `unmatched`.
7. A statement row can match only one payment. A payment can match only one row.
8. Unmatched rows older than 7 days are flagged on the dashboard.

Never ask a merchant for portal credentials or OTP codes. They export the file and upload it.

## Sample file requirement

Before writing the parser, collect two real exports with phone numbers masked, store them under `tests/fixtures/real/` (git-ignored) and write a sanitised copy for `tests/fixtures/`.

## Merchant onboarding (Daraja)

1. Merchant confirms they own an active Till with an Administrator or Manager operator.
2. Merchant creates a Daraja account and an app, and completes go-live for their shortcode.
3. Merchant gives you consumer key, secret and passkey over a secure channel, never email or chat.
4. Operator enters them in the admin panel. The panel never shows them again.
5. Run one KES 1 live payment to the merchant's own phone and confirm it appears in the Till statement.

## M5 implementation notes

Built in milestone M5 (`docs/milestones/M5.md`): Daraja STK push to a Till or Paybill, manual Till claims, statement import and matching, and operator commands for decisions.

Daraja credentials are stored on the connection as `{"consumer_key": "...", "consumer_secret": "...", "passkey": "...", "transaction_type": null}`. `shortcode` and `till_number` are plain columns on the connection. `transaction_type` is optional: it defaults to `CustomerBuyGoodsOnline` when a Till number is set and `CustomerPayBillOnline` otherwise.

### How trust works for Daraja

Callbacks are not signed. A callback is accepted only if its URL carries the secret token of one specific attempt (and, if configured, comes from an allowed IP). Even then it is only a hint: the job asks Daraja again with STK Query, and only a successful query can settle the payment. The callback supplies the amount and receipt, because STK Query returns neither. If no callback ever arrives, a successful query settles the payment for the amount that was requested, which the payer cannot change on the prompt, and the receipt stays unknown until the statement shows it.

### Assumptions that live in one place each

| Assumption | Where | How to change it |
|---|---|---|
| Sandbox base URL `https://sandbox.safaricom.co.ke`, live `https://api.safaricom.co.ke` | `config/payhub.php`, `PAYHUB_DARAJA_*_URL` | Edit the setting |
| Token from `GET /oauth/v1/generate?grant_type=client_credentials`, valid about an hour (cached 50 minutes) | `DarajaClient` | One class |
| Push to `/mpesa/stkpush/v1/processrequest`, query at `/mpesa/stkpushquery/v1/query`, password `base64(shortcode + passkey + timestamp)` in East Africa Time | `DarajaStkGateway`, `DarajaPassword` | One class each |
| `AccountReference` at most 12 characters, `TransactionDesc` short | `DarajaStkGateway::pushBody` | One method |
| Result codes: 0 success, 1032 cancelled, 1037 timeout, 4999 still processing, anything else final is a failure | `DarajaStatusMapper` | One match expression and its test |
| While the payer is deciding, the query answers with an error mentioning "being processed" | `DarajaStatusMapper` | Same |
| Callback body shape `Body.stkCallback` with `CallbackMetadata.Item` | `DarajaCallback` | One class and its test |
| Safaricom's callback source IPs | `PAYHUB_DARAJA_CALLBACK_IPS` (empty means no IP check) | Fill in once confirmed |
| Statement columns and date format | `StatementReader::ALIASES`, `StatementParser::TIME_FORMATS` | Add the spelling you see in a real export |

### Statement matching rules (as built)

1. Receipt code on a payer claim equals a statement row, and the amounts are identical: the payment succeeds.
2. Same receipt, different amount: the payment goes to review and the row is marked ambiguous.
3. A row nobody claimed stays unmatched. If two or more open payments fit (same connection and amount, created before the money arrived, phone not contradicting), it is marked ambiguous. Otherwise the operator sees the single suggestion in `till:review`.
4. Reversals: a reversal row closes the original row if it was unmatched. If the original already settled a payment, the payment stays succeeded and a `till_reversal_detected` event is recorded for the operator.
5. Rows that are withdrawals, failed or cancelled are skipped. A statement row is imported once per connection and receipt, however many files contain it.

### Spike results for Daraja (fill in, with dates)

| Question | Answer | Date |
|---|---|---|
| Which shortcode goes in `BusinessShortCode` for a Till: store number or head office | | |
| Do `PartyB` and `TransactionType` behave as assumed for a Buy Goods Till | | |
| Exact result codes seen for cancel, timeout, wrong PIN, insufficient funds | | |
| What STK Query returns while the payer has not answered | | |
| Callback source IPs | | |
| Does a callback URL containing the words mpesa or safaricom really get rejected | | |
| Real statement export: columns, date format, how reversals appear | | |
