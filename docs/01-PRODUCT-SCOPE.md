# 01. Product scope

## Purpose

Let you collect payments for your own developer work, and let one other client collect payments straight into their own Till or Paystack account, with STK prompts where the provider supports them. Money never lands in an account Markide controls on behalf of someone else.

## Users

| User | Needs |
|---|---|
| Operator (you) | Create merchants and connections, see every payment, fix stuck payments, review unmatched Till receipts |
| Merchant 1 (you, as a seller) | Send payment requests to your clients, know when they are paid |
| Merchant 2 (client) | Same, using their own Till or Paystack account |
| Payer (customer) | Pay by STK prompt, Paystack checkout, or Till instructions, and see a clear result |

Merchants do not log in to Payhub in v1. The operator manages everything in the Filament panel. Merchants receive email receipts and signed webhooks.

## In scope (MVP)

1. Merchants, provider connections (test and live), API keys.
2. Create a payment through an API or the admin panel and send the payer a link.
3. Hosted payment page (small Blade page) with three methods, depending on the connection:
   - Paystack hosted checkout.
   - STK prompt to a Till or Paybill through Daraja.
   - Manual Till instructions with receipt-code claim.
4. Server-side verification of every result before marking a payment paid.
5. Inbound provider hooks stored in an inbox with deduplication.
6. Outbound signed webhooks to merchants, with retries.
7. Till statement CSV import and a review screen for unmatched receipts.
8. Email receipt to the payer and a notification to the merchant.
9. Audit trail of every state change.

## Out of scope for the first release

Self-signup, merchant login portal, SaaS plans and billing, invoices and tax documents, payment links as a separate product, refunds in the app (refund in the provider dashboard), payouts, multi-currency, split payments, SDKs, a public developer portal, double-entry ledger, mobile apps.

## Commercial rules [Rec]

- Charge a fixed fee for development and hosting. Do not take a percentage of transactions and do not hold funds.
- Merchant 2 owns their Till and Paystack account. They create their own Daraja app and go live with their own shortcode.
- Have a short written agreement with merchant 2 covering credential custody, data processing, uptime expectations and liability.
- Do not onboard further merchants until the legal gate in `09-COMPLIANCE.md` is cleared.

## Success criteria for the pilot

- 30 consecutive live payments with zero double-credits and zero payments marked paid without provider evidence.
- Every pending payment resolves to a final state within its expected time, or shows in the review list.
- A real week of Till payments reconciles with no unexplained differences.
- A restore from backup has been tested once.
- Merchant 2 can take payments without help from you after setup.

## Assumptions

- Currency is KES only.
- M-PESA amounts are whole shillings. Paystack amount units must be confirmed in the spike [R].
- Volume is below 100 payments per day.
- You are comfortable operating a Laravel app on shared hosting for the pilot.
