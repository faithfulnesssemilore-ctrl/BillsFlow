<?php

namespace App\Actions\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateInvoiceAction
{
    public function create(array $data): Invoice
    {
        $team = app()->bound('currentTenant')
            ? app('currentTenant')
            : auth()->user()?->currentTeam;

        throw_if(! $team, \RuntimeException::class, 'A current tenant must be bound before creating invoices.');

        app()->instance('currentTenant', $team);

        if (! app(SubscriptionService::class)->canCreateInvoice($team)) {
            throw new HttpException(403, 'An active subscription or trial is required.');
        }

        return DB::transaction(function () use ($data): Invoice {
            $client = Client::query()->findOrFail((int) $data['client_id']);

            $subtotal = 0;
            $taxAmount = 0;

            foreach ($data['items'] as $item) {
                $quantity = (int) $item['quantity'];
                $unitPrice = (int) $item['unit_price'];
                $taxRate = (int) ($item['tax_rate'] ?? 0);

                throw_if($quantity < 1, \InvalidArgumentException::class, 'Quantity must be at least 1.');
                throw_if($unitPrice < 0, \InvalidArgumentException::class, 'Unit price cannot be negative.');
                throw_if($taxRate < 0 || $taxRate > 10000, \InvalidArgumentException::class, 'Tax rate must be between 0 and 10000 basis points.');

                $lineTotal = $quantity * $unitPrice;
                $subtotal += $lineTotal;
                $taxAmount += intdiv(($lineTotal * $taxRate) + 5000, 10000);
            }

            $discountAmount = (int) ($data['discount_amount'] ?? 0);
            throw_if($discountAmount < 0, \InvalidArgumentException::class, 'Discount cannot be negative.');
            throw_if($discountAmount > $subtotal + $taxAmount, \InvalidArgumentException::class, 'Discount cannot exceed the invoice amount.');

            $invoiceNumber = $this->nextInvoiceNumber();

            $invoice = Invoice::create([
                'client_id' => $client->id,
                'invoice_number' => $invoiceNumber,
                'status' => 'draft',
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total' => $subtotal + $taxAmount - $discountAmount,
                'amount_paid' => 0,
                'notes' => $data['notes'] ?? null,
                'public_hash' => (string) Str::uuid(),
            ]);

            foreach ($data['items'] as $item) {
                $quantity = (int) $item['quantity'];
                $unitPrice = (int) $item['unit_price'];
                $lineTotal = $quantity * $unitPrice;

                $invoice->items()->create([
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_rate' => (int) ($item['tax_rate'] ?? 0),
                    'total' => $lineTotal,
                ]);
            }

            return $invoice->load(['client', 'items']);
        });
    }

    protected function nextInvoiceNumber(): string
    {
        $team = app('currentTenant');

        $team->newQuery()->lockForUpdate()->findOrFail($team->getKey());

        $sequence = 1;

        while (Invoice::query()->where('invoice_number', sprintf('INV-%04d', $sequence))->exists()) {
            $sequence++;
        }

        return sprintf('INV-%04d', $sequence);
    }
}
