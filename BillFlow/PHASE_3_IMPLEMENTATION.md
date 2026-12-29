# BillFlow Phase 3 Implementation Record

## Status

Phase 3 foundational subscription and Paystack integration is implemented and validated.

Completed:

- Subscription plans
- Tenant subscriptions
- Webhook idempotency log
- Paystack service boundary
- Signed Paystack webhook endpoint
- Queued webhook processing
- Subscription activation from Paystack events
- Invoice quota enforcement
- Trial enforcement
- Livewire billing UI
- Apple-inspired billing layout
- Paystack environment placeholders
- Subscription and replay tests

Not completed until credentials and gateway configuration are supplied:

- Live Paystack checkout
- Production plan code mapping
- Real Paystack webhook delivery
- Live subscription renewal testing
- Live cancellation testing

## What Was Implemented

### Database

Three migrations were added:

- `plans`
- `subscriptions`
- `webhook_logs`

Plans contain:

- Name
- Paystack plan code
- Price in cents/kobo
- Billing interval
- Feature limits stored as JSON

Subscriptions contain:

- Tenant ID
- Plan ID
- Paystack subscription code
- Paystack email token
- Status
- Current period end

Webhook logs contain:

- Gateway
- Event type
- Unique event reference
- Original payload
- Processed timestamp

The webhook unique key is:

```text
(gateway, event_type, reference)
```

This prevents replaying one Paystack event more than once.

### Models

The following models were added:

- `Plan`
- `Subscription`
- `WebhookLog`

The team model now has a subscription relationship.

Subscriptions use `BelongsToTenant`, so subscription queries and writes remain tenant-scoped.

### Paystack boundary

`PaystackService`:

- Initializes Paystack transactions
- Calls the Paystack API using HTTP Bearer authentication
- Verifies the `x-paystack-signature` header using HMAC-SHA512
- Uses environment configuration from `config/services.php`

The implementation does not hard-code secret keys.

### Webhook endpoint

The endpoint is:

```text
POST /webhooks/paystack
```

The endpoint:

1. Reads the raw request body.
2. Verifies the Paystack signature.
3. Rejects invalid signatures with `401`.
4. Extracts event type and reference.
5. Inserts a webhook log atomically.
6. Returns `200` immediately for duplicate events.
7. Dispatches `ProcessGatewayWebhookJob` for new events.

This preserves the spec's asynchronous and idempotent webhook pipeline.

### Queued processing

`ProcessGatewayWebhookJob`:

- Runs through Laravel queues.
- Processes `subscription.create.success` events.
- Finds the target plan and tenant from Paystack metadata.
- Creates or updates the tenant subscription.
- Stores Paystack subscription code and email token.
- Marks the subscription active.
- Records the current period end.
- Marks the webhook log processed.

### Subscription enforcement

`SubscriptionService` provides:

- Active subscription lookup
- Trial lookup
- Invoice quota lookup
- Plan lookup

`CreateInvoiceAction` now requires:

- An active subscription, or
- A non-expired team trial.

Starter plan limits are checked per tenant and per month. Unlimited plans use `null`.

### Billing UI

The billing component uses the repository's Livewire 4 and Flux conventions.

The visual direction is intentionally Apple-inspired:

- Neutral white/zinc surfaces
- Strong typographic hierarchy
- Large, readable pricing numbers
- Rounded 12-16px cards
- Subtle borders and restrained shadows
- Minimal gradients
- Clear current-plan state
- Generous spacing
- Responsive three-column-to-single-column layout
- Simple, direct billing labels
- Small status badges
- Reduced visual noise

The UI uses the existing app shell rather than introducing a separate React or Vue application.

### Routes

Added:

- `{current_team}/billing`
- `{current_team}/billing/callback`
- `POST /webhooks/paystack`

The billing page is protected by team authentication and membership middleware.

The Paystack webhook route is public by design because Paystack cannot authenticate as a BillFlow user, but it is protected by HMAC signature verification.

### Seeded plans

`PlanSeeder` seeds:

- Starter: 50 invoices/month, 2 users
- Pro: unlimited invoices, 10 users
- Enterprise: unlimited invoices and users

Prices are stored in cents/kobo.

The starter/pro/enterprise gateway plan codes remain empty until supplied.

## Decisions and Rationale

### Paystack as the default

Paystack was selected because the specification recommends it for NGN/USD African markets and the project has no Stripe configuration.

The gateway boundary is isolated in `PaystackService`, so Stripe can be added later without rewriting subscription UI or tenant logic.

### Raw HMAC verification

The webhook signature is verified against the raw request body, not a re-encoded JSON payload. This avoids signature mismatch caused by JSON formatting changes.

### Queue after idempotency

The webhook is logged before queue dispatch. Duplicate events are acknowledged immediately and do not extend subscriptions or create another payment state.

### Database idempotency and queueing

The database unique key and queue dispatch create a replay-safe pipeline at the application level.

### Integer money

Plan prices remain integer cents/kobo, consistent with invoice prices.

### Trial support

The existing team trial field is reused. Trialing teams can create invoices until the trial end date.

### Server-controlled tenant ownership

Checkout metadata contains the server-derived tenant and plan IDs. The browser does not select or submit `tenant_id` directly.

### Existing Livewire/Flux UI

The existing BillFlow UI is already Livewire and Flux. Reusing it produces a consistent experience and avoids introducing a second frontend framework or API contract.

## Edge Cases

- Invalid Paystack signature: `401`.
- Missing event or reference: `400`.
- Replayed Paystack event: accepted and not queued again.
- Duplicate webhook race: caught and acknowledged.
- Missing subscription checkout credentials: checkout is disabled with a user-facing message.
- Missing gateway plan code: checkout is disabled.
- Expired trial: invoice creation is blocked.
- No subscription: invoice creation is blocked.
- Starter monthly quota reached: invoice creation is blocked.
- Unlimited plan: quota is skipped.
- Subscription period expired: subscription is not considered active.
- Tenant with a different plan: subscription remains tenant-scoped.
- Paid invoice payment logic remains independent of subscription payments.
- Webhook event is queued but processing fails: Laravel queue retry behavior applies.
- Duplicate subscription event: `updateOrCreate` avoids duplicate tenant/plan records.

## Credentials Required From You

Add these values to `.env`:

```dotenv
PAYSTACK_PUBLIC_KEY=
PAYSTACK_SECRET_KEY=
PAYSTACK_BASE_URL=https://api.paystack.co
```

Do not commit real secret keys.

For live checkout, also provide:

- Paystack plan code for Starter
- Paystack plan code for Pro
- Paystack plan code for Enterprise
- Your Paystack callback domain
- Your Paystack webhook URL

Recommended webhook URL:

```text
https://your-domain/webhooks/paystack
```

Local test webhook URL requires a public HTTPS tunnel such as ngrok or Cloudflare Tunnel.

## Required Paystack Dashboard Setup

1. Create monthly plans in Paystack.
2. Copy each plan code.
3. Add plan codes to the database using the PlanSeeder or a future admin screen.
4. Configure the Paystack webhook URL.
5. Confirm the webhook event is `subscription.create.success`.
6. Confirm test mode credentials are used while developing.
7. Confirm callback URL routing uses the configured BillFlow URL.

The Paystack plan codes are not guessed by the application.

## Tests Added

`tests/Feature/SubscriptionWorkflowTest.php` verifies:

- Trial behavior
- Starter quota enforcement
- Subscription blocking after trial expiry
- Webhook replay idempotency

The existing invoice tests also verify:

- Tenant isolation
- Integer totals
- Partial payment behavior
- Overpayment rejection
- PDF generation

## Validation Results

- Fresh Phase 3 migrations: passed
- Full Pest suite: 77 tests, 178 assertions
- Frontend asset build: passed
- Billing routes: registered
- Webhook route: registered
- Phase 3 touched PHP formatting: passed

## Remaining Phase 3 Work

Before live production use:

1. Supply Paystack keys.
2. Supply Paystack plan codes.
3. Configure the public webhook URL.
4. Test real Paystack checkout in test mode.
5. Test renewal and cancellation events.
6. Implement paid-plan downgrade/cancel behavior.
7. Add scheduled expired-subscription restriction.
8. Add subscription history or billing history.
9. Add renewal reminder notifications.
10. Add production queue worker and Redis/Horizon.

## Recommended Manual Verification

After keys and plan codes are supplied:

1. Run migrations and seed plans.
2. Configure the Paystack webhook URL.
3. Open a team's billing page.
4. Select a plan.
5. Complete checkout in Paystack test mode.
6. Confirm the subscription becomes active.
7. Confirm the billing page shows the current plan.
8. Confirm invoice limits match the plan.
9. Replay a webhook event and confirm no duplicate activation occurs.
