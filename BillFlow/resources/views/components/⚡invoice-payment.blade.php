<?php

use App\Actions\Invoices\RecordInvoicePaymentAction;
use App\Models\Invoice;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public Invoice $invoice;
    public string $amount = '';
    public string $paymentMethod = 'bank_transfer';
    public string $reference = '';
    public string $paidAt = '';

    public function mount(Invoice $invoice): void
    {
        $this->invoice = $invoice;
        $this->paidAt = now()->format('Y-m-d\TH:i');
        $this->amount = number_format(max(0, ($invoice->total - $invoice->amount_paid) / 100), 2, '.', '');
    }

    public function recordPayment(RecordInvoicePaymentAction $action): void
    {
        $validated = $this->validate([
            'amount' => ['required', 'decimal:0,2', 'min:0.01'],
            'paymentMethod' => ['required', 'in:bank_transfer,card,cash'],
            'reference' => ['nullable', 'string', 'max:255'],
            'paidAt' => ['required', 'date'],
        ]);

        $action->record($this->invoice, [
            'amount' => (int) round((float) $validated['amount'] * 100),
            'payment_method' => $validated['paymentMethod'],
            'reference' => $validated['reference'] ?: null,
            'paid_at' => $validated['paidAt'],
        ]);

        Flux::toast(variant: 'success', text: __('Payment recorded.'));
        $this->redirectRoute('invoices.index', navigate: true);
    }
}; ?>

<section class="w-full">
    <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
        <div>
            <flux:heading size="xl">{{ __('Record payment') }}</flux:heading>
            <flux:subheading>{{ $invoice->invoice_number }} · {{ number_format(($invoice->total - $invoice->amount_paid) / 100, 2) }} {{ app('currentTenant')->currency }}</flux:subheading>
        </div>

        <flux:card>
            <form wire:submit="recordPayment" class="space-y-5">
                <flux:input wire:model="amount" :label="__('Amount')" type="number" step="0.01" min="0.01" required />

                <label class="grid gap-2 text-sm font-medium">
                    <span>{{ __('Payment method') }}</span>
                    <select wire:model="paymentMethod" class="rounded-lg border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                        <option value="bank_transfer">{{ __('Bank transfer') }}</option>
                        <option value="card">{{ __('Card') }}</option>
                        <option value="cash">{{ __('Cash') }}</option>
                    </select>
                </label>

                <flux:input wire:model="reference" :label="__('Reference')" />
                <flux:input wire:model="paidAt" :label="__('Paid at')" type="datetime-local" required />

                <div class="flex justify-end gap-2">
                    <flux:button variant="filled" :href="route('invoices.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" type="submit">{{ __('Record payment') }}</flux:button>
                </div>
            </form>
        </flux:card>
    </div>
</section>