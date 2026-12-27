# 14. Runbooks

## A. Payment stuck in PENDING

1. Open the payment in the panel and read the attempt and provider events.
2. Click "Verify with provider" (runs the query path).
3. If the provider says success: the system moves it. If not, wait for expiry.
4. If the provider is unreachable, check the provider status page; `payments:reconcile` retries automatically.
5. Never mark success by hand without evidence (receipt code, Paystack reference, statement row). If you must, use the manual override with a reason.

## B. Callback not arriving

1. Check the connection's callback URL is registered or supplied correctly.
2. Look for the hit in the web server log; a WAF may have blocked it.
3. Check `provider_events` for `signature_valid = false` rows.
4. Run the query or verify manually; fix the URL; replay the event from the panel if it was stored.

## C. Suspected double credit

1. Stop live mode for the merchant (`status = suspended`) if needed.
2. Check `payment_attempts.success_lock` and `payment_events` for that payment.
3. Compare provider evidence for both claimed receipts.
4. Record findings, notify the merchant, add a regression test.

## D. Provider credentials leaked or suspected

1. Disable the connection in the panel.
2. Ask the merchant to rotate the Paystack key or Daraja secret at the provider.
3. Enter the new credentials, run the verification test, re-enable.
4. Review `audit_logs` and `provider_events` for the exposure window.
5. If `APP_KEY` or the `.env` leaked: rotate `APP_KEY`, rotate every provider credential, rotate the phone-hash key (plan a re-hash), invalidate sessions, rotate API keys.
6. Notify affected merchants and, where required, the regulator within the legal window (see `09-COMPLIANCE.md`).

## E. Unmatched Till receipts

1. Open "Till transactions", filter `unmatched`.
2. For each, find the pending claim by amount, phone, time.
3. Match manually with a reason, or mark `ignored` (for example, a payment unrelated to Payhub).
4. Anything older than 7 days: contact the merchant.

## F. Outbound webhook failing for a merchant

1. Check the delivery last error and HTTP status.
2. Ask the merchant to check their endpoint and signature code.
3. Replay from the panel once fixed.
4. Dead deliveries after 8 attempts need a replay or a manual notification.

## G. Restore from backup

1. Put the site in maintenance mode (`php artisan down`).
2. Restore the latest dump into a new database.
3. Point `.env` at it, run `php artisan migrate --force`.
4. Run `payments:reconcile` to fix anything pending in the gap; compare against Paystack and the Till statement for the gap period.
5. `php artisan up` and tell merchants about the window.

## H. Provider outage

Pay page shows "temporarily unavailable" for that method. Existing payments stay pending. Resume with reconcile once the provider is back.

## I. Till statement day

1. Ask the merchant for an auditor-level export from the M-PESA portal (never their login or codes). Save it on your machine.
2. `php artisan till:import <pcn_...> ~/Downloads/statement.csv --user=<your user id>`. A file that cannot be read says why and what it saw.
3. `php artisan till:review <pcn_...>` lists three things: statement rows nobody claimed (with the payments that could fit), claims still waiting for a row, and payments under review.
4. For each unclaimed row:
   - It is a real payment for a request: `php artisan till:match <row id> <pay_...> --user=<id> --reason="..."`. The amounts must be identical.
   - It is something else (a cash sale, a refund): `php artisan till:ignore <row id> --user=<id> --reason="..."`.
5. For each payment under review, look at why (`payment_events`), then `php artisan payments:resolve <pay_...> succeeded|failed|cancelled --user=<id> --reason="..."`. Succeeding needs an attempt with evidence.
6. A `till_reversal_detected` event on a succeeded payment means Safaricom reversed it. Tell the merchant. Payhub never undoes a settled payment on its own.
7. Claims still waiting after the statement period: ask the payer to check the code, or cancel the payment request.
