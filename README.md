# Mavvix Backend

Private Laravel 13 + Filament 5 + MySQL backend for `dash.mavvix.com`. Source repository: `mykholy/mavvix-backend`.

**Deployment is not active.** The public Next.js site continues storing leads with its existing provider until MySQL, dashboard auth, migration and end-to-end tests pass. The website adapter remains [Draft PR #33](https://github.com/mykholy/mavvix-software/pull/33).

## Architecture

- `https://dash.mavvix.com/admin` — Filament CRM: lead list/search/status, internal notes, dashboard counts, mandatory TOTP MFA. Admin role required.
- `POST /api/v1/leads` — authenticated server-to-server contact/partner lead intake. Requires a separate 32+-character Bearer token, a UUID Idempotency-Key and a SHA-256 X-Mavvix-Actor.
- `GET /api/v1/health` — checks DB connectivity and fails closed with HTTP 503 when unavailable.
- `GET /api/v1/leads`, `GET /api/v1/leads/{id}`, `PATCH /api/v1/leads/{id}/status`, `GET /api/v1/dashboard/overview` — private management API requiring a second, distinct Bearer token.
- MySQL-backed atomic idempotency and shared per-actor rate limit (5 new leads per 15 minutes), audit history for status transitions.
- No public lead listing, open registration, or direct browser access to management tokens.

## Stack

PHP 8.3+ (Laravel 13 supports PHP 8.3–8.5), Composer 2, Laravel 13, Filament 5, MySQL 8+, HTTPS. The web server's document root **must be `public/`** and not the repository root.

## Install (staging first)

```bash
composer install --prefer-dist --no-interaction
cp .env.example .env
php artisan key:generate
# Populate DB_*, APP_URL, APP_DEBUG=false, token hashes in .env
php artisan migrate --force
php artisan filament:assets
php artisan mavvix:admin
php artisan mavvix:health
php artisan test
```

Generate *two different* secrets locally using `openssl rand -hex 32`. Store only the SHA-256 digest of each secret in Laravel's `MAVVIX_INGEST_TOKEN_SHA256` and `MAVVIX_MANAGEMENT_TOKEN_SHA256`. Store the raw ingest secret **only** as `MAVVIX_CONTROL_TOKEN` in the **Next.js server** environment, never in `NEXT_PUBLIC_*`. Keep `.env`, customer exports and database backups outside Git and webroot.

## API contract

```http
POST /api/v1/leads
Authorization: Bearer <private-ingest-secret>
Content-Type: application/json
Idempotency-Key: 67d78628-5ccf-4898-92b1-61a4f4eebf80
X-Mavvix-Actor: <64-char-hex-verified-actor-hash>

{"type":"contact","data":{"locale":"ar","name":"Test Customer","phone":"01000000000","requestedService":"WhatsApp Automation","description":"This is only a staging test lead."}}
```

Expected: HTTP 201 `{"ok":true,"requestId":"MV-<UUID>","duplicate":false}`; same request/key returns HTTP 200 and `duplicate:true`; changed payload/same key returns 409; over limit returns 429; missing/wrong Bearer returns 401; invalid payload returns 422.

## Existing website integration

Next.js continues to accept same-origin POST to `/api/leads`, preserving Zod validation, hidden honeypot, origin validation, server-side visitor actor and GA4 lead receipts. In staging, opt in to Laravel by setting:

```dotenv
LEADS_INTAKE_ENABLED=true
LEADS_STORAGE=remote_api
MAVVIX_CONTROL_URL=https://dash.mavvix.com/
MAVVIX_CONTROL_TOKEN=<server-only-raw-ingest-token>
```

**Do not enable these flags on production until staging has passed full storage and security tests.** The existing `mavvix.com/admin` reads the *old* provider and will not automatically list Laravel leads; use `dash.mavvix.com/admin` after cutover.

## Legacy Supabase migration

Export authorized records as a JSON array outside the webroot, then use dry-run import followed by explicit commit after backups:

```bash
php artisan mavvix:import-legacy /private/path/legacy-leads.json
php artisan mavvix:import-legacy /private/path/legacy-leads.json --commit
```

Preserves lead IDs/request keys and rejects conflicting records. Reconcile row counts and preserved receipts before disabling any old provider.

Read [DEPLOY.md](DEPLOY.md) and [SECURITY.md](SECURITY.md) before staging or production. Install and test Composer dependencies, including a reproducible `composer.lock`, on the target PHP host before cutover.
