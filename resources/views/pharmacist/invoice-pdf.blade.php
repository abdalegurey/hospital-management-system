<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .header h2 {
            font-size: 18px;
            text-align: right;
            margin-bottom: 15px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .info-section {
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .totals {
            float: right;
            width: 250px;
            margin-top: 20px;
        }
        .totals-row {
            padding: 10px;
            border: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
        }
        .totals-row.last {
            background-color: #f3f4f6;
            font-weight: bold;
            font-size: 14px;
        }
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
        }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            font-weight: bold;
            z-index: -1;
            text-transform: uppercase;
        }
        .watermark.paid {
            color: rgba(76, 175, 80, 0.15);
        }
        .watermark.partially-paid {
            color: rgba(255, 152, 0, 0.15);
        }
        .watermark.unpaid {
            color: rgba(244, 67, 54, 0.15);
        }
        .payment-info {
            margin-top: 20px;
            padding: 15px;
            background-color: #f9fafb;
            border-radius: 5px;
        }
    </style>
</head>
<body>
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
            <div>
                <h1>Hospital Pharmacy</h1>
                <p style="margin: 0;">Hospital Management System</p>
                <p style="margin: 0;">123 Medical Street</p>
                <p style="margin: 0;">City, State 12345</p>
                <p style="margin: 0;">Phone: (123) 456-7890</p>
            </div>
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
        <p style="margin: 3px 0;"><strong>Name:</strong> {{ $invoice->customer_name }}</p>
        @if($invoice->customer_phone)
            <p style="margin: 3px 0;"><strong>Phone:</strong> {{ $invoice->customer_phone }}</p>
        @endif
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
                <th style="width: 50%;">Item</th>
                <th style="width: 15%;" class="text-center">Quantity</th>
                <th style="width: 17.5%;" class="text-right">Unit Price</th>
                <th style="width: 17.5%;" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item['medicine_name'] }}</td>
                <td class="text-center">{{ $item['quantity'] }}</td>
                <td class="text-right">${{ number_format($item['unit_price'], 2) }}</td>
                <td class="text-right">${{ number_format($item['total'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals -->
    <div style="clear: both;">
        <div class="totals">
            <div class="totals-row">
                <span>Subtotal:</span>
                <span><strong>${{ number_format($invoice->subtotal, 2) }}</strong></span>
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
                $amountPaid = $invoice->amount_paid ?? 0;
                $grandTotal = $invoice->grand_total;
                $remainingBalance = $grandTotal - $amountPaid;
                $paymentStatus = 'unpaid';
                
                if ($amountPaid >= $grandTotal) {
                    $paymentStatus = 'paid';
                } elseif ($amountPaid > 0 && $amountPaid < $grandTotal) {
                    $paymentStatus = 'partial';
                }
            @endphp
            
            <div class="totals-row" style="background-color: #e8f5e9; border-top: 2px solid #4caf50;">
                <span>Amount Paid:</span>
                <span style="color: #2e7d32;"><strong>${{ number_format($amountPaid, 2) }}</strong></span>
            </div>
            
            <div class="totals-row" style="background-color: {{ $remainingBalance > 0 ? '#ffebee' : '#e8f5e9' }}; border-top: 2px solid {{ $remainingBalance > 0 ? '#f44336' : '#4caf50' }};">
                <span>Remaining Balance:</span>
                <span style="color: {{ $remainingBalance > 0 ? '#c62828' : '#2e7d32' }};"><strong>${{ number_format(max(0, $remainingBalance), 2) }}</strong></span>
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
                    $amountPaid = $invoice->amount_paid ?? 0;
                    $grandTotal = $invoice->grand_total;
                    $remainingBalance = $grandTotal - $amountPaid;
                    $paymentStatus = 'unpaid';
                    
                    if ($amountPaid >= $grandTotal) {
                        $paymentStatus = 'paid';
                    } elseif ($amountPaid > 0 && $amountPaid < $grandTotal) {
                        $paymentStatus = 'partial';
                    }
                @endphp
                <p style="margin: 5px 0;"><strong>Payment Status:</strong> 
                    @if($paymentStatus === 'paid')
                        <span style="color: #2e7d32; font-weight: bold;">✓ PAID</span>
                    @elseif($paymentStatus === 'partial')
                        <span style="color: #f57c00; font-weight: bold;">◐ PARTIAL</span>
                    @else
                        <span style="color: #c62828; font-weight: bold;">✗ UNPAID</span>
                    @endif
                </p>
                <p style="margin: 5px 0;"><strong>Total Amount:</strong> ${{ number_format($grandTotal, 2) }}</p>
                <p style="margin: 5px 0;"><strong>Amount Paid:</strong> ${{ number_format($amountPaid, 2) }}</p>
                <p style="margin: 5px 0;"><strong>Remaining Balance:</strong> ${{ number_format(max(0, $remainingBalance), 2) }}</p>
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

    <!-- Footer -->
    <div class="footer">
        <p style="margin: 5px 0;"><strong>Thank you for your business!</strong></p>
        <p style="margin: 5px 0;">This is a computer-generated invoice.</p>
    </div>
</body>
</html>

