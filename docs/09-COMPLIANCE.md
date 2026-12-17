# 09. Compliance and legal gates (Lite)

This file is a checklist, not legal advice. Items marked "Gate" must be cleared at the stated point.

## Position in plain terms

- **Collecting your own revenue** with your own Paystack account and Till is ordinary merchant activity. No CBK licence question arises from that alone.
- **Running software for one client who collects into their own Till or Paystack account**, where you never hold the money and charge a fixed fee, is the "integrator" position. It is much lower risk than offering a multi-merchant payment product, but it is not zero.
- **Opening it to more merchants, taking a percentage, or holding funds** changes the analysis. See finding C-1 in `DOCUMENTATION_REVIEW.md`.

## Gates

| # | Item | When | Notes |
|---|---|---|---|
| G1 | Short written opinion from a Kenyan fintech lawyer on the "one client, fixed fee, no funds held" model | Before merchant 2 goes live | Ask also about the draft National Payment System Bill 2026 [S] |
| G2 | Safaricom written answer on a third party hosting a client's Daraja credentials | Before merchant 2 Daraja live | Buy Goods guide says integrate via "a qualified integrating company" [V] |
| G3 | Paystack confirmation that holding a client's secret key in your app is acceptable | Before merchant 2 Paystack live | Check restricted business categories too |
| G4 | ODPC registration as data controller (your own data) and data processor (client data) if required | Before processing any payer data in production | Confirm applicability with counsel; Data Protection Act 2019 and the 2021 regulations [S] |
| G5 | Written agreement with merchant 2 | Before onboarding | Scope, fixed fee, data processing terms, credential custody, security duties, incident notice, liability cap, termination and data return |
| G6 | Privacy notice on the pay page | Before live | What is collected, why, retention, contact |
| G7 | Tax review for your own invoices | Before charging merchant 2 | VAT and eTIMS apply to your fees if registered [R, not verified] |
| G8 | Breach process | Before live | Notify ODPC within 72 hours where required [S]; notify the client immediately |

## Data protection checklist

- Data collected: payer name, email, phone, payment amounts and references, Till statement rows.
- Purpose: completing and reconciling payments.
- Legal basis: performance of a contract between payer and merchant; you act as processor for merchant 2.
- Retention: as in `03-DATABASE.md`.
- Subject requests: operator can export or anonymise a payer's data by phone hash.
- Hosting location: shared host or VPS region matters for cross-border transfer analysis. Prefer a Kenyan or nearby region where practical. Ask counsel about the ODPC guidance notes on cross-border transfers (September 2026) [S].
- Subprocessors to list: hosting provider, email provider, Paystack, Safaricom, any captcha service.

## Business rules that keep the position clean

1. Money flows only provider to merchant account. No Payhub bank account or Till is in the flow.
2. No percentage fees. Fixed monthly or project fee.
3. No refunds, payouts or float inside Payhub.
4. No onboarding of additional merchants without clearing G1 again.
5. Do not describe the product as a "payment gateway" to the public.

## Merchant 2 onboarding documents

Service agreement, data processing addendum, credential handover record, go-live approval signed by both sides.
