# Milestone M2b-C: first operator and seeders

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-c.zip`. No migration.

## Why the reset email failed
`billing@markide.example` is the merchant's contact address, not a login. Only operator accounts can sign in to /admin, and none existed. Password reset is now switched off for the admin panel: operators are created by seeding or artisan, not by email.

## Create the first operator
Set these in `.env` (or the shell):

    PAYHUB_OPERATOR_EMAIL=you@example.com
    PAYHUB_OPERATOR_NAME="Your Name"
    PAYHUB_OPERATOR_PASSWORD=          # blank = generate one, printed once

Then run `php artisan db:seed`. It creates the operator and the merchant "Markide (own)". Running it again changes nothing. In production a password is required.

Sign in at /admin. Change the password under your profile, then set up the authenticator app.

## Checks
- 255 tests pass, including the seeder tests (creation, idempotency, production guard, no reset page).
- Pint and PHPStan clean.
- `migrate:fresh --seed` and `db:seed` run end to end: one operator, one merchant.
