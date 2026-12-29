# Milestone M2b-D: accounts, invitations, email

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-d.zip`, then `php artisan migrate`.

## What it does
- **Two kinds of account.** Operators (the Payhub team) see every merchant. Merchant users see only their own merchant, cannot create merchants, and cannot change status or return hosts. A suspended merchant's users are kept out of the panel.
- **Invitations.** Creating a merchant emails its contact an invitation. The link works once, expires in 72 hours, and is stored only as a hash. The invitee chooses their name and password and is verified by having received the link. A new invitation replaces an open one. An address that already has an account is refused.
- **Password reset.** The "Forgot password" page is on, and the email uses Payhub's wording.
- **Email verification.** Accounts must confirm their email before using the panel.
- **Two-factor login.** An authenticator app, or a six-digit code by email.
- **Email templates.** Reset, verification, sign-in code and invitation. Each is rendered in the tests.

## Before you test it
- Run a queue worker, or emails will sit in the queue: `php artisan queue:work`.
- Mail goes to Mailpit at http://localhost:8025 locally (see `.env.lite.example`).
- Existing operators are unchanged. New accounts are operators unless invited.

## Not in this bundle
- Passkeys. This Filament version does not include them; they need a separate package and are a separate step.
- Resending an invitation from the merchant page.
