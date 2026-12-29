<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #18181b; font-size: 12px; }
        .header { display: table; width: 100%; margin-bottom: 32px; }
        .header > div { display: table-cell; width: 50%; vertical-align: top; }
        .title { font-size: 28px; font-weight: bold; }
        .muted { color: #71717a; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f4f4f5; text-align: left; }
        th, td { border-bottom: 1px solid #e4e4e7; padding: 9px 8px; }
        .right { text-align: right; }
        .totals { width: 280px; margin-left: auto; margin-top: 20px; }
        .totals td { border: 0; }
        .total { font-size: 16px; font-weight: bold; }
        .status { display: inline-block; border: 1px solid #d4d4d8; border-radius: 4px; padding: 4px 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="title">INVOICE</div>
            <div class="muted">{{ app('currentTenant')->name }}</div>
        </div>
        <div class="right">
            <strong>{{ $invoice->invoice_number }}</strong><br>
            <span class="muted">Issue: {{ $invoice->issue_date->format('M j, Y') }}</span><br>
            <span class="muted">Due: {{ $invoice->due_date->format('M j, Y') }}</span><br>
            <span class="status">{{ str($invoice->status)->replace('_', ' ')->headline() }}</span>
        </div>
    </div>

    <h3>Bill to</h3>
    <p>
        <strong>{{ $invoice->client->name }}</strong><br>
        {{ $invoice->client->email }}<br>
        {!! nl2br(e($invoice->client->address)) !!}
        @if ($invoice->client->tax_id)<br>Tax ID: {{ $invoice->client->tax_id }}@endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Qty</th>
                <th class="right">Unit price</th>
                <th class="right">Tax</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format($item->unit_price / 100, 2) }}</td>
                    <td class="right">{{ number_format($item->tax_rate / 100, 2) }}%</td>
                    <td class="right">{{ number_format($item->total / 100, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ number_format($invoice->subtotal / 100, 2) }} {{ app('currentTenant')->currency }}</td></tr>
        <tr><td>Tax</td><td class="right">{{ number_format($invoice->tax_amount / 100, 2) }} {{ app('currentTenant')->currency }}</td></tr>
        <tr><td>Discount</td><td class="right">-{{ number_format($invoice->discount_amount / 100, 2) }} {{ app('currentTenant')->currency }}</td></tr>
        <tr class="total"><td>Total</td><td class="right">{{ number_format($invoice->total / 100, 2) }} {{ app('currentTenant')->currency }}</td></tr>
        <tr><td>Amount paid</td><td class="right">{{ number_format($invoice->amount_paid / 100, 2) }} {{ app('currentTenant')->currency }}</td></tr>
        <tr><td>Balance due</td><td class="right">{{ number_format(($invoice->total - $invoice->amount_paid) / 100, 2) }} {{ app('currentTenant')->currency }}</td></tr>
    </table>

    @if ($invoice->notes)
        <h3>Notes</h3>
        <p>{{ $invoice->notes }}</p>
    @endif
</body>
</html>
