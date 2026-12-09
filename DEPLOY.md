# Deploy Mavvix Backend to dash.mavvix.com (Hostinger)

**Release gate:** The source repository is currently public. Deployment and live acceptance are not yet verified. Public `mavvix.com` should not be switched away from the existing lead provider until a full acceptance test passes.

## Environment prerequisites

1. Verify the Hostinger plan supports PHP **8.3+**, PHP extensions for Laravel/Filament, MySQL and SSH/Composer. Laravel 13 requires PHP 8.3+. Check Hostinger PHP version; do not assume shared hosting includes all needed extensions.
2. Create `dash.mavvix.com` as a separate site with valid TLS. Set its document root to **Laravel's `public/`**; never expose `.env`, `vendor/`, `storage/` or git source to the web.
3. Create a private MySQL database and restricted DB account. Schedule backups and test a restore. Maintain a separate migration credential only when operationally practical.
4. Clone `git@github.com:mykholy/mavvix-backend.git` using a deploy key restricted to this repository. Keep private keys only on your server or deployment provider.

## Install

```bash
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
# First installation only: never overwrite an existing .env or regenerate an existing APP_KEY.
test ! -e .env && cp .env.example .env && php artisan key:generate
# Fill .env with the real DB configuration, APP_URL, and SHA256 token digests.
php artisan migrate --force
php artisan filament:assets
php artisan optimize
php artisan mavvix:health
php artisan mavvix:release-preflight
php artisan mavvix:admin
```

Enforce `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://dash.mavvix.com`, `SESSION_SECURE_COOKIE=true`. Use `chmod 600 .env` and a secure owner. Configure PHP-FPM/OpenLiteSpeed reload and writable `bootstrap/cache` and `storage`.

## Authentication, secrets and permissions

Generate **separate** random tokens for lead ingestion and privileged management: `openssl rand -hex 32`. Hash using `printf '%s' "$TOKEN" | sha256sum` locally. Set Laravel hash-only env values:
- `MAVVIX_INGEST_TOKEN_SHA256`: ingest Bearer digest.
- `MAVVIX_MANAGEMENT_TOKEN_SHA256`: distinct management Bearer digest.

Store raw ingest token only in Next.js server env `MAVVIX_CONTROL_TOKEN`. Never put Bearer credentials in page JS, analytics, CI output, GitHub files, or screenshots.

Create the admin interactively with `php artisan mavvix:admin`, then enroll in required authenticator-app MFA and securely store recovery codes. If possible, protect `/admin` behind an IP allowlist or Cloudflare Access.

## Staging acceptance (must pass)

1. `GET /api/v1/health` returns 200 and `{"ok":true}` with database available and HTTP 503 when DB unavailable.
2. Invalid/missing ingest token returns 401, and using ingest token on management endpoints returns 401.
3. Synthetic contact and partner leads saved; inspect in `/admin` with expected ID and fields.
4. Same key+payload returns exactly one row, retry 200 `duplicate:true`; key with changed payload returns 409.
5. Sixth distinct lead for one actor within 15 minutes returns 429; a new actor succeeds.
6. Management status changes produce correct activity record; unauthorized access denied.
7. Full `php artisan test`; inspect logs without PII and confirm DB data survives redeploy/restart.
8. Verify GA4 `generate_lead` only after durable API receipt, not on WhatsApp handoff or failed saves.
9. Backup/restore test; import preexisting Supabase leads with dry run, compare exact counts and IDs.
10. Flip Next.js `LEADS_STORAGE=remote_api` only after all checks, monitor and retain a documented rollback path.

## Rollback

Restore the old Next.js `LEADS_STORAGE` and provider env without destroying any Laravel rows. Export/reconcile leads created after cutover **before** switching to old provider or customer enquiries could be split across DBs.

## Compatibility notes

CI exercises SQLite and MySQL 8.4; production behavior and concurrency must still be checked on the intended host. The read-only preflight command validates configuration and required schema columns, not live intake, pending migrations or backup readiness. A verified `composer.lock` is committed; install from it, never resolve new versions on production. Run `composer validate --strict`, `composer audit --locked --no-dev` and the full test suite before deployment. Verify the target PHP platform with `composer check-platform-reqs --no-dev`. No secret or customer data may be committed.
