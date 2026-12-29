<?php

use App\Models\Invoice;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public string $search = '';
    public string $status = '';

    public function markSent(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);

        if ($invoice->status !== 'draft') {
            Flux::toast(variant: 'danger', text: __('Only draft invoices can be marked as sent.'));
            return;
        }

        $invoice->update(['status' => 'sent']);
        Flux::toast(variant: 'success', text: __('Invoice marked as sent.'));
    }

    public function voidInvoice(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);

        if ($invoice->status === 'paid' || $invoice->amount_paid > 0) {
            Flux::toast(variant: 'danger', text: __('Invoices with payments cannot be voided.'));
            return;
        }

        $invoice->update(['status' => 'void']);
        Flux::toast(variant: 'success', text: __('Invoice voided.'));
    }

    public function with(): array
    {
        $invoices = Invoice::query()
            ->with('client')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query->where('invoice_number', 'like', '%'.$this->search.'%')
                        ->orWhereHas('client', fn ($client) => $client->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->latest()
            ->get();

        return ['invoices' => $invoices];
    }
}; ?>

<section class="w-full">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Invoices') }}</flux:heading>
                <flux:subheading>{{ __('Create, track, and collect customer invoices.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('invoices.create')" wire:navigate>
                {{ __('New invoice') }}
            </flux:button>
        </div>

        <div class="flex flex-wrap gap-3">
            <flux:input wire:model.live.debounce="search" :placeholder="__('Search invoices')" class="min-w-64" />
            <select wire:model.live="status" class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (['draft', 'sent', 'partially_paid', 'paid', 'overdue', 'void'] as $status)
                    <option value="{{ $status }}">{{ __(ucwords(str_replace('_', ' ', $status))) }}</option>
                @endforeach
            </select>
        </div>

        <flux:card class="overflow-hidden p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-left dark:border-zinc-700 dark:bg-zinc-900">
                        <tr>
                            <th class="px-4 py-3 font-medium">{{ __('Invoice') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Client') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Due') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right font-medium">{{ __('Total') }}</th>
                            <th class="px-4 py-3 text-right font-medium">{{ __('Balance') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                <td class="px-4 py-3 font-medium">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span>{{ $invoice->invoice_number }}</span>
                                        @if ($invoice->status !== 'draft')
                                            <a class="text-xs text-blue-600 hover:underline" href="{{ route('invoices.pdf', ['invoice' => $invoice]) }}">{{ __('PDF') }}</a>
                                        @endif
                                        @if (! in_array($invoice->status, ['paid', 'void'], true) && $invoice->total > $invoice->amount_paid)
                                            <a class="text-xs text-emerald-600 hover:underline" href="{{ route('invoices.payments.create', ['invoice' => $invoice]) }}">{{ __('Pay') }}</a>
                                        @endif
                                        @if ($invoice->status === 'draft')
                                            <button type="button" class="text-xs text-amber-600 hover:underline" wire:click="markSent({{ $invoice->id }})">{{ __('Mark sent') }}</button>
                                        @endif
                                        @if (! in_array($invoice->status, ['paid', 'void'], true))
                                            <button type="button" class="text-xs text-red-600 hover:underline" wire:confirm="Void this invoice?" wire:click="voidInvoice({{ $invoice->id }})">{{ __('Void') }}</button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $invoice->client->name }}</td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $invoice->due_date->format('M j, Y') }}</td>
                                <td class="px-4 py-3">
                                    <flux:badge>{{ __(ucwords(str_replace('_', ' ', $invoice->status))) }}</flux:badge>
                                </td>
                                <td class="px-4 py-3 text-right">{{ number_format($invoice->total / 100, 2) }} {{ app('currentTenant')->currency }}</td>
                                <td class="px-4 py-3 text-right font-medium">{{ number_format(($invoice->total - $invoice->amount_paid) / 100, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">{{ __('No invoices match this view.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </flux:card>
    </div>
</section>