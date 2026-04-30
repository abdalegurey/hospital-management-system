<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payable Invoices Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1, h2 { margin: 0; }
        .mb-16 { margin-bottom: 16px; }
        .header-image { width: 100%; max-height: 130px; object-fit: contain; margin-bottom: 10px; }
        .muted { color: #666; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary th, .summary td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        .summary th { background: #f5f5f5; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 6px 8px; }
        .table th { background: #f5f5f5; text-align: left; }
        .text-right { text-align: right; }
        .text-red { color: #b91c1c; }
        .text-green { color: #15803d; }
    </style>
</head>
<body>
    <div class="mb-16">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="header-image">
        <h1>Payable Invoices Report</h1>
        <p class="muted">Period: {{ $dateFrom }} to {{ $dateTo }}</p>
        <p class="muted">Payment Status: {{ request('payment_status') ?: 'All' }}</p>
    </div>

    <table class="summary">
        <thead>
            <tr>
                <th>Total Invoices</th>
                <th>Total Amount</th>
                <th>Total Paid</th>
                <th>Total Remaining</th>
                <th>Total Liabilities</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $summary['total_invoices'] }}</td>
                <td>₹{{ number_format($summary['total_amount'], 2) }}</td>
                <td>₹{{ number_format($summary['total_paid'], 2) }}</td>
                <td>₹{{ number_format($summary['total_remaining'], 2) }}</td>
                <td>₹{{ number_format($liabilities['total'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="table">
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
                    <td class="text-right text-green">₹{{ number_format($invoice->amount_paid, 2) }}</td>
                    <td class="text-right text-red">₹{{ number_format($invoice->remaining_balance, 2) }}</td>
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
