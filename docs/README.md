# Payhub Lite documentation

Payhub Lite is a small, invite-only payment collection tool for one developer (you) and at most one or two client businesses. It is built on Laravel and Filament and is meant to run first on shared hosting.

It is a deliberately reduced version of the larger Markide Payment Hub plan. The review in `DOCUMENTATION_REVIEW.md` explains what was cut and why.

## Reading order

| # | File | What it answers |
|---|---|---|
| 01 | [PRODUCT-SCOPE.md](01-PRODUCT-SCOPE.md) | What we build, what we do not, success criteria |
| 02 | [ARCHITECTURE.md](02-ARCHITECTURE.md) | Stack, structure, flows, coding rules |
| 03 | [DATABASE.md](03-DATABASE.md) | Tables, columns, constraints |
| 04 | [PAYMENT-STATE-MACHINE.md](04-PAYMENT-STATE-MACHINE.md) | States, transitions, edge cases |
| 05 | [PROVIDER-PAYSTACK.md](05-PROVIDER-PAYSTACK.md) | Paystack integration |
| 06 | [PROVIDER-DARAJA-TILL.md](06-PROVIDER-DARAJA-TILL.md) | Daraja STK to a Till, and manual Till reconciliation |
| 07 | [API-AND-WEBHOOKS.md](07-API-AND-WEBHOOKS.md) | Merchant API, inbound hooks, outbound webhooks, idempotency |
| 08 | [SECURITY.md](08-SECURITY.md) | Controls and threats |
| 09 | [COMPLIANCE.md](09-COMPLIANCE.md) | Kenya legal and provider gates |
| 10 | [SETUP.md](10-SETUP.md) | Commands: Docker, Laravel, Filament, git |
| 11 | [DEPLOYMENT.md](11-DEPLOYMENT.md) | Shared hosting, cron, backups, VPS move |
| 12 | [TESTING.md](12-TESTING.md) | Test plan and mandatory scenarios |
| 13 | [ROADMAP.md](13-ROADMAP.md) | Milestones and exit criteria |
| 14 | [RUNBOOKS.md](14-RUNBOOKS.md) | What to do when something breaks |
| 15 | [GO-LIVE-CHECKLIST.md](15-GO-LIVE-CHECKLIST.md) | Gate before real money |
|  | [DECISIONS.md](DECISIONS.md) | Decision log |

## Evidence tags

| Tag | Meaning |
|---|---|
| [V] | Verified from an official source during the earlier review (Paystack Kenya docs, Safaricom Buy Goods guide). |
| [S] | Secondary source (developer guides, law-firm notes). Confirm before relying on it. |
| [R] | Recalled from general knowledge of Daraja, Paystack or Laravel. Not re-checked. Verify during the spike milestone (M1). |
| [Rec] | Recommendation. |

Version-sensitive Laravel and Filament commands were not re-verified against the live docs when these files were written. Check `laravel new --help` and the Filament installation page if a command fails.

## Glossary

- **Merchant**: a business that receives money. You are merchant 1. A client is merchant 2.
- **Connection**: one set of provider credentials for one merchant in one mode (test or live).
- **Payment**: the intended collection. **Attempt**: one try to collect it through a provider.
- **Provider event**: an incoming callback, stored before it is processed.
- **Mode**: `test` or `live`. Never mixed.
- **Till (Buy Goods)**: M-PESA collection number with no per-customer account reference [V].

## Related

- [DOCUMENTATION_REVIEW.md](DOCUMENTATION_REVIEW.md): the critical review of the full Markide Payment Hub starter docs that led to this Lite scope.
