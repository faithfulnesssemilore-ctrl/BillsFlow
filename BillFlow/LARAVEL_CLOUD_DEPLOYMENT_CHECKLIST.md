# BillFlow Laravel Cloud Deployment and Remaining Work Checklist

Use this document while preparing Laravel Cloud and configuring external services. Replace `<laravel-cloud-domain>` with the final HTTPS domain assigned to BillFlow.

## 1. External Service URLs

Set these URLs only after the Laravel Cloud application domain is available.

| Service | Setting | URL or value |
| --- | --- | --- |
| Application | `APP_URL` | `https://<laravel-cloud-domain>` |
| Paystack callback | Application callback URL | `https://<laravel-cloud-domain>/<team-slug>/billing/callback` |
| Paystack webhook | Webhook URL | `https://<laravel-cloud-domain>/webhooks/paystack` |
| Brevo | SMTP host | `smtp-relay.brevo.com` |
| Brevo | SMTP port | `587` |
| Brevo | SMTP security | `TLS` |

The Paystack callback route is team-prefixed, but the application redirects it to the billing page. The Paystack webhook route is public and is protected by HMAC signature verification.

## 2. Laravel Cloud Environment Variables

### Application

```dotenv
APP_NAME=BillFlow
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://<laravel-cloud-domain>

LOG_CHANNEL=stack
LOG_LEVEL=warning

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Use Laravel Cloud for the database, Redis, queue worker, and scheduled-task configuration where available.

### Database and queue

Laravel Cloud production should use MySQL. Local development may use Neon PostgreSQL through the named `neon` connection.

Add the Neon URL only to environments that need Neon access:

```dotenv
NEON_DATABASE_URL=postgresql://user:password@host/database?sslmode=require
NEON_DB_SSLMODE=require
```

Laravel Cloud production can use its normal MySQL variables:

```dotenv
DB_CONNECTION=mysql
DB_URL=
DB_HOST=
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
```

Do not use the local SQLite database in production. Do not put Neon and MySQL credentials in the same application connection when both databases are meant to be separate environments.

The repository includes `app:copy-neon-to-mysql` for a resumable application-data copy. It uses Laravel database connections and standard Eloquent/table APIs rather than PostgreSQL or MySQL SQL dumps.

Before running the copy command:

1. Run migrations against the MySQL target.
2. Confirm `NEON_DATABASE_URL` points to the source Neon database.
3. Confirm `DB_CONNECTION=mysql` and the MySQL target credentials are correct.
4. Run `php artisan app:copy-neon-to-mysql --chunk=500`.
5. Verify counts and financial totals after the copy.

The command copies application records in foreign-key-safe order. It defers `users.current_team_id` until teams exist. It does not copy cache, queue jobs, sessions, or password-reset records.

Recommended production services:

- Managed production MySQL database
- Redis for cache and queues if the Laravel Cloud plan supports it
- Dedicated queue worker
- Scheduled task runner
- Persistent or object-backed storage for generated files if needed

### Paystack

```dotenv
PAYSTACK_PUBLIC_KEY=
PAYSTACK_SECRET_KEY=
PAYSTACK_BASE_URL=https://api.paystack.co
```

Before enabling live checkout:

- Create Starter, Pro, and Enterprise plans in Paystack.
- Copy each Paystack plan code into the BillFlow plans table.
- Configure `https://<laravel-cloud-domain>/webhooks/paystack` in the Paystack dashboard.
- Use test-mode keys while validating checkout.
- Test the callback, subscription creation, renewal, cancellation, and replay behavior.

Paystack dashboard steps:

1. Open the Paystack dashboard.
2. Create monthly subscription plans.
3. Add the generated plan codes to the BillFlow plan records.
4. Set the webhook URL to `https://<laravel-cloud-domain>/webhooks/paystack`.
5. Set the callback or return URL to `https://<laravel-cloud-domain>/<team-slug>/billing/callback` for testing.
6. Confirm test-mode events are received before switching to live mode.

### Brevo SMTP

Create a Brevo SMTP key and configure:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="BillFlow"
```

Replace `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` with Brevo values for the verified sender identity. Never commit real keys or passwords.

For Brevo transaction notifications, also verify:

- Sender address and sender name
- Sending-domain DNS records
- SPF, DKIM, and DMARC
- Production sending limits
- Bounce and complaint handling

### Push Notifications

No push notification provider is currently configured in the repository. Choose and document the provider before implementation, then add only the required credentials through Laravel Cloud secrets.

Possible provider configuration areas:

- Web Push with VAPID keys
- Firebase Cloud Messaging
- OneSignal
- Another push provider

Required implementation decisions:

- Browser or mobile platform support
- Subscription/device registration
- Consent and opt-in flow
- Notification preferences
- Revocation and unsubscribe handling
- Production credential and key storage

## 3. Laravel Cloud Deployment Steps

- [ ] Create or connect the Laravel Cloud project.
- [ ] Connect the BillFlow repository and select the production branch.
- [ ] Enable Deploy hook in Laravel Cloud under Settings > Deployments.
- [ ] Add the Laravel Cloud deploy hook URL to GitHub as repository secret `LARAVEL_CLOUD_DEPLOY_HOOK`.
- [ ] Confirm GitHub Actions workflow `CI` passes on `main` before deployments.
- [ ] Confirm GitHub Actions workflow `Deploy to Laravel Cloud` receives the successful commit hash.
- [ ] Configure the production PHP, Composer, Node, and build settings.
- [ ] Provision a Laravel Cloud production MySQL database.
- [ ] Set `DB_CONNECTION=mysql` and the Laravel Cloud MySQL credentials.
- [ ] Run production migrations.
- [ ] If migrating existing local Neon data, run migrations on MySQL first and then run `php artisan app:copy-neon-to-mysql --chunk=500`.
- [ ] Seed required subscription plans or import plan configuration.
- [ ] Configure `APP_KEY`, `APP_URL`, and all production secrets.
- [ ] Configure the queue connection and start a queue worker.
- [ ] Configure scheduled tasks.
- [ ] Configure logs and error monitoring.
- [ ] Configure Brevo SMTP and verify a test email.
- [ ] Configure Paystack test keys and plan codes.
- [ ] Register the Paystack webhook URL.
- [ ] Configure the Paystack callback URL.
- [ ] Test Paystack checkout and subscription activation in test mode.
- [ ] Replay a Paystack webhook and verify idempotency.
- [ ] Configure an HTTPS custom domain.
- [ ] Update `APP_URL` and all external callback/webhook URLs after the domain is final.
- [ ] Switch to production Paystack keys only after test-mode validation.
- [ ] Perform a production smoke test.
- [ ] Configure backups and restore testing.

## 4. Core Product Work Still Remaining

### Public invoice flow

- [ ] Generate signed public invoice links.
- [ ] Add a public invoice view for customers.
- [ ] Enforce expiry and signature validation.
- [ ] Add public payment handling.
- [ ] Prevent tenant-boundary bypasses through public routes.
- [ ] Add tests for valid, expired, tampered, and cross-tenant links.

### Email delivery

- [ ] Add invoice email templates.
- [ ] Add email invoice delivery.
- [ ] Add payment receipt emails.
- [ ] Add trial-expiry and renewal reminder emails.
- [ ] Add overdue-invoice reminder emails.
- [ ] Add subscription status emails.
- [ ] Add email delivery retry and failure logging.
- [ ] Add Brevo SMTP configuration and sender verification.
- [ ] Add tests for email content and recipient selection.

### Push notifications

- [ ] Select the push notification provider.
- [ ] Implement push subscriptions or device registration.
- [ ] Implement notification preference settings.
- [ ] Add invoice, payment, overdue, and subscription notifications.
- [ ] Add opt-out, revoke, and unsubscribe behavior.
- [ ] Add delivery logging and failure handling.
- [ ] Add tests for registration and notification dispatch.

### Invoice templates

- [ ] Create a template-selection model or configuration.
- [ ] Add multiple branded invoice templates.
- [ ] Add tenant logo and brand-color settings.
- [ ] Add template preview.
- [ ] Add template selection to invoice settings.
- [ ] Ensure every template produces accessible, print-ready PDFs.
- [ ] Add tests or snapshots for all templates.

### Subscription lifecycle

- [ ] Implement paid-plan downgrade behavior.
- [ ] Implement subscription cancellation behavior.
- [ ] Implement reactivation behavior.
- [ ] Process renewal events.
- [ ] Process failed-payment events.
- [ ] Restrict invoice creation when a subscription expires.
- [ ] Add scheduled expired-subscription enforcement.
- [ ] Add billing history.
- [ ] Add subscription history.
- [ ] Add renewal reminders.
- [ ] Add cancellation confirmation and retention behavior.
- [ ] Add tests for renewal, failure, cancellation, expiry, downgrade, and replay.

### Recurring invoices

- [ ] Define recurring schedule and interval settings.
- [ ] Create recurring invoice configuration.
- [ ] Generate scheduled invoices.
- [ ] Skip or report failed generations.
- [ ] Support pause, resume, cancel, and next-run dates.
- [ ] Add tenant-level limits and subscription checks.
- [ ] Add tests for schedule boundaries and missed runs.

### Credits, refunds, and adjustments

- [ ] Define credit-note behavior.
- [ ] Support refunds against recorded payments.
- [ ] Support invoice corrections and adjustments.
- [ ] Record audit history for financial changes.
- [ ] Prevent invalid refund and credit actions.
- [ ] Add tests for over-refund, partial refund, and ledger consistency.

### Client portal

- [ ] Create client authentication or secure magic-link access.
- [ ] Show client invoice history.
- [ ] Show invoice status and balance due.
- [ ] Show payment history and receipts.
- [ ] Add secure download links.
- [ ] Add tests for client isolation and authorization.

### Reporting and dashboard

- [ ] Add revenue totals.
- [ ] Add overdue-invoice totals.
- [ ] Add cash-flow reporting.
- [ ] Add invoice status trends.
- [ ] Add client revenue reporting.
- [ ] Add date-range filters.
- [ ] Add CSV exports.
- [ ] Add PDF exports where useful.
- [ ] Add tests for report calculations and tenant isolation.

### Exports and imports

- [ ] Add invoice CSV export.
- [ ] Add payment CSV export.
- [ ] Add client CSV export.
- [ ] Add reporting exports.
- [ ] Add client import with validation and duplicate handling.
- [ ] Add import failure reports.
- [ ] Add tests for malformed and cross-tenant data.

### Administration and tenant management

- [ ] Add plan-management administration.
- [ ] Enforce team-member limits from plan configuration.
- [ ] Add plan change audit history.
- [ ] Add tenant status and suspension controls.
- [ ] Add support-oriented read-only access if needed.
- [ ] Add tests for plan limits and authorization.

### Scheduled tasks and background processing

- [ ] Mark overdue invoices on schedule.
- [ ] Run expired-subscription checks.
- [ ] Generate recurring invoices.
- [ ] Send renewal and overdue reminders.
- [ ] Retry failed email and push deliveries.
- [ ] Prune expired public links and old temporary files.
- [ ] Configure Laravel Cloud scheduler.
- [ ] Configure and monitor queue workers.

### Audit and compliance

- [ ] Add audit logging for invoice changes.
- [ ] Add audit logging for payment changes.
- [ ] Add audit logging for plan and subscription changes.
- [ ] Add audit logging for client changes.
- [ ] Add data-export support.
- [ ] Add account/data deletion support where required.
- [ ] Document retention policies.
- [ ] Review privacy and consent requirements.

### Security and reliability

- [ ] Add rate limiting to login, public invoice, payment, and webhook routes.
- [ ] Add security headers.
- [ ] Add CSRF and authorization regression tests.
- [ ] Add public-route signature and expiry tests.
- [ ] Add production error monitoring.
- [ ] Add uptime monitoring.
- [ ] Add database backup and restore tests.
- [ ] Add queue failure alerting.
- [ ] Add secret rotation procedures.
- [ ] Review dependencies and run security checks before release.

### Accessibility and quality

- [ ] Run WCAG 2.2 AA checks on all user-facing screens.
- [ ] Test keyboard navigation.
- [ ] Test screen-reader announcements and form errors.
- [ ] Test mobile layouts and text scaling.
- [ ] Test every invoice template for contrast and print accessibility.
- [ ] Add automated browser tests for critical workflows.
- [ ] Run the complete test suite in production-like configuration.

## 5. Validation Before Production

- [ ] Fresh migrations succeed.
- [ ] Full test suite passes.
- [ ] Frontend build succeeds.
- [ ] Invoice creation, PDF download, payment, and tenant isolation pass.
- [ ] Subscription quota and trial enforcement pass.
- [ ] Paystack test checkout succeeds.
- [ ] Paystack test webhook succeeds.
- [ ] Duplicate Paystack webhook is ignored.
- [ ] Brevo test email arrives and sender identity is verified.
- [ ] Queue worker processes jobs reliably.
- [ ] Scheduled tasks execute reliably.
- [ ] Production logs and alerts work.
- [ ] Custom domain and HTTPS work.
- [ ] `APP_URL` and external callback URLs use the final domain.
- [ ] No secrets are committed to source control.

## 6. Final Production URLs to Confirm

After Laravel Cloud provisioning, record the final values here:

- Laravel Cloud application URL: `https://<laravel-cloud-domain>`
- Paystack webhook URL: `https://<laravel-cloud-domain>/webhooks/paystack`
- Paystack callback URL: `https://<laravel-cloud-domain>/<team-slug>/billing/callback`
- Brevo sender domain: `<verified-sender-domain>`
- Production queue worker: `<configured>`
- Production scheduler: `<configured>`
- Production database: `<configured>`
- Production Redis/cache: `<configured>`
