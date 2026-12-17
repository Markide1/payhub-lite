# 13. Roadmap

No dates. Each milestone ends with a demonstrable result.

| M | Name | Work | Exit criteria |
|---|---|---|---|
| M0 | Gates and facts | Start G1 to G3 (legal, Safaricom, Paystack); collect two real Till exports; open Paystack and Daraja accounts | Questions sent; sample files in hand |
| M1 | Provider spikes | Throwaway scripts: Paystack initialize, verify, STK via Charge API, webhook signature; Daraja sandbox STK and query; fill "to confirm" lists in docs 05 and 06 | Spike results recorded with dates; amount units, status codes and limits confirmed |
| M2 | Foundation | Project, Docker, CI, migrations, models, Filament resources for merchants, connections, keys; credential vault; audit log; MFA | Operator logs in with MFA; connection saved encrypted; CI green |
| M3 | Payment core | StateMachine, Money, idempotency, payments API, payment_events, outbound webhooks, pay page shell, provider fake | Mandatory scenarios 1 to 3, 14 to 17, 24 to 32 pass |
| M4 | Paystack slice | Hosted checkout, hook route, inbox processor, verify, receipts | Test-mode payment completes end to end; scenarios 4 to 8 pass |
| M5 | Till and STK | Daraja STK with callback token and query; manual Till claim; statement import, matcher, review screen | Own-Till KES 1 live test; a real week reconciles |
| M6 | Pilot hardening | Alerts, backups, restore drill, rate limits, privacy notice, runbooks, go-live checklist | Checklist signed; live mode enabled for merchant 1 |
| M7 | Merchant 2 | Gates G1 to G5 cleared; onboarding doc followed; live test | Merchant 2 live; 30 consecutive clean payments |
| M8 | After the pilot | Decide: stay Lite, add invoices and payment links, or return to the full Hub plan | Decision recorded in DECISIONS.md |

## Suggested order inside M2 to M5

1. Money, PhoneNormalizer, StateMachine (pure, easy to test).
2. Migrations and models.
3. CredentialVault and Filament connection form.
4. Payments API with idempotency.
5. Inbox, processor, outbound webhooks.
6. Paystack gateway.
7. Daraja gateway.
8. Till importer and matcher.

## Not now

Invoices, payment links as a product, refunds, SaaS billing, merchant portal, SDKs, multi-currency, splits, payouts, double-entry ledger.
