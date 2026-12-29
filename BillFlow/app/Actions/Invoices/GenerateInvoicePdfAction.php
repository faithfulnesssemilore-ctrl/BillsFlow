<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

class GenerateInvoicePdfAction
{
    public function generate(Invoice $invoice): string
    {
        $invoice->load(['client', 'items']);

        return Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('a4')
            ->output();
    }
}
