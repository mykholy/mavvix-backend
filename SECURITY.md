# Mavvix Backend Security

This repository manages customer enquiry PII. Access must remain restricted to authorized Mavvix operators. Never commit production credentials, `.env`, SQL dumps, screenshots containing leads, or exported JSON records.

- Browser submits to same-origin Next.js; Next.js forwards to Laravel server-to-server using a private Bearer key. CORS must not be opened broadly to bypass the server boundary.
- Ingest and management credentials are separate 32+-character secrets, compared server-side using SHA-256 + constant-time comparison.
- CRM access requires explicit `is_admin`, active account, session auth and authenticator-app MFA. No public signup is enabled.
- Requests are schema-validated, size-limited, deduplicated and rate-limited; client-supplied actor hashes must only come through the authenticated, trusted Next.js server.
- All outbound errors should avoid PII. Customer data export/import must happen in a private directory outside document root.
- Restrict MySQL network access and DB account rights; use TLS and secure cookies; monitor access, rotate credentials, back up and test restore.
- Stage and validate new backends before live cutover. Keep the old database read-only until every legacy ID is reconciled.
- File a private security report to the Mavvix owner instead of publishing private lead details or suspected secrets in public issues.
