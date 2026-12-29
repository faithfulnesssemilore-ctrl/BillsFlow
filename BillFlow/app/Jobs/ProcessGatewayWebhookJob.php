<?php

namespace App\Jobs;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\WebhookLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class ProcessGatewayWebhookJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public array $payload) {}

    public function handle(): void
    {
        $event = (string) ($this->payload['event'] ?? '');
        $data = (array) ($this->payload['data'] ?? []);
        $reference = (string) ($data['reference'] ?? $data['subscription_code'] ?? '');

        if ($event === '' || $reference === '') {
            return;
        }

        if ($event === 'subscription.create.success') {
            $metadata = (array) ($data['metadata'] ?? []);
            $tenantId = (int) ($metadata['tenant_id'] ?? 0);
            $planId = (int) ($metadata['plan_id'] ?? 0);
            $plan = Plan::query()->find($planId);

            if ($tenantId > 0 && $plan) {
                Subscription::query()->updateOrCreate(
                    ['tenant_id' => $tenantId, 'plan_id' => $plan->id],
                    [
                        'gateway_subscription_code' => (string) ($data['subscription_code'] ?? $reference),
                        'gateway_email_token' => (string) ($data['email_token'] ?? ''),
                        'status' => 'active',
                        'current_period_ends_at' => $data['next_payment_date'] ?? now()->addMonth(),
                    ],
                );
            }
        }

        WebhookLog::query()
            ->where('gateway', 'paystack')
            ->where('event_type', $event)
            ->where('reference', $reference)
            ->update(['processed_at' => Carbon::now()]);
    }
}
