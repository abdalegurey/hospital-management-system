<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payable Invoices Report Print</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #222; }
        h1, h2 { margin: 0 0 8px 0; }
        .header-image { width: 100%; max-height: 140px; object-fit: contain; margin-bottom: 10px; }
        .muted { color: #666; margin-bottom: 12px; }
        .summary-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
        .card { border: 1px solid #ddd; border-radius: 6px; padding: 8px; }
        .card p { margin: 0; }
        .label { font-size: 12px; color: #666; }
        .value { font-size: 16px; font-weight: bold; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; font-size: 12px; }
        th { background: #f5f5f5; text-align: left; }
        .text-right { text-align: right; }
        .actions { margin-bottom: 10px; }
        .actions button { padding: 8px 12px; border: 0; border-radius: 6px; background: #2563eb; color: #fff; cursor: pointer; }
        @media print {
            .actions { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">Print</button>
    </div>

    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="header-image">
    <h1>Payable Invoices Report</h1>
    <p class="muted">Period: {{ $dateFrom }} to {{ $dateTo }} | Payment Status: {{ request('payment_status') ?: 'All' }}</p>

    <div class="summary-grid">
        <div class="card"><p class="label">Total Invoices</p><p class="value">{{ $summary['total_invoices'] }}</p></div>
        <div class="card"><p class="label">Total Amount</p><p class="value">₹{{ number_format($summary['total_amount'], 2) }}</p></div>
        <div class="card"><p class="label">Total Paid</p><p class="value">₹{{ number_format($summary['total_paid'], 2) }}</p></div>
        <div class="card"><p class="label">Total Remaining</p><p class="value">₹{{ number_format($summary['total_remaining'], 2) }}</p></div>
        <div class="card"><p class="label">Total Liabilities</p><p class="value">₹{{ number_format($liabilities['total'], 2) }}</p></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Invoice #</th>
                <th>Company/Supplier</th>
                <th>Date</th>
                <th class="text-right">Total</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Balance</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_number }}</td>
                    <td>{{ $invoice->company_supplier_name }}</td>
                    <td>{{ optional($invoice->invoice_date)->format('M d, Y') }}</td>
                    <td class="text-right">₹{{ number_format($invoice->total_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($invoice->amount_paid, 2) }}</td>
                    <td class="text-right">₹{{ number_format($invoice->remaining_balance, 2) }}</td>
                    <td>{{ $invoice->payment_status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No invoices found for the selected period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
