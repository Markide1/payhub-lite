# Milestone M2b-E: dashboards, email design, account fixes

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-e.zip`. No migration.

## What changed
- **Dashboard by role.** Operators see the whole business. A merchant user sees their own merchant: paid in the last 30 days, payments waiting for an M-PESA statement, payments under review, and how many connections are ready.
- **Emails.** Every email carries the Payhub logo, a footer with support contact, and a single brand (`PAYHUB_BRAND_NAME`), whatever `APP_NAME` says. Set `APP_NAME="payhub-lite"` in `.env` so the sender name matches.
- **Profile.** The email field now explains that changing it needs the current password, then a link is sent to the new address.
- **Delete my account.** In the user menu. Asks for the current password. Removes the name, email, password, two-factor setup and sign-in sessions. Keeps payment, statement and audit records, and the merchant itself.
- **Send invitation.** On the merchant page, for operators. Sends a fresh link and stops older links for that address.
- **Merchant users** no longer see Delete on the merchant page.

## Before you test
- Local: set `QUEUE_CONNECTION=sync` in `.env` so emails are sent immediately. In production run `php artisan queue:work`.
- Replace `public/images/payhub-logo.png` with your real logo (same size or smaller, PNG).
- Set `PAYHUB_SUPPORT_EMAIL` to the address customers should write to.
