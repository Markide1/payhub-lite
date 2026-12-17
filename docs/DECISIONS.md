# Decision log

Format: context, decision, consequences. Add new entries at the bottom. Never edit an accepted entry; supersede it.

## D-001: Lite version before the full Hub
Context: the larger plan has unresolved regulatory and provider questions (see `DOCUMENTATION_REVIEW.md`).
Decision: build Payhub Lite for one developer plus at most one client, invite-only.
Consequences: quick to pilot; cannot be sold as a SaaS without revisiting compliance.

## D-002: Laravel and Filament 5, one codebase
Context: shared hosting, small scope, need an admin UI quickly.
Decision: Laravel (PHP 8.3) with Filament 5 for the operator panel, Blade for the pay page.
Consequences: no separate frontend; logic must stay out of Filament classes (150 line, UI versus logic rules).

## D-003: MySQL 8.4 and Redis via Docker locally, database queue on shared hosting
Decision: Docker Compose for local services; `QUEUE_CONNECTION` switches between redis and database.
Consequences: queue behaviour differs slightly; tests must not depend on Redis.

## D-004: Money never touches Payhub
Decision: funds go from payer to the merchant's own Till or Paystack account. No float, no payouts, no refunds in app.
Consequences: simpler compliance posture; refunds handled in provider dashboards.

## D-005: Memo events instead of a double-entry ledger
Decision: append-only `payment_events` plus provider records for reconciliation.
Consequences: revisit if invoices, fees or multi-party flows are added.

## D-006: Merchant, mode and connection modelled from day one
Decision: `merchant_id` and `mode` on every business table with composite foreign keys.
Consequences: adding merchant 2 needs no rewrite; test and live cannot mix.

## D-007: Callback authentication
Decision: Paystack by signature with per-connection secret in a connection-scoped URL; Daraja by per-attempt token plus STK query. A callback is never trusted for amount or status.
Consequences: every success costs one provider API call.

## D-008: Paystack hosted checkout first, Charge API STK second, no card data in the app
Consequences: keeps PCI scope minimal.

## D-009: Manual Till is evidence-based
Decision: a payer claim never marks a payment paid; only a statement row or provider evidence does.
Consequences: slower for Till-only merchants; Daraja STK is the upgrade path.

## D-010: Branches `main` and `devs`
Decision: `main` protected and tagged for releases; `devs` is integration; work on `feature/*`.

## D-011: Hosting
Decision: shared hosting for the pilot, VPS before merchant 2 relies on it. Region choice to be confirmed with counsel (see `09-COMPLIANCE.md`).

## Open decisions

- Exact Paystack integration mode per channel (after M1).
- MFA package or built-in (depends on Filament 5 release).
- Whether to register for ODPC as processor, controller or both (after counsel).
- Hosting provider and region.
