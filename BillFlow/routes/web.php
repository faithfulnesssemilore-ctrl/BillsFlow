<?php

use App\Actions\Invoices\GenerateInvoicePdfAction;
use App\Http\Controllers\Webhooks\PaystackWebhookController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Models\Invoice;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::post('webhooks/paystack', PaystackWebhookController::class)
    ->withoutMiddleware(['Illuminate\Foundation\Http\Middleware\VerifyCsrfToken'])
    ->name('webhooks.paystack');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');
        Route::livewire('billing', 'billing')->name('billing.index');
        Route::livewire('clients', 'clients')->name('clients.index');
        Route::livewire('invoices', 'invoices')->name('invoices.index');
        Route::get('billing/callback', fn () => redirect()->route('billing.index', ['current_team' => request()->route('current_team')]))->name('billing.callback');
        Route::livewire('invoices/create', 'invoice-builder')->name('invoices.create');
        Route::livewire('invoices/{invoice}/payments/create', 'invoice-payment')->name('invoices.payments.create');
        Route::get('invoices/{invoice}/pdf', function (string $current_team, Invoice $invoice, GenerateInvoicePdfAction $action) {
            abort_if($invoice->status === 'draft', 404);

            return response($action->generate($invoice), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
            ]);
        })->name('invoices.pdf');
    });

require __DIR__.'/settings.php';
