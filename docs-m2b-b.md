# Milestone M2b-B: merchant page sections

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-b.zip`. No migration.

## On the merchant page
- **Connections:** add, edit and verify Paystack, Daraja and Till connections. Secrets are write-only: never shown again, blank keeps the stored value, and a changed secret makes the connection unverified until verified. A connection's provider and mode cannot be changed after creation.
- **API keys:** issue a key with chosen scopes, shown once in a persistent notification, then only its prefix is shown. Revoke takes effect immediately.
- **M-PESA Till statement:** upload a statement export, see rows that need a decision with suggested payments, match a row to a payment (reason required), or mark it not ours (reason required). An import into another merchant's Till is refused.

## Notes
- The API key is passed to the browser once in the notification. It is not stored in plain text anywhere.
- Statement uploads are kept on the local disk under `statement-uploads/`. Keep backups of that folder private.
- Payments under review are still handled from the console (`payments:resolve`). They are the next section.
