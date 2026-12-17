# 11. Deployment

## Pilot target: shared hosting

Shared hosting is acceptable for the pilot with your own Till plus one client. Move to a small VPS before a third party relies on it heavily.

### Pre-flight checks on the host

| Check | How |
|---|---|
| PHP 8.3 with `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `curl`, `openssl` | `php -m` via SSH or a temporary phpinfo that you delete |
| Outbound HTTPS to providers | `curl -sS https://api.paystack.co` and the Daraja sandbox URL from the server |
| Callbacks not blocked by a WAF (ModSecurity) | Send a test POST with a JSON body to `/hooks/...` from outside |
| SSH and Composer | `composer --version` |
| Cron every minute | Control panel cron |
| Document root can point to `public/` | Otherwise place the app one level above `public_html` and symlink `public` |
| MySQL 8 or compatible | Check version, `utf8mb4` |
| Free TLS certificate | Required |
| Static outbound IP | Ask the host; some providers or merchants may need allowlisting |
| Backups | Host backups are not enough. Add your own |

### Layout

```
/home/user/payhub/            app code, vendor, .env, storage   (NOT web-readable)
/home/user/public_html/       contents of payhub/public  (or symlink)
```

Edit `public_html/index.php` paths if the app sits outside the web root.

### Release procedure

```bash
ssh user@host
cd ~/payhub
git fetch && git checkout main && git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan filament:cache-components
php artisan queue:restart
```

If the host has no Node, run `npm run build` locally or in CI and upload `public/build`.

### Cron

```
* * * * * cd /home/user/payhub && php artisan schedule:run >> /dev/null 2>&1
```

In `routes/console.php` schedule `queue:work --stop-when-empty --max-time=55` every minute when using the database queue on shared hosting, and `payments:expire`, `payments:reconcile`, `webhooks:dispatch` as in `02-ARCHITECTURE.md`. Add a heartbeat: the scheduler pings a monitor URL every 5 minutes, and you get an alert if it stops.

### Production `.env` essentials

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pay.yourdomain.co.ke
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
PAYHUB_LIVE_MODE_ENABLED=false     # flip to true only after the go-live checklist
```

### Backups and recovery

- Daily MySQL dump (`mysqldump --single-transaction`), compressed, encrypted, copied off the server.
- Keep 7 daily, 4 weekly, 6 monthly.
- Back up `storage/app` (statement files) weekly.
- RPO target: 24 hours. RTO target: 4 hours. [Rec for pilot]
- Restore drill: restore into a scratch database, run `php artisan migrate:status`, check payment counts. Record the date. Do this before live mode and every quarter.

### Monitoring

- Uptime check on `/up` and the pay page.
- Alerts (email is enough): failed jobs, provider events in `failed`, payments `PENDING` longer than 10 minutes, `REQUIRES_REVIEW` older than 24 hours, webhook deliveries `dead`, scheduler heartbeat missing, signature failures above 5 in 10 minutes.
- Laravel logs rotate daily, kept 14 days, no secrets.

### CI

`.github/workflows/ci.yml` runs Pint, Larastan and tests on pull requests to `devs` and `main`. Deploy remains a manual step in the pilot.

## Moving to a VPS (before merchant 2 depends on it)

- Ubuntu LTS, Nginx, PHP-FPM 8.3, MySQL or managed MySQL, Redis with AOF and `noeviction`.
- Supervisor for `queue:work`, systemd timer or cron for the scheduler.
- Firewall: only 80, 443 and SSH (key only).
- Static IP, automatic security updates, fail2ban.
- Same release procedure; zero-downtime later with a symlinked releases folder.
