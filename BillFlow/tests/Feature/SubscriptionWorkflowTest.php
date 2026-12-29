<?php

use App\Actions\Invoices\CreateInvoiceAction;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Team;
use App\Models\WebhookLog;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('trial and starter plan quota are enforced', function () {
    $team = Team::factory()->create(['trial_ends_at' => now()->addDay()]);
    app()->instance('currentTenant', $team);

    expect(app(SubscriptionService::class)->canCreateInvoice($team))->toBeTrue();

    $team->update(['trial_ends_at' => now()->subDay()]);

    expect(app(SubscriptionService::class)->canCreateInvoice($team))->toBeFalse();

    $plan = Plan::create([
        'name' => 'Starter Test',
        'price' => 500000,
        'interval' => 'monthly',
        'features' => ['max_invoices' => 1],
    ]);

    $team->subscriptions()->create([
        'plan_id' => $plan->id,
        'status' => 'active',
        'current_period_ends_at' => now()->addMonth(),
    ]);

    $client = Client::create(['name' => 'Quota Client']);

    (new CreateInvoiceAction)->create([
        'client_id' => $client->id,
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addMonth()->toDateString(),
        'items' => [[
            'description' => 'First invoice',
            'quantity' => 1,
            'unit_price' => 100,
            'tax_rate' => 0,
        ]],
    ]);

    expect(fn () => (new CreateInvoiceAction)->create([
        'client_id' => $client->id,
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addMonth()->toDateString(),
        'items' => [[
            'description' => 'Second invoice',
            'quantity' => 1,
            'unit_price' => 100,
            'tax_rate' => 0,
        ]],
    ]))->toThrow(HttpException::class);
});

test('paystack webhook replay creates one log entry', function () {
    Queue::fake();

    $payload = json_encode([
        'event' => 'subscription.create.success',
        'data' => ['reference' => 'SUB-REPLAY-1'],
    ], JSON_THROW_ON_ERROR);

    $signature = hash_hmac('sha512', $payload, (string) config('services.paystack.secret'));

    $this->call('POST', route('webhooks.paystack'), [], [], [], [
        'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $payload);

    $this->call('POST', route('webhooks.paystack'), [], [], [], [
        'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $payload);

    expect(WebhookLog::query()->count())->toBe(1);
});
