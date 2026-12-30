# Milestone M2b-F: passkeys (second factor)

Status: written, NOT run. Two things must be done on your machine first, and the browser steps need a real device.

## 1. Swap the package (recommended)

`laragear/webauthn` is abandoned: Composer says so, and its README says it has been superseded by `laravel/passkeys`. Switch now, before anything depends on it:

    composer remove laragear/webauthn
    rm -rf config/webauthn.php app/Http/Controllers/WebAuthn resources/js/vendor/webauthn
    php artisan migrate:rollback --path=database/migrations/2026_12_29_220435_create_webauthn_credentials.php
    composer require laravel/passkeys
    php artisan vendor:publish --tag=passkeys-migrations
    php artisan vendor:publish --tag=passkeys-config
    php artisan migrate

Then apply this bundle. It replaces `config/passkeys.php` with Payhub's settings.

## 2. Apply and check

    scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-f.zip
    npm install --no-save @laravel/passkeys   # optional: not needed, the bundle's own script is used

Run `php artisan test`, `./vendor/bin/pint` and `./vendor/bin/phpstan analyse`, then send me the output.

## 3. Test it in a browser (needs a passkey device)

- Use `http://localhost:8000`. Passkeys do not work on `127.0.0.1` or IP addresses. Set `APP_URL=http://localhost:8000`.
- Sign in with your password, go to Profile, press **Add passkey**, approve on your device. The passkey should appear in the list.
- Sign out and sign in again. After the password, choose **Use passkey** and approve. You should land in the dashboard.
- Remove the passkey from Profile. Sign-in with it should then fail.

## Known gaps
- The browser script was checked for syntax only. The registration and sign-in messages are the part most likely to need adjusting.
- Passkey sign-in is a second factor after the password. Passwordless sign-in is not included.
- Deleting an account also deletes its passkeys (the table cascades on the user).
