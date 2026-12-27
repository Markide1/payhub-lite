# 10. Setup: commands to start and run the project

Tested assumptions: Docker 29.10.2, Laravel Installer 5.33.0, Composer 2.11.4, PHP 8.3.37, Node 22.23.3.
Check PHP extensions first: `php -m | grep -Ei 'pdo_mysql|mbstring|intl|bcmath|curl|openssl|zip|redis'`. If `redis` is missing, the guide uses Predis (pure PHP).

## 1. Create the project and drop the bundle in

```bash
cd ~/projects
composer create-project laravel/laravel payhub-lite && cd payhub-lite

# bundle: docker-compose.yml, docker/, docs/, .github/, .env.lite.example, phpstan.neon
unzip ../payhub-lite-docs.zip && cp -a payhub-lite-docs/. . && rm -rf payhub-lite-docs
```

Use `cp -a payhub-lite-docs/. .` (not `cp -r payhub-lite-docs/*`) so dotfiles such as `.github/` and `.env.lite.example` are copied.

```bash
cat .gitignore.additions >> .gitignore && rm .gitignore.additions
```

Alternative with the installer: `laravel new payhub-lite` and choose no starter kit, MySQL and Pest. Run `laravel new --help` to see the non-interactive flags for your installer version.

## 2. Start MySQL, Redis and Mailpit

```bash
docker compose up -d
docker compose ps                      # wait until mysql and redis show "healthy"
docker compose logs -f mysql           # optional
```

Host ports: MySQL `3307`, Redis `6380`, Mailpit SMTP `1025`, Mailpit UI `http://localhost:8025`. These avoid clashing with services already on 3306 and 6379. Override with `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT` in a `.env` that Compose can read, or edit the compose file.

Reset everything (destroys local data): `docker compose down -v`.

## 3. Configure `.env`

Open `.env` and replace the DB, Redis, queue, cache and mail lines with the values in `.env.lite.example`. Keep the generated `APP_KEY`.

```bash
php artisan key:generate      # only if APP_KEY is empty
```

## 4. Install packages

```bash
composer require filament/filament:"^5.0" predis/predis
composer require --dev pestphp/pest pestphp/pest-plugin-laravel larastan/larastan --with-all-dependencies
./vendor/bin/pest --init

php artisan filament:install --panels      # panel id: admin, path: admin
php artisan install:api                    # creates routes/api.php; we use our own hashed API keys, so Sanctum is unused
```

`filament:install --panels` creates `app/Providers/Filament/AdminPanelProvider.php` and registers it in `bootstrap/providers.php`. Check that registration exists.

Follow the on-screen prompts. If a command or option differs in your Filament 5 release, check https://filamentphp.com/docs.

## 5. Frontend assets

```bash
npm install
npm run build
```

Optional: create a custom Filament theme later (`php artisan make:filament-theme admin`) and add its CSS file to the `vite.config.js` input.

## 6. Database

```bash
php artisan migrate
php artisan make:filament-user            # operator account; use a strong password
php artisan test
```

## 7. Generate the application skeleton (no logic yet)

> Milestone M2a (`docs/milestones/M2a.md`) already ships the models, migrations and enums. If you apply M2a, **skip the `make:model` lines below** and run only the `mkdir` and `make:filament-resource` lines. If you already ran `make:model`, delete the generated `app/Models/*.php` (except `User.php`), `database/factories/*` (except `UserFactory.php`) and the generated `*_create_*_table.php` migrations before applying M2a.

```bash
php artisan make:model Merchant -mf
php artisan make:model ProviderConnection -mf
php artisan make:model ApiKey -m
php artisan make:model Payment -mf
php artisan make:model PaymentAttempt -mf
php artisan make:model ProviderEvent -m
php artisan make:model PaymentEvent -m
php artisan make:model WebhookEndpoint -m
php artisan make:model WebhookDelivery -m
php artisan make:model TillStatementImport -m
php artisan make:model TillTransaction -m
php artisan make:model AuditLog -m

mkdir -p app/Payments/{Actions,Contracts,Data,Enums,Gateways/{Paystack,Daraja,TillManual},Services}
mkdir -p app/Webhooks/{Inbound,Outbound}
mkdir -p app/Http/Controllers/{Api,Hooks,Pay}

php artisan make:filament-resource Merchant --generate
php artisan make:filament-resource ProviderConnection
php artisan make:filament-resource Payment --view
php artisan make:filament-resource ProviderEvent --view
php artisan make:filament-resource WebhookEndpoint
php artisan make:filament-resource TillStatementImport
```

Remember: no file over 150 lines, and Filament resources must call Actions instead of holding payment logic.

## 7b. Routing note

Merchant API routes go in `routes/api.php` (served under `/api`, so `/api/v1/payments`). Provider hooks and the pay page must not sit under `/api` and must not use CSRF. Register a third routes file in `bootstrap/app.php`:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    then: function () {
        Route::middleware('api')->group(base_path('routes/hooks.php'));   // /hooks/...
    },
)
```

The `api` middleware group has no CSRF and no session. Keep the pay page (`/pay/...`) in `routes/web.php` so it has CSRF and sessions.

## 7c. Applying a milestone zip

Use the script instead of copying by hand. It also clears Laravel's compiled caches, which matters: `cp -a` keeps each file's old timestamp, so Laravel can keep serving a stale compiled Blade view and your template changes seem to have no effect.

```bash
scripts/apply-bundle.sh ~/Downloads/payhub-lite-m5.zip
```

It copies the files, clears caches, runs any `apply-*.py` helper from the bundle, then runs Pint, PHPStan and the tests and prints one PASS or FAIL line for each. It never commits. If you copy by hand, run `php artisan optimize:clear` afterwards.

## 8. Run it every day

Terminal layout:

```bash
docker compose up -d                  # services
composer run dev                      # server, queue worker, log viewer and Vite (Laravel's dev script)
```

If your skeleton has no `dev` script, run these in separate terminals:

```bash
php artisan serve                     # http://localhost:8000  (admin at /admin)
php artisan queue:work --tries=3
php artisan schedule:work
npm run dev
```

Useful:

```bash
php artisan migrate:fresh --seed      # rebuild local database
php artisan test --parallel
./vendor/bin/pint                      # code style
./vendor/bin/phpstan analyse           # static analysis
php artisan route:list --path=hooks
```

## 9. Receive provider callbacks locally

Providers need a public HTTPS URL.

```bash
cloudflared tunnel --url http://localhost:8000
# or: ngrok http 8000
```

Set `APP_URL` to the tunnel URL while testing. Avoid the words "mpesa" and "safaricom" in any callback URL you register [R].

## 10. Git: init, branches, push

```bash
git init -b main
git status                                # confirm .env and vendor/ are ignored
git add -A
git commit -m "chore: bootstrap Laravel, Filament and Payhub Lite docs"

git branch devs                           # integration branch
git remote add origin git@github.com:<your-user>/payhub-lite.git
git push -u origin main
git switch devs
git push -u origin devs
```

If a repository already exists: `git branch -M main` renames the current branch.
If you meant a branch named `dev` rather than `devs`: `git branch -m devs dev` and `git push origin -u dev && git push origin --delete devs`.

### Branch model

| Branch | Purpose |
|---|---|
| `main` | Production-ready. Tagged releases only. Protected: pull request, passing CI, no direct pushes |
| `devs` | Integration. All feature branches merge here |
| `feature/<name>` | Branch from `devs`, merge back by pull request |
| `fix/<name>` | Bug fixes from `devs` |
| `hotfix/<name>` | Branch from `main` for urgent production fixes, merge to `main` then back to `devs` |

```bash
git switch devs && git pull
git switch -c feature/paystack-checkout
# work, commit often
git push -u origin feature/paystack-checkout
# open a PR into devs
```

Release:

```bash
git switch main && git pull
git merge --no-ff devs
git tag -a v0.1.0 -m "Pilot release"
git push origin main --tags
```

Commit style: `feat:`, `fix:`, `docs:`, `test:`, `chore:`, `refactor:`.

## 11. Troubleshooting

| Symptom | Fix |
|---|---|
| `SQLSTATE[HY000] [2002]` | Containers not healthy, or DB_PORT is not 3307 |
| `Class "Redis" not found` | Set `REDIS_CLIENT=predis` and install `predis/predis` |
| MySQL port already used | Change `FORWARD_DB_PORT` and `DB_PORT` together |
| Tests touch the dev database | Create `.env.testing` with `DB_DATABASE=payhub_lite_test` |
| Filament admin shows unstyled | Run `npm run build` and `php artisan filament:upgrade` |
| Callback 419 error | Hook routes must live in `routes/hooks.php` (no CSRF), see the routing note below |
