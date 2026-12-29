<?php

use App\Actions\Invoices\CreateInvoiceAction;
use App\Actions\Invoices\RecordInvoicePaymentAction;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

test('invoice action calculates integer cent totals and tenant invoice numbering', function () {
    $user = User::factory()->create();
    $team = $user->personalTeam();
    app()->instance('currentTenant', $team);

    $client = Client::create(['name' => 'Acme Ltd']);

    $invoice = (new CreateInvoiceAction)->create([
        'client_id' => $client->id,
        'issue_date' => '2026-12-28',
        'due_date' => '2027-01-28',
        'discount_amount' => 500,
        'notes' => 'Monthly retainer',
        'items' => [
            [
                'description' => 'Hosting',
                'quantity' => 2,
                'unit_price' => 10000,
                'tax_rate' => 750,
            ],
        ],
    ]);

    expect($invoice->invoice_number)->toBe('INV-0001')
        ->and($invoice->subtotal)->toBe(20000)
        ->and($invoice->tax_amount)->toBe(1500)
        ->and($invoice->discount_amount)->toBe(500)
        ->and($invoice->total)->toBe(21000)
        ->and($invoice->tenant_id)->toBe($team->id);
});

test('payment action updates paid balance and rejects overpayment', function () {
    $user = User::factory()->create();
    $team = $user->personalTeam();
    app()->instance('currentTenant', $team);

    $client = Client::create(['name' => 'Acme Ltd']);
    $invoice = (new CreateInvoiceAction)->create([
        'client_id' => $client->id,
        'issue_date' => '2026-12-28',
        'due_date' => '2027-01-28',
        'items' => [[
            'description' => 'Consulting',
            'quantity' => 1,
            'unit_price' => 10000,
            'tax_rate' => 0,
        ]],
    ]);

    $invoice->update(['status' => 'sent']);

    $payment = (new RecordInvoicePaymentAction)->record($invoice, [
        'amount' => 4000,
        'payment_method' => 'bank_transfer',
        'reference' => 'REF-100',
        'paid_at' => now(),
    ]);

    expect($payment->amount)->toBe(4000)
        ->and($invoice->fresh()->amount_paid)->toBe(4000)
        ->and($invoice->fresh()->status)->toBe('partially_paid');

    expect(fn () => (new RecordInvoicePaymentAction)->record($invoice, [
        'amount' => 7000,
        'payment_method' => 'card',
    ]))->toThrow(InvalidArgumentException::class, 'cannot exceed');
});

test('tenant scoped invoice lookup cannot cross tenant boundaries', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    app()->instance('currentTenant', $teamA);
    $clientA = Client::create(['name' => 'Team A Client']);
    $invoiceA = (new CreateInvoiceAction)->create([
        'client_id' => $clientA->id,
        'issue_date' => '2026-12-28',
        'due_date' => '2027-01-28',
        'items' => [[
            'description' => 'Service',
            'quantity' => 1,
            'unit_price' => 5000,
            'tax_rate' => 0,
        ]],
    ]);

    app()->instance('currentTenant', $teamB);

    expect(Invoice::query()->find($invoiceA->id))->toBeNull();

    expect(fn () => (new CreateInvoiceAction)->create([
        'client_id' => $clientA->id,
        'issue_date' => '2026-12-28',
        'due_date' => '2027-01-28',
        'items' => [[
            'description' => 'Service',
            'quantity' => 1,
            'unit_price' => 5000,
            'tax_rate' => 0,
        ]],
    ]))->toThrow(ModelNotFoundException::class);
});

test('sent invoice pdf can be downloaded through the tenant route', function () {
    $user = User::factory()->create();
    $team = $user->personalTeam();
    app()->instance('currentTenant', $team);

    $client = Client::create(['name' => 'PDF Client']);
    $invoice = (new CreateInvoiceAction)->create([
        'client_id' => $client->id,
        'issue_date' => '2026-12-28',
        'due_date' => '2027-01-28',
        'items' => [[
            'description' => 'Design service',
            'quantity' => 1,
            'unit_price' => 25000,
            'tax_rate' => 0,
        ]],
    ]);
    $invoice->update(['status' => 'sent']);

    $this->actingAs($user)
        ->get(route('invoices.pdf', ['current_team' => $team->slug, 'invoice' => $invoice]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});
