<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Team;

class SubscriptionService
{
    public function activeSubscription(Team $team): ?Subscription
    {
        return $team->subscriptions()
            ->whereIn('status', ['active', 'trialing'])
            ->where(function ($query): void {
                $query->whereNull('current_period_ends_at')
                    ->orWhere('current_period_ends_at', '>', now());
            })
            ->latest()
            ->first();
    }

    public function canCreateInvoice(Team $team): bool
    {
        $subscription = $this->activeSubscription($team);

        if (! $subscription) {
            return $team->trial_ends_at !== null && $team->trial_ends_at->isFuture();
        }

        $limit = $subscription->plan->features['max_invoices'] ?? null;

        if ($limit === null) {
            return true;
        }

        return Invoice::query()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count() < (int) $limit;
    }

    public function planFor(Team $team): ?Plan
    {
        return $this->activeSubscription($team)?->plan;
    }
}
