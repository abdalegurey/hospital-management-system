<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surgery Invoice (Receptionist) - #{{ $surgery->id }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            body {
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none;
            }
            @page {
                margin: 1cm;
            }
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            padding: 0;
            margin: 0;
            background: #fff;
        }
        /* MANDATORY: Header Image - Full-width (100%), auto height, no margins */
        .pdf-header-image {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            border-bottom: 2px solid #e5e7eb;
        }
        .print-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
        }
        .print-header button {
            background: #4F46E5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        .print-header button:hover {
            background: #4338CA;
        }
        .content-wrapper {
            padding: 20px;
        }
        .invoice-header {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
            color: white;
            margin-bottom: 30px;
            border-radius: 5px;
        }
        .invoice-header h1 {
            font-size: 28px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .invoice-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .invoice-meta {
            display: table;
            width: 100%;
            margin-bottom: 30px;
            background: #f9fafb;
            padding: 15px;
            border-radius: 5px;
        }
        .invoice-meta-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .invoice-meta-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        .meta-label {
            font-weight: bold;
            color: #6B7280;
            font-size: 11px;
            margin-bottom: 3px;
        }
        .meta-value {
            color: #111827;
            font-size: 12px;
            margin-bottom: 8px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #0ea5e9;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0ea5e9;
        }
        .info-box {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            border-left: 4px solid #0ea5e9;
        }
        .info-grid {
            display: table;
            width: 100%;
        }
        .info-row {
            display: table-row;
        }
        .info-cell {
            display: table-cell;
            padding: 6px 0;
            width: 50%;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            color: #6B7280;
            font-size: 11px;
            width: 45%;
        }
        .info-value {
            color: #111827;
            font-size: 12px;
            width: 55%;
        }
        .payment-summary {
            background: white;
            border: 2px solid #0ea5e9;
            padding: 20px;
            border-radius: 5px;
            margin: 25px 0;
        }
        .payment-summary h3 {
            color: #0ea5e9;
            margin-bottom: 15px;
            font-size: 16px;
            border-bottom: 2px solid #0ea5e9;
            padding-bottom: 8px;
        }
        .payment-row {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        .payment-label {
            display: table-cell;
            width: 70%;
            font-weight: bold;
            color: #666;
            font-size: 12px;
        }
        .payment-value {
            display: table-cell;
            width: 30%;
            text-align: right;
            font-weight: bold;
            color: #1f2937;
            font-size: 12px;
        }
        .total-row {
            border-top: 2px solid #0ea5e9;
            padding-top: 10px;
            margin-top: 10px;
        }
        .total-row .payment-label,
        .total-row .payment-value {
            font-size: 14px;
            color: #0ea5e9;
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }
        .status-paid { background-color: #d1fae5; color: #065f46; }
        .status-unpaid { background-color: #fee2e2; color: #991b1b; }
        .status-partial { background-color: #fef3c7; color: #92400e; }
        .global-code {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 2px;
            margin: 15px 0;
            padding: 10px;
            background: #fef2f2;
            border: 2px solid #dc2626;
            border-radius: 5px;
        }
        .daily-number {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            color: #059669;
            margin: 10px 0;
            padding: 8px;
            background: #d1fae5;
            border: 2px solid #059669;
            border-radius: 5px;
        }
        .appointment-codes {
            margin: 15px 0;
            text-align: center;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .highlight {
            background: #fef3c7;
            padding: 2px 6px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

    <div class="content-wrapper">
        <div class="print-header no-print">
            <button onclick="window.print()">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <button onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

        <!-- Invoice Header -->
        <div class="invoice-header">
            <h1>SURGERY INVOICE</h1>
            <p>Hospital Management System - Receptionist Document</p>
        </div>

        <!-- Global Code and Daily # -->
        <div class="appointment-codes">
            @php
                $appointment = $surgery->appointment;
                $globalCode = $surgery->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            
            @if($globalCode)
            <div class="global-code">
                Global Appointment Code: {{ $globalCode }}
            </div>
            @endif
            
            @if($dailyNumber && $appointment)
            <div class="daily-number">
                Daily Appointment #{{ $dailyNumber }} (Dr. {{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }})
            </div>
            @endif
        </div>

        <!-- Invoice Meta Information -->
        <div class="invoice-meta">
            <div class="invoice-meta-left">
                <div class="meta-label">Invoice Number:</div>
                <div class="meta-value"><strong>SURG-INV-{{ str_pad($surgery->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
                
                <div class="meta-label">Surgery Reference Number:</div>
                <div class="meta-value"><strong>#{{ $surgery->id }}</strong></div>
                
                <div class="meta-label">Created By:</div>
                <div class="meta-value">
                    @if($surgery->receptionist)
                        <strong>{{ $surgery->receptionist->name ?? (($surgery->receptionist->first_name ?? '') . ' ' . ($surgery->receptionist->last_name ?? '')) }}</strong> (Receptionist)
                    @elseif($surgery->paymentReceivedBy)
                        <strong>{{ $surgery->paymentReceivedBy->name ?? (($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '')) }}</strong>
                    @else
                        <strong>System</strong>
                    @endif
                </div>
            </div>
            <div class="invoice-meta-right">
                <div class="meta-label">Invoice Date:</div>
                <div class="meta-value"><strong>{{ $surgery->created_at->format('M d, Y') }}</strong></div>
                
                <div class="meta-label">Invoice Time:</div>
                <div class="meta-value"><strong>{{ $surgery->created_at->format('h:i A') }}</strong></div>
                
                <div class="meta-label">Payment Status:</div>
                <div class="meta-value">
                    @php
                        $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                        $statusClass = match($paymentStatus) {
                            'paid' => 'status-paid',
                            'partially_paid' => 'status-partial',
                            default => 'status-unpaid',
                        };
                        $statusLabel = match($paymentStatus) {
                            'paid' => 'Paid',
                            'partially_paid' => 'Partially Paid',
                            default => 'Unpaid',
                        };
                    @endphp
                    <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>
            </div>
        </div>

        <!-- Patient Information Section -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-user-injured"></i> Patient Information
            </div>
            <div class="info-box">
                <div class="info-grid">
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Full Name:</span>
                            <span class="info-value"><strong>{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</strong></span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Patient ID / File No:</span>
                            <span class="info-value"><strong>#{{ $surgery->patient_id }}</strong></span>
                        </div>
                    </div>
                    @php
                        $appointment = $surgery->appointment;
                        $globalCode = $surgery->global_appointment_code;
                        $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
                    @endphp
                    @if($globalCode)
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Global Code:</span>
                            <span class="info-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Daily #:</span>
                            <span class="info-value"><strong style="color: #059669;">#{{ $dailyNumber ?? 'N/A' }}</strong></span>
                        </div>
                    </div>
                    @endif
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Gender:</span>
                            <span class="info-value">{{ ucfirst($surgery->patient->gender ?? 'N/A') }}</span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Age:</span>
                            <span class="info-value">
                                @if($surgery->patient->date_of_birth)
                                    {{ $surgery->patient->date_of_birth->age }} years
                                @else
                                    N/A
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Phone Number:</span>
                            <span class="info-value">{{ $surgery->patient->phone ?? 'N/A' }}</span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Email:</span>
                            <span class="info-value">{{ $surgery->patient->email ?? 'N/A' }}</span>
                        </div>
                    </div>
                    @if($surgery->patient->address)
                    <div class="info-row">
                        <div class="info-cell" colspan="2">
                            <span class="info-label">Address:</span>
                            <span class="info-value">{{ $surgery->patient->address }}</span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Surgery Information Section -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-stethoscope"></i> Surgery Information
            </div>
            <div class="info-box">
                <div class="info-grid">
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Surgery Name / Type:</span>
                            <span class="info-value"><strong>{{ $surgery->surgery_type ?? 'N/A' }}</strong></span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Department:</span>
                            <span class="info-value">
                                @if($surgery->doctor && $surgery->doctor->specialization)
                                    {{ $surgery->doctor->specialization }}
                                @else
                                    Surgery Department
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Doctor Name:</span>
                            <span class="info-value">
                                @if($surgery->doctor)
                                    <strong>Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</strong>
                                @else
                                    N/A
                                @endif
                            </span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Surgery Date:</span>
                            <span class="info-value">
                                @if($surgery->surgery_date)
                                    <strong>{{ $surgery->surgery_date->format('M d, Y') }}</strong>
                                @elseif($surgery->scheduled_date)
                                    <strong>{{ $surgery->scheduled_date->format('M d, Y') }}</strong> (Scheduled)
                                @else
                                    N/A
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Surgery Reference Number:</span>
                            <span class="info-value"><strong>#{{ $surgery->id }}</strong></span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Operation Room:</span>
                            <span class="info-value">{{ $surgery->operation_room ?? 'N/A' }}</span>
                        </div>
                    </div>
                    @if($surgery->description || $surgery->surgery_description)
                    <div class="info-row">
                        <div class="info-cell" colspan="2">
                            <span class="info-label">Surgery Description:</span>
                            <span class="info-value">{{ $surgery->description ?? $surgery->surgery_description }}</span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Payment Information Section -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-money-bill-wave"></i> Payment Information
            </div>
            <div class="payment-summary">
                <h3>Payment Summary</h3>
                @php
                    $totalCost = $surgery->surgery_cost ?? $surgery->price ?? 0;
                    $discount = $surgery->discount ?? 0;
                    $netAmount = $totalCost - $discount;
                    $amountPaid = $surgery->amount_paid ?? 0;
                    $remainingBalance = max(0, $netAmount - $amountPaid);
                    $finalAmount = $surgery->final_amount ?? $netAmount;
                @endphp
                
                <div class="payment-row">
                    <div class="payment-label">Surgery Total Cost:</div>
                    <div class="payment-value">₹{{ number_format($totalCost, 2) }}</div>
                </div>
                
                @if($discount > 0)
                <div class="payment-row">
                    <div class="payment-label">Discount:</div>
                    <div class="payment-value" style="color: #059669;">-₹{{ number_format($discount, 2) }}</div>
                </div>
                @endif
                
                <div class="payment-row total-row">
                    <div class="payment-label">Net Amount:</div>
                    <div class="payment-value">₹{{ number_format($finalAmount, 2) }}</div>
                </div>
                
                <div class="payment-row">
                    <div class="payment-label">Amount Paid:</div>
                    <div class="payment-value" style="color: #059669;">₹{{ number_format($amountPaid, 2) }}</div>
                </div>
                
                <div class="payment-row total-row">
                    <div class="payment-label">Remaining Balance:</div>
                    <div class="payment-value" style="color: {{ $remainingBalance > 0 ? '#dc2626' : '#059669' }};">
                        ₹{{ number_format($remainingBalance, 2) }}
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                    <div class="payment-row">
                        <div class="payment-label">Payment Status:</div>
                        <div class="payment-value">
                            <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                    </div>
                    
                    @if($surgery->payment_method)
                    <div class="payment-row" style="margin-top: 10px;">
                        <div class="payment-label">Payment Method / Financial Account:</div>
                        <div class="payment-value">{{ ucfirst(str_replace('_', ' ', $surgery->payment_method)) }}</div>
                    </div>
                    @endif
                    
                    @if($surgery->payment_date)
                    <div class="payment-row" style="margin-top: 10px;">
                        <div class="payment-label">Payment Date:</div>
                        <div class="payment-value">{{ $surgery->payment_date->format('M d, Y h:i A') }}</div>
                    </div>
                    @endif
                    
                    @if($surgery->paymentReceivedBy)
                    <div class="payment-row" style="margin-top: 10px;">
                        <div class="payment-label">Payment Received By:</div>
                        <div class="payment-value">
                            {{ $surgery->paymentReceivedBy->name ?? (($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '')) }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Hospital Management System</strong></p>
            <p>Surgery Invoice Generated on {{ now()->format('M d, Y H:i:s') }}</p>
            <p>This is an official invoice document. Please retain for your records.</p>
            @if($surgery->receptionist)
            <p>Invoice Created by: <strong>{{ $surgery->receptionist->name ?? (($surgery->receptionist->first_name ?? '') . ' ' . ($surgery->receptionist->last_name ?? '')) }}</strong> (Receptionist)</p>
            @endif
        </div>
    </div>
</body>
</html>

