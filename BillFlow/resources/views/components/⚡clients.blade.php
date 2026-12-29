<?php

use App\Models\Client;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component {
    public ?int $editingId = null;
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $taxId = '';

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'taxId' => ['nullable', 'string', 'max:100'],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'address' => $validated['address'] ?: null,
            'tax_id' => $validated['taxId'] ?: null,
        ];

        if ($this->editingId) {
            Client::query()->findOrFail($this->editingId)->update($attributes);
            Flux::toast(variant: 'success', text: __('Client updated.'));
        } else {
            Client::create($attributes);
            Flux::toast(variant: 'success', text: __('Client created.'));
        }

        $this->resetForm();
    }

    public function edit(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);

        $this->editingId = $client->id;
        $this->name = $client->name;
        $this->email = $client->email ?? '';
        $this->phone = $client->phone ?? '';
        $this->address = $client->address ?? '';
        $this->taxId = $client->tax_id ?? '';
    }

    public function delete(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);

        if ($client->invoices()->exists()) {
            Flux::toast(variant: 'danger', text: __('Clients with invoices cannot be deleted.'));
            return;
        }

        $client->delete();
        $this->resetForm();
        Flux::toast(variant: 'success', text: __('Client deleted.'));
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'phone', 'address', 'taxId']);
    }

    public function with(): array
    {
        return ['clients' => Client::query()->latest()->get()];
    }
}; ?>

<section class="w-full">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl">{{ __('Clients') }}</flux:heading>
            <flux:subheading>{{ __('Manage the businesses and people you invoice.') }}</flux:subheading>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(18rem,24rem)_minmax(0,1fr)]">
            <flux:card>
                <form wire:submit="save" class="space-y-5">
                    <flux:heading>{{ $editingId ? __('Edit client') : __('Add client') }}</flux:heading>
                    <flux:input wire:model="name" :label="__('Name')" required />
                    <flux:input wire:model="email" :label="__('Email')" type="email" />
                    <flux:input wire:model="phone" :label="__('Phone')" type="tel" />
                    <flux:textarea wire:model="address" :label="__('Address')" rows="3" />
                    <flux:input wire:model="taxId" :label="__('Tax ID')" />

                    <div class="flex gap-2">
                        <flux:button variant="primary" type="submit">{{ $editingId ? __('Save changes') : __('Add client') }}</flux:button>
                        @if ($editingId)
                            <flux:button variant="filled" type="button" wire:click="resetForm">{{ __('Cancel') }}</flux:button>
                        @endif
                    </div>
                </form>
            </flux:card>

            <flux:card class="overflow-hidden p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-zinc-200 bg-zinc-50 text-left dark:border-zinc-700 dark:bg-zinc-900">
                            <tr>
                                <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Email') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Phone') }}</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($clients as $client)
                                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                    <td class="px-4 py-3 font-medium">{{ $client->name }}</td>
                                    <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $client->email ?? '—' }}</td>
                                    <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $client->phone ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-2">
                                            <flux:button size="sm" variant="filled" wire:click="edit({{ $client->id }})">{{ __('Edit') }}</flux:button>
                                            <flux:button size="sm" variant="danger" wire:confirm="Delete this client?" wire:click="delete({{ $client->id }})">{{ __('Delete') }}</flux:button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-10 text-center text-zinc-500">{{ __('No clients yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </flux:card>
        </div>
    </div>
</section>