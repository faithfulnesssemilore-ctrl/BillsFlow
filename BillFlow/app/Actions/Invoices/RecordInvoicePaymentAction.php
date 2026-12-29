<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class RecordInvoicePaymentAction
{
    public function record(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            throw_if($invoice->status === 'void', \InvalidArgumentException::class, 'Payments cannot be recorded for void invoices.');

            $amount = (int) $data['amount'];
            throw_if($amount <= 0, \InvalidArgumentException::class, 'Payment amount must be greater than zero.');

            $balance = $invoice->total - $invoice->amount_paid;
            throw_if($amount > $balance, \InvalidArgumentException::class, 'Payment amount cannot exceed the balance due.');

            $payment = $invoice->payments()->create([
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            $amountPaid = $invoice->payments()->sum('amount');

            $invoice->update([
                'amount_paid' => $amountPaid,
                'status' => $amountPaid >= $invoice->total ? 'paid' : 'partially_paid',
            ]);

            return $payment;
        });
    }
}
