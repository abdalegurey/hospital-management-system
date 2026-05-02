@extends('layouts.pdf')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 10.5px;
        color: #333;
        margin: 0;
    }

    /* ===== HEADER ===== */
    .header {
        margin-bottom: 12px;
        border-bottom: 1px solid #333;
        padding-bottom: 8px;
    }
    .header h1 {
        font-size: 16px;
        margin: 0 0 4px 0;
    }
    .header h2 {
        font-size: 13px;
        margin: 0 0 6px 0;
        text-align: right;
    }
    .header p {
        margin: 2px 0;
        font-size: 10px;
    }

    /* ===== CUSTOMER DETAILS ===== */
    h3 {
        font-size: 12px;
        margin: 0 0 6px 0;
        padding-bottom: 3px;
        border-bottom: 1px solid #ddd;
    }
    p {
        margin: 2px 0;
    }

    /* ===== TABLE ===== */
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 8px 0;
    }
    th, td {
        padding: 5px 6px;
        border: 1px solid #ddd;
        font-size: 10px;
    }
    th {
        background-color: #f3f4f6;
        text-align: center;
        font-weight: bold;
    }

    .text-right { text-align: right; }
    .text-center { text-align: center; }

    /* ===== TOTALS ===== */
    .totals {
        float: right;
        width: 220px;
        margin-top: 6px;
        font-size: 10px;
    }
    .totals-row {
        padding: 4px 6px;
        border: 1px solid #ddd;
        display: flex;
        justify-content: space-between;
    }
    .totals-row.last {
        background-color: #f3f4f6;
        font-weight: bold;
        font-size: 11px;
    }

    /* ===== PAYMENT INFO ===== */
    .payment-info {
        margin-top: 10px;
        padding: 8px;
        background-color: #f9fafb;
        border-radius: 4px;
        font-size: 10px;
    }
    .payment-info p {
        margin: 3px 0;
    }

    /* ===== WATERMARK ===== */
    .watermark {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-45deg);
        font-size: 80px;
        font-weight: bold;
        z-index: -1;
        text-transform: uppercase;
    }
    .watermark.paid { color: rgba(76, 175, 80, 0.12); }
    .watermark.partially-paid { color: rgba(255, 152, 0, 0.12); }
    .watermark.unpaid { color: rgba(244, 67, 54, 0.12); }

    /* ===== PAYMENT HISTORY ===== */
    .payment-history {
        margin-top: 15px;
        page-break-inside: avoid;
    }
    .payment-history h3 {
        margin-bottom: 6px;
        padding-bottom: 4px;
        border-bottom: 1px solid #333;
    }

    /* ===== FOOTER ===== */
    .footer {
        margin-top: 20px;
        padding-top: 8px;
        border-top: 1px solid #ddd;
        text-align: center;
        font-size: 9.5px;
        color: #666;
    }
</style>
@endsection


@section('content')
    <!-- Payment Status Watermark -->
    @if($invoice->payment_status === 'paid')
        <div class="watermark paid">PAID</div>
    @elseif($invoice->payment_status === 'partially_paid')
        <div class="watermark partially-paid">PARTIAL PAYMENT</div>
    @else
        <div class="watermark unpaid">UNPAID</div>
    @endif

    <!-- Header -->
    <div class="header">
        <div style="display: flex; justify-content: space-between;">
           
            <div style="text-align: right;">
                <h2>TAX INVOICE</h2>
                <p style="margin: 5px 0;"><strong>Invoice #:</strong> {{ $invoice->invoice_number }}</p>
                <p style="margin: 5px 0;"><strong>Date:</strong> {{ $invoice->invoice_date->format('M d, Y') }}</p>
                <p style="margin: 5px 0;"><strong>Time:</strong> {{ $invoice->invoice_date->format('h:i A') }}</p>
            </div>
        </div>
    </div>

    <!-- Customer Details -->
    <div style="margin-bottom: 25px;">
        <h3 style="margin-bottom: 10px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">Customer Details</h3>
        <p style="margin: 3px 0;"><strong>Name:</strong> 
            @if($invoice->customer_id && $invoice->customer)
                {{ $invoice->customer->name }}
            @else
                {{ $invoice->customer_name }}
            @endif
        </p>
        <p style="margin: 3px 0;"><strong>Phone:</strong> 
            @if($invoice->customer_id && $invoice->customer && $invoice->customer->phone)
                {{ $invoice->customer->phone }}
            @elseif($invoice->customer_phone)
                {{ $invoice->customer_phone }}
            @endif
        </p>
        @if($invoice->patient)
            <p style="margin: 3px 0;"><strong>Patient ID:</strong> #{{ $invoice->patient->id }}</p>
        @endif
        @if($invoice->prescription)
            <p style="margin: 3px 0;"><strong>Prescription:</strong> #{{ $invoice->prescription->id }}</p>
        @endif
    </div>

    <!-- Items Table -->
    <table>
        <thead>
            <tr>
                <th style="width: 42%;">Item</th>
                <th style="width: 12%;" class="text-center">Quantity</th>
                <th style="width: 15%;" class="text-right">Unit Price</th>
                <th style="width: 15%;" class="text-right">Discount</th>
                <th style="width: 16%;" class="text-right">Total</th>
            </tr>
        </thead>
        @php
            $__pdfLines = $invoice->displayLineItemsForPrint();
            $__pdfLinesSubtotal = (float) $__pdfLines->sum(fn ($row) => (float) ($row['total'] ?? 0));
        @endphp
        <tbody>
            @foreach($__pdfLines as $row)
            <tr style="{{ (($row['quantity'] ?? 0) <= 0 && ($row['qty_returned'] ?? 0) > 0) ? 'background-color:#fff7ed;' : '' }}">
                <td>{{ $row['medicine_name'] }}</td>
                <td class="text-center">
                    {{ $row['quantity'] ?? 0 }}
                    @if(($row['qty_returned'] ?? 0) > 0)
                        <div style="font-size: 8px; color:#c2410c;">({{ $row['qty_returned'] }} returned)</div>
                    @endif
                </td>
                <td class="text-right">${{ number_format((float) ($row['unit_price'] ?? 0), 2) }}</td>
                <td class="text-right">
                    @if(((float) ($row['discount'] ?? 0)) > 0)
                        -${{ number_format((float) ($row['discount'] ?? 0), 2) }}
                    @else
                        $0.00
                    @endif
                </td>
                <td class="text-right">${{ number_format((float) ($row['total'] ?? 0), 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals -->
    <div style="clear: both;">
        <div class="totals">
            <div class="totals-row">
                <span>Subtotal:</span>
                <span><strong>${{ number_format($__pdfLinesSubtotal, 2) }}</strong></span>
            </div>
            @if($invoice->tax > 0)
            <div class="totals-row">
                <span>Tax:</span>
                <span><strong>${{ number_format($invoice->tax, 2) }}</strong></span>
            </div>
            @endif
            @if($invoice->discount > 0)
            <div class="totals-row">
                <span>Discount:</span>
                <span><strong>-${{ number_format($invoice->discount, 2) }}</strong></span>
            </div>
            @endif
            <div class="totals-row last">
                <span>GRAND TOTAL:</span>
                <span>${{ number_format($invoice->grand_total, 2) }}</span>
            </div>
            
            <!-- Payment Breakdown -->
            @php
                $grandTotalPdf = (float) ($invoice->grand_total ?? 0);
                $amountPaidPdf = (float) ($invoice->amount_paid ?? 0);
                $paymentsDiscountPdf = (float) ($invoice->payments?->sum('discount') ?? 0);
                $amountDuePdf = max(0.0, $grandTotalPdf - $paymentsDiscountPdf);
                $remainingBalancePdf = max(0.0, $amountDuePdf - $amountPaidPdf);

                if ($remainingBalancePdf <= 0.01) {
                    $paymentStatus = 'paid';
                } elseif ($amountPaidPdf > 0.01) {
                    $paymentStatus = 'partial';
                } else {
                    $paymentStatus = 'unpaid';
                }
            @endphp

            @if($paymentsDiscountPdf > 0.0001)
            <div class="totals-row" style="background-color: #e3f2fd;">
                <span>Payments discount:</span>
                <span style="color:#e65100;"><strong>- ${{ number_format($paymentsDiscountPdf, 2) }}</strong></span>
            </div>
            <div class="totals-row" style="background-color: #e3f2fd;">
                <span>Amount due after discounts:</span>
                <span><strong>${{ number_format($amountDuePdf, 2) }}</strong></span>
            </div>
            @endif
            
            <div class="totals-row" style="background-color: #e8f5e9; border-top: 2px solid #4caf50;">
                <span>Amount Paid:</span>
                <span style="color: #2e7d32;"><strong>${{ number_format($amountPaidPdf, 2) }}</strong></span>
            </div>
            
            <div class="totals-row" style="background-color: {{ $remainingBalancePdf > 0 ? '#ffebee' : '#e8f5e9' }}; border-top: 2px solid {{ $remainingBalancePdf > 0 ? '#f44336' : '#4caf50' }};">
                <span>Remaining Balance:</span>
                <span style="color: {{ $remainingBalancePdf > 0 ? '#c62828' : '#2e7d32' }};"><strong>${{ number_format(max(0, $remainingBalancePdf), 2) }}</strong></span>
            </div>
            
            <div class="totals-row" style="background-color: #f3f4f6; border-top: 2px solid #333; font-weight: bold;">
                <span>Payment Status:</span>
                <span style="color: {{ $paymentStatus === 'paid' ? '#2e7d32' : ($paymentStatus === 'partial' ? '#f57c00' : '#c62828') }};">
                    @if($paymentStatus === 'paid')
                        ✓ PAID
                    @elseif($paymentStatus === 'partial')
                        ◐ PARTIAL
                    @else
                        ✗ UNPAID
                    @endif
                </span>
            </div>
        </div>
    </div>

    <!-- Payment Info -->
    <div class="payment-info">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                @php
                    $grandTot2 = (float) ($invoice->grand_total ?? 0);
                    $amtPaid2 = (float) ($invoice->amount_paid ?? 0);
                    $payDisc2 = (float) ($invoice->payments?->sum('discount') ?? 0);
                    $due2 = max(0.0, $grandTot2 - $payDisc2);
                    $rem2 = max(0.0, $due2 - $amtPaid2);
                    $paymentStatusFooter = ($rem2 <= 0.01) ? 'paid' : (($amtPaid2 > 0.01) ? 'partial' : 'unpaid');
                @endphp
                <p style="margin: 5px 0;"><strong>Payment Status:</strong> 
                    @if($paymentStatusFooter === 'paid')
                        <span style="color: #2e7d32; font-weight: bold;">✓ PAID</span>
                    @elseif($paymentStatusFooter === 'partial')
                        <span style="color: #f57c00; font-weight: bold;">◐ PARTIAL</span>
                    @else
                        <span style="color: #c62828; font-weight: bold;">✗ UNPAID</span>
                    @endif
                </p>
                @if($payDisc2 > 0.0001)
                <p style="margin: 5px 0;"><strong>Payments discount:</strong> -${{ number_format($payDisc2, 2) }}</p>
                <p style="margin: 5px 0;"><strong>Due after discounts:</strong> ${{ number_format($due2, 2) }}</p>
                @endif
                <p style="margin: 5px 0;"><strong>Total Amount:</strong> ${{ number_format($grandTot2, 2) }}</p>
                <p style="margin: 5px 0;"><strong>Amount Paid:</strong> ${{ number_format($amtPaid2, 2) }}</p>
                <p style="margin: 5px 0;"><strong>Remaining Balance:</strong> ${{ number_format(max(0, $rem2), 2) }}</p>
                <p style="margin: 5px 0;"><strong>Sale Type:</strong> {{ ucfirst($invoice->sale_type) }}</p>
            </div>
            <div>
                <p style="margin: 5px 0;"><strong>Processed By:</strong> {{ $invoice->pharmacist->name }}</p>
                <p style="margin: 5px 0;"><strong>Invoice Date:</strong> {{ $invoice->invoice_date->format('M d, Y h:i A') }}</p>
                @if($invoice->payment_method)
                    <p style="margin: 5px 0;"><strong>Payment Method:</strong> {{ ucfirst(str_replace('_', ' ', $invoice->payment_method)) }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Payment History -->
    @if($invoice->payments->count() > 0)
    <div style="margin-top: 30px; page-break-inside: avoid;">
        <h3 style="margin-bottom: 15px; border-bottom: 2px solid #333; padding-bottom: 5px;">💰 Payment History</h3>
        <table style="margin-top: 15px;">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 20%;">Date & Time</th>
                    <th style="width: 20%;">Payment Method</th>
                    <th style="width: 18%;" class="text-right">Amount Paid</th>
                    <th style="width: 18%;" class="text-right">Balance After</th>
                    <th style="width: 19%;">Received By</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->payments as $index => $payment)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $payment->payment_date->format('M d, Y h:i A') }}</td>
                    <td>{{ $payment->payment_method_name }}</td>
                    <td class="text-right" style="color: #2e7d32; font-weight: bold;">
                        ${{ number_format($payment->amount_paid, 2) }}
                    </td>
                    <td class="text-right" style="color: {{ $payment->remaining_balance > 0 ? '#c62828' : '#2e7d32' }}; font-weight: bold;">
                        ${{ number_format($payment->remaining_balance, 2) }}
                    </td>
                    <td>{{ $payment->receivedBy->name }}</td>
                </tr>
                @if($payment->notes)
                <tr>
                    <td></td>
                    <td colspan="5" style="background-color: #f9fafb; font-style: italic; font-size: 10px;">
                        <strong>Note:</strong> {{ $payment->notes }}
                    </td>
                </tr>
                @endif
                @endforeach
                <tr style="background-color: #e8f5e9; font-weight: bold;">
                    <td colspan="3" class="text-right">TOTAL PAID:</td>
                    <td class="text-right" style="color: #2e7d32; font-size: 14px;">
                        ${{ number_format($invoice->amount_paid, 2) }}
                    </td>
                    <td colspan="2" class="text-right" style="color: {{ $invoice->balance > 0 ? '#c62828' : '#2e7d32' }}; font-size: 14px;">
                        Balance: ${{ number_format($invoice->balance, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    @endif

@endsection

@section('footer')
    <p style="margin: 5px 0;"><strong>Thank you for your business!</strong></p>
    <p style="margin: 5px 0;">This is a computer-generated invoice.</p>
@endsection

