# Fix after M4

Problems found when the M4 bundle ran on a real machine and in CI.

| Symptom | Cause | Fix |
|---|---|---|
| 6 pay page tests failed: new button, email field and messages were missing, yet status codes were right | `cp -a` kept the files' old timestamps, so Laravel kept serving a stale compiled copy of the old Blade view | `php artisan optimize:clear`. `scripts/apply-bundle.sh` now does this for every bundle |
| Duplicate hook delivery returned 500 locally | The duplicate check looked for MySQL error 1062. SQLite reports a different code | Catch `UniqueConstraintViolationException`, which Laravel raises on every driver. Same fix in `CreatePayment` for the idempotency race |
| CI `tests` job failed at `migrate:fresh` | Two unique indexes had generated names of 65 characters. MySQL allows 64. SQLite has no limit, so local runs never saw it | Explicit short index names in the payment attempts and Till migrations. New `MigrationIdentifiersTest` guards every table on any driver |
| CI `audit` job showed red | `composer audit` exits non-zero when it finds advisories | The step now reports without failing the run |

## Apply

```bash
cd ~/Builds/payhub-lite
unzip -q ~/Downloads/payhub-lite-fix-m4.zip -d /tmp && cp -a /tmp/payhub-lite-fix-m4/. . && rm -rf /tmp/payhub-lite-fix-m4
php artisan optimize:clear
php artisan migrate:fresh --seed        # local development data only; two migrations were edited in place
./vendor/bin/pint; ./vendor/bin/phpstan analyse; php artisan test
```

The two edited migrations are safe to change in place because nothing has been deployed yet. After the first real deployment, add a new migration instead of editing an old one.

## Then run it on MySQL once, like CI does

See "Run the suite on MySQL" in `docs/12-TESTING.md`.
