# Milestone M2b-A: operator access, MFA and the Merchant screen

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-a.zip`, then `php artisan migrate`.

## What changed
- Operators sign in with email and password, then an authenticator app (TOTP) with recovery codes. Setting `PAYHUB_REQUIRE_MFA=true` forces setup; it defaults to on in production.
- Merchant screen: name, contact email, status (active or suspended), return hosts. Public ids are generated, never typed.
- A suspended merchant cannot create payments, and its API keys are refused.
- Actions for API key issue and revoke, write-only connection credentials, and connection verification. Each writes an audit row without secrets.
- Architecture rule narrowed: it flagged a connection's own status field as a payment write. It now only checks payment code, and a planted violation is still caught.

## Not in this bundle yet
Connection and API-key screens on the merchant page, and the Till review screen. These are next.
