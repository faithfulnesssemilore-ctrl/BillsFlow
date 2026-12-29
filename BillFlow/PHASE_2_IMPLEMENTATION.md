# BillFlow Phase 2 Implementation Record

## Status

Phase 2 is implemented and validated.

- Database schema: complete
- Tenant-scoped models: complete
- Model relationships: complete
- Invoice creation action: complete
- Payment recording action: complete
- Livewire client UI: complete
- Livewire invoice list: complete
- Livewire invoice builder: complete
- Livewire payment UI: complete
- PDF generation: complete
- Tenant route protection: complete
- Tenant and financial tests: complete

## What Was Implemented

### 1. Database schema

Four migration files now define the core invoicing tables.

#### Clients

The `clients` table includes:

- `tenant_id`
- `name`
- `email`
- `phone`
- `address`
- `tax_id`
- timestamps

The tenant foreign key uses cascade deletion. It is indexed together with email for tenant-scoped client searches.

#### Invoices

The `invoices` table includes:

- `tenant_id`
- `client_id`
- `invoice_number`
- `status`
- `issue_date`
- `due_date`
- `subtotal`
- `tax_amount`
- `discount_amount`
- `total`
- `amount_paid`
- `notes`
- `public_hash`
- timestamps

Financial values are stored as unsigned integers. The integer unit is cents or kobo, depending on the tenant currency.

A composite unique index prevents duplicate invoice numbers inside one tenant while allowing the same number in another tenant:

```text
unique(tenant_id, invoice_number)
```

Indexes were added for tenant/status, tenant/due date, and tenant/client combinations.

#### Invoice items

The `invoice_items` table includes:

- `tenant_id`
- `invoice_id`
- `description`
- `quantity`
- `unit_price`
- `tax_rate`
- `total`
- timestamps

The table name was corrected from `invoices_items` to `invoice_items`.

Unit prices are cents/kobo. Tax rates are stored as basis points: a 7.5% tax rate is stored as `750`.

#### Payments

The `payments` table includes:

- `tenant_id`
- `invoice_id`
- `amount`
- `payment_method`
- `reference`
- `paid_at`
- timestamps

Payment methods supported by the UI are:

- `bank_transfer`
- `card`
- `cash`

### 2. Model relationships

The mis-cased `CLient.php` file was renamed to `Client.php`.

The models now have these relationships:

- `Team -> clients`
- `Team -> invoices`
- `Team -> payments`
- `Client -> invoices`
- `Invoice -> client`
- `Invoice -> items`
- `Invoice -> payments`
- `InvoiceItem -> invoice`
- `Payment -> invoice`

Every tenant-scoped model uses `BelongsToTenant`. Therefore normal queries are filtered by the current tenant and creating these records automatically assigns `tenant_id`.

The models also cast dates and monetary integers so UI and action code receive predictable types.

### 3. Invoice creation action

`CreateInvoiceAction` now:

- Resolves the client through the tenant global scope.
- Rejects quantities below 1.
- Rejects negative unit prices and tax rates.
- Restricts tax rates to 0-10000 basis points.
- Calculates line totals in cents/kobo.
- Calculates tax in basis points and rounds to the nearest integer cent/kobo.
- Rejects discounts above the subtotal plus tax.
- Creates the invoice and line items inside one database transaction.
- Generates a UUID public hash.
- Generates tenant-local invoice numbers beginning at `INV-0001`.

The transaction protects the invoice and its line items from partially-created financial records.

### 4. Payment recording action

`RecordInvoicePaymentAction` now:

- Resolves and locks the invoice inside a database transaction.
- Rejects void-invoice payments.
- Rejects zero or negative payments.
- Rejects payments above the balance due.
- Records the payment using the current tenant scope.
- Recalculates `amount_paid`.
- Changes the status to `paid` or `partially_paid`.

The lock prevents concurrent payment requests from racing past the invoice balance.

### 5. Livewire UI

The existing Livewire 4 single-file component pattern was used.

#### Clients

The clients component provides:

- Client list
- Create client form
- Edit client form
- Delete client action
- Required name validation
- Email validation
- Protection for clients that already have invoices

#### Invoices

The invoice list provides:

- Search
- Status filtering
- Total and balance display
- PDF download link
- Payment link
- Mark-sent action
- Void action

Paid invoices cannot be voided. Invoices with recorded payments cannot be voided.

#### Invoice builder

The invoice builder provides:

- Client selection
- Issue date
- Due date
- Multiple dynamic line items
- Quantity
- Unit price
- Tax percentage
- Discount amount
- Notes
- Add/remove line-item controls
- Validation before invoice creation

User-entered currency values are converted to cents/kobo. Tax percentages are converted to basis points.

#### Payment form

The payment form provides:

- Invoice balance context
- Payment amount
- Payment method
- Optional reference
- Paid-at timestamp

### 6. PDF generation

`barryvdh/laravel-dompdf` was installed.

A print-ready Blade invoice template was added at:

```text
resources/views/pdf/invoice.blade.php
```

The tenant PDF route returns an attachment for sent, paid, overdue, partially paid, or void invoices. Draft invoices do not expose a PDF.

The PDF route is protected by team authentication, verification, and membership middleware.

### 7. Routes and navigation

The following tenant routes were added:

- `{current_team}/clients`
- `{current_team}/invoices`
- `{current_team}/invoices/create`
- `{current_team}/invoices/{invoice}/payments/create`
- `{current_team}/invoices/{invoice}/pdf`

The existing sidebar now contains Clients and Invoices links.

## Decisions and Rationale

### Existing Team model remains the tenant

A separate `Tenant` model was not created because the application already has teams, team membership, team switching, invitations, and tenant-like routing.

Using `Team` avoids duplicate concepts and prevents membership and tenant boundaries from diverging.

### Global scopes instead of manual filters

Tenant filtering is attached to models instead of repeated in controllers. This provides one consistent protection mechanism for queries and future features.

A tenant is intentionally required before querying or creating tenant-scoped models. This fail-fast behavior prevents accidental unscoped financial operations.

### Integer cents/kobo

Money is never stored or calculated using floats.

User-facing values are converted at the UI/action boundary:

- Currency: multiply by 100 and round to cents/kobo.
- Tax: percentage is multiplied by 100 to basis points.

This avoids binary floating-point rounding problems.

### Tax rounding

The tax formula rounds each line's tax independently:

```text
line_tax = round(line_total * tax_basis_points / 10000)
```

This is predictable and auditable. The UI and PDF display the original tax percentage.

### Database transactions

Invoice creation and payment recording are transactional. No invoice can remain with missing items, and no payment can update the wrong balance state.

### Composite invoice uniqueness

Invoice numbers are unique only within a tenant. The composite database index enforces this independently of application code.

### Payment overpayment prevention

The action compares every payment against the current balance. This prevents negative balances and prevents double-crediting an invoice.

### Void restrictions

A paid or partially paid invoice cannot be deleted or voided. This preserves financial history. An unpaid draft or sent invoice may be voided.

### Livewire and Flux

Livewire was selected because it is already installed and is consistent with the starter kit. Flux components were reused for headings, inputs, cards, buttons, badges, and toast feedback.

No React or Vue API boundary was introduced, keeping Phase 2 server-oriented and avoiding duplicate validation.

## Edge Cases Covered

- A client cannot be deleted after invoices reference it.
- Another tenant's client cannot be used to create an invoice.
- Another tenant cannot find an invoice through the scoped model.
- A foreign `tenant_id` supplied to an action or model creation is overridden by the current tenant.
- Invoice queries require a resolved tenant.
- Invoice numbers restart conceptually at 1 per tenant.
- Composite invoice numbers can repeat across tenants.
- A payment cannot exceed the remaining balance.
- A payment cannot be recorded against a void invoice.
- Concurrent payment recording uses an invoice row lock.
- Paid or partially paid invoices cannot be voided.
- Draft invoices cannot produce a PDF.
- PDF routes cannot cross tenant boundaries.
- Discount cannot exceed subtotal plus tax.
- Quantity cannot be less than 1.
- Unit price cannot be negative.
- Tax percentage is limited to 0-100.

## Tests Added

The following test file was added:

```text
tests/Feature/InvoiceWorkflowTest.php
```

It verifies:

- Integer cent totals
- Tax and discount calculations
- Tenant-local invoice numbering
- Partial payment status
- Overpayment rejection
- Cross-tenant invoice isolation
- Cross-tenant client reuse rejection
- Sent invoice PDF download

Tenant foundation tests also verify:

- Tenant-scoped record filtering
- Automatic tenant ID assignment
- Missing tenant binding exceptions
- Unknown team 404 behavior
- Unauthorized team 403 behavior

## Validation Results

Final validation completed successfully:

- Fresh testing migrations: passed
- Full Pest suite: 75 tests passed, 174 assertions
- Phase 2 touched-file formatting: passed
- Frontend asset build: passed
- Invoice, client, payment, and PDF routes: registered

## Remaining Work for Phase 3

Phase 2 is not subscription or payment-gateway implementation.

The next phase should add:

- Subscription plans
- Tenant subscription records
- Paystack or Stripe integration
- Checkout and activation workflow
- Webhook signature verification
- `webhook_logs` idempotency table
- Gateway job queue processing
- Subscription quota enforcement
- Public signed invoice links
- Public payment handling
- Email invoice delivery
- Scheduled overdue and subscription checks

## Recommended Next Manual Verification

Run:

```bash
php artisan serve
npm run dev
```

Sign in, switch to a team, then verify:

1. Create a client.
2. Create an invoice with two line items.
3. Confirm cents/kobo totals are correct.
4. Mark the invoice as sent.
5. Download the PDF.
6. Record a partial payment.
7. Confirm the status changes to partially paid.
8. Record the remaining balance.
9. Confirm the status changes to paid.
10. Try the invoice routes using another tenant account and confirm isolation.
