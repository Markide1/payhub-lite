# 15. Go-live checklist

Tick every line, with a date and evidence link, before `PAYHUB_LIVE_MODE_ENABLED=true`.

## Provider readiness

- [ ] Paystack live account active; live keys stored in the app; webhook URL set in the Paystack dashboard
- [ ] Spike results in `05-PROVIDER-PAYSTACK.md` filled in (amount unit, limits, test mode behaviour)
- [ ] Daraja go-live completed for the Till; credentials stored; STK confirmed with a KES 1 live payment
- [ ] Two real Till exports gathered; parser tested on sanitised copies
- [ ] KES 1 live payment per provider and per merchant, visible in provider records and in Payhub

## Application

- [ ] All mandatory scenarios in `12-TESTING.md` pass in CI
- [ ] Larastan and Pint clean
- [ ] `APP_DEBUG=false`, HTTPS enforced, secure cookies
- [ ] MFA on every operator account
- [ ] No secrets in repo history (`gitleaks` run)
- [ ] Rate limits verified manually
- [ ] Credentials never appear in Filament pages or logs (test passes)

## Operations

- [ ] Cron and queue running, heartbeat alert works (test by stopping it)
- [ ] Alerts for stuck payments, failed events, dead webhooks reach you
- [ ] Backup running; restore drill done and dated: ______
- [ ] Runbooks read once by whoever operates the system
- [ ] Static IP or allowlist needs checked

## Legal and business

- [ ] G1 to G8 in `09-COMPLIANCE.md` cleared for this merchant
- [ ] Privacy notice live on the pay page
- [ ] Service agreement and data processing terms signed (merchant 2)
- [ ] Fixed fee agreed; no percentage taken
- [ ] Support contact published

## First live week

- [ ] Only KES 1 to 100 payments for 2 days
- [ ] Daily check of pending, review and unmatched lists
- [ ] Compare Payhub totals to Paystack dashboard and Till statement at the end of the week
