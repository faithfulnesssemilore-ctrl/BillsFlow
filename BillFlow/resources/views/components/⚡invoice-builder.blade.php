<?php

use App\Actions\Invoices\CreateInvoiceAction;
use App\Models\Client;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public ?int $clientId = null;
    public string $issueDate = '';
    public string $dueDate = '';
    public string $discountAmount = '0.00';
    public string $notes = '';
    public array $items = [];

    public function mount(): void
    {
        $this->issueDate = now()->toDateString();
        $this->dueDate = now()->addDays(30)->toDateString();
        $this->items = [[
            'description' => '',
            'quantity' => 1,
            'unit_price' => '0.00',
            'tax_rate' => '0',
        ]];
    }

    public function addItem(): void
    {
        $this->items[] = [
            'description' => '',
            'quantity' => 1,
            'unit_price' => '0.00',
            'tax_rate' => '0',
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function createInvoice(CreateInvoiceAction $action): void
    {
        $validated = $this->validate([
            'clientId' => ['required', 'integer'],
            'issueDate' => ['required', 'date'],
            'dueDate' => ['required', 'date', 'after_or_equal:issueDate'],
            'discountAmount' => ['required', 'decimal:0,2', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'decimal:0,2', 'min:0'],
            'items.*.tax_rate' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
        ]);

        $items = array_map(function (array $item): array {
            return [
                'description' => $item['description'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => (int) round((float) $item['unit_price'] * 100),
                'tax_rate' => (int) round((float) $item['tax_rate'] * 100),
            ];
        }, $validated['items']);

        $invoice = $action->create([
            'client_id' => $validated['clientId'],
            'issue_date' => $validated['issueDate'],
            'due_date' => $validated['dueDate'],
            'discount_amount' => (int) round((float) $validated['discountAmount'] * 100),
            'notes' => $validated['notes'] ?: null,
            'items' => $items,
        ]);

        Flux::toast(variant: 'success', text: __('Invoice created.'));
        $this->redirectRoute('invoices.index', navigate: true);
    }

    public function with(): array
    {
        return ['clients' => Client::query()->orderBy('name')->get()];
    }
}; ?>

<section class="w-full">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl">{{ __('Create invoice') }}</flux:heading>
            <flux:subheading>{{ __('Build a new invoice from your existing clients and line items.') }}</flux:subheading>
        </div>

        <form wire:submit="createInvoice" class="space-y-6">
            <flux:card class="grid gap-5 md:grid-cols-3">
                <label class="grid gap-2 text-sm font-medium">
                    <span>{{ __('Client') }}</span>
                    <select wire:model="clientId" class="rounded-lg border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900" required>
                        <option value="">{{ __('Select a client') }}</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                </label>

                <flux:input wire:model="issueDate" :label="__('Issue date')" type="date" required />
                <flux:input wire:model="dueDate" :label="__('Due date')" type="date" required />
            </flux:card>

            <flux:card class="space-y-4">
                <div class="flex items-center justify-between">
                    <flux:heading>{{ __('Line items') }}</flux:heading>
                    <flux:button type="button" size="sm" variant="filled" icon="plus" wire:click="addItem">{{ __('Add item') }}</flux:button>
                </div>

                <div class="space-y-4">
                    @foreach ($items as $index => $item)
                        <div class="grid gap-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700 md:grid-cols-[minmax(12rem,1fr)_7rem_9rem_7rem_auto]">
                            <flux:input wire:model="items.{{ $index }}.description" :label="__('Description')" required />
                            <flux:input wire:model="items.{{ $index }}.quantity" :label="__('Quantity')" type="number" min="1" required />
                            <flux:input wire:model="items.{{ $index }}.unit_price" :label="__('Unit price')" type="number" step="0.01" min="0" required />
                            <flux:input wire:model="items.{{ $index }}.tax_rate" :label="__('Tax %')" type="number" step="0.01" min="0" max="100" required />
                            <flux:button type="button" variant="danger" size="sm" class="self-end" wire:click="removeItem({{ $index }})" :disabled="count($items) === 1">
                                {{ __('Remove') }}
                            </flux:button>
                        </div>
                    @endforeach
                </div>
            </flux:card>

            <flux:card class="grid gap-5 md:grid-cols-2">
                <flux:input wire:model="discountAmount" :label="__('Discount amount')" type="number" step="0.01" min="0" />
                <flux:textarea wire:model="notes" :label="__('Notes')" rows="4" />
            </flux:card>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" :href="route('invoices.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Create invoice') }}</flux:button>
            </div>
        </form>
    </div>
</section>