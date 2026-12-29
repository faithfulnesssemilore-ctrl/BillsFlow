<?php

use App\Models\Plan;
use App\Models\Subscription;
use App\Services\PaystackService;
use App\Services\SubscriptionService;
use Flux\Flux;
use Livewire\Component;

new class extends Component
{
    public ?Subscription $subscription = null;

    public function mount(SubscriptionService $subscriptions): void
    {
        $this->subscription = $subscriptions->activeSubscription(app('currentTenant'));
    }

    public function checkout(string $planId, PaystackService $paystack): void
    {
        $plan = Plan::query()->findOrFail($planId);

        if (! $plan->gateway_plan_code || ! config('services.paystack.secret')) {
            Flux::toast(variant: 'danger', text: __('Paystack plan and credentials are not configured.'));

            return;
        }

        $tenant = app('currentTenant');
        $user = auth()->user();

        $data = $paystack->initializeSubscription($user->email, (int) $plan->price, $plan->gateway_plan_code, [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
        ]);

        $this->redirect((string) ($data['authorization_url'] ?? '/'), navigate: false);
    }

    public function with(): array
    {
        return ['plans' => Plan::query()->orderBy('price')->get()];
    }
}; ?>

<section class="w-full">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Billing') }}</flux:heading>
                <flux:subheading>{{ __('Choose the plan that fits how your team works.') }}</flux:subheading>
            </div>

            @if ($subscription)
                <flux:badge color="emerald">{{ __(ucfirst($subscription->status)) }}</flux:badge>
            @else
                <flux:badge color="zinc">{{ __('No active plan') }}</flux:badge>
            @endif
        </div>

        <flux:card class="overflow-hidden p-0">
            <div class="grid gap-px bg-zinc-200 dark:bg-zinc-700 md:grid-cols-3">
                @foreach ($plans as $plan)
                    <div class="flex min-h-96 flex-col bg-white p-6 dark:bg-zinc-900">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <flux:heading size="lg">{{ $plan->name }}</flux:heading>
                                <flux:text class="mt-1 text-zinc-500">{{ __('For teams building predictable billing.') }}</flux:text>
                            </div>
                            @if ($subscription?->plan_id === $plan->id)
                                <flux:badge color="emerald">{{ __('Current') }}</flux:badge>
                            @endif
                        </div>

                        <div class="mt-8 flex items-baseline gap-1">
                            <span class="text-4xl font-semibold tracking-tight">{{ number_format($plan->price / 100, 0) }}</span>
                            <span class="text-sm text-zinc-500">{{ app('currentTenant')->currency }} / {{ $plan->interval }}</span>
                        </div>

                        <div class="mt-8 flex-1 space-y-3 text-sm">
                            <div>{{ __('Max invoices:') }} {{ $plan->features['max_invoices'] ?? __('Unlimited') }}</div>
                            <div>{{ __('Team seats:') }} {{ $plan->features['max_users'] ?? __('Unlimited') }}</div>
                            <div>{{ __('Recurring invoices:') }} {{ $plan->features['recurring_invoices'] ? __('Included') : __('Not included') }}</div>
                        </div>

                        <flux:button
                            variant="{{ $subscription?->plan_id === $plan->id ? 'filled' : 'primary' }}"
                            class="mt-8 w-full"
                            wire:click="checkout('{{ $plan->id }}')"
                            :disabled="(bool) ($subscription?->plan_id === $plan->id)"
                        >
                            {{ $subscription?->plan_id === $plan->id ? __('Current plan') : __('Choose '.$plan->name) }}
                        </flux:button>
                    </div>
                @endforeach
            </div>
        </flux:card>

        <flux:card class="grid gap-5 md:grid-cols-3">
            <div><flux:heading size="sm">{{ __('Secure billing') }}</flux:heading><flux:text>{{ __('Paystack handles payment details outside BillFlow.') }}</flux:text></div>
            <div><flux:heading size="sm">{{ __('Replay protection') }}</flux:heading><flux:text>{{ __('Webhook events are recorded before processing.') }}</flux:text></div>
            <div><flux:heading size="sm">{{ __('Tenant scoped') }}</flux:heading><flux:text>{{ __('Subscription state remains isolated per team.') }}</flux:text></div>
        </flux:card>
    </div>
</section>