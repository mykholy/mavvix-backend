# Central CRM release gates

CI uses an isolated MySQL 8.4 database, never the production database. Passing this suite does not prove production access, cross-process concurrency, or notification delivery.

## Before deployment
- Confirm intended revision, locked dependencies, PHP 8.3+ platform requirements, private database and backups. Restore a backup in an isolated environment first.
- Follow DEPLOY.md for the first installation. For updates preserve the existing .env and APP_KEY; never regenerate the production key or run migrate:fresh.
- Validate TLS and Laravel public/ document root. Confirm environment and debug settings through the hosting panel without printing secrets.
- Run composer check-platform-reqs --no-dev and php artisan migrate:status. Apply migrations only after backup and approval, then optimize and run php artisan mavvix:health.

## Staging acceptance
- Use only an isolated staging database and synthetic test records. Keep separate ingest/management credentials. Enroll the authorized admin in TOTP.
- Exercise actual website to CRM handoff, receipt, duplicate retry and status update; confirm record survives restart. Inspect authenticated admin on mobile and desktop.
- Deliver a test notification to an authorized mailbox and verify link points to correct CRM. Confirm no secret or personal data in CI logs.
- Verify old lead provider export, reconciliation, dry-run and rollback plan. Do not switch production LEADS_STORAGE until authorized acceptance passes.
- Public health and release checks must pass through a normal visitor network. Diagnose HTTP 403 in hosting/security logs; never disable unrelated protections.

## Release decision
Record tested commit, UTC timestamp, environment, test evidence, backup/restore result and operator approval. Keep paid traffic paused until confirmed. If a gate fails, retain existing provider and reconcile any split records before rollback.
