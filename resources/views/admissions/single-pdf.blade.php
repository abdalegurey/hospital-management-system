@extends('layouts.pdf')

@section('title', 'Admission #' . $admission->id . ' - ' . $admission->patient->first_name . ' ' . $admission->patient->last_name)

@section('styles')
<style>
        body { 
            font-family: 'DejaVu Sans', Arial, sans-serif; 
            font-size: 11px; 
            color: #333; 
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 3px solid #4F46E5;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #4F46E5;
        }
        .header p {
            margin: 5px 0;
            font-size: 10px;
            color: #666;
        }
        .section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #4F46E5;
            border-bottom: 2px solid #4F46E5;
            padding-bottom: 5px;
            margin-bottom: 12px;
        }
        .info-grid {
            display: table;
            width: 100%;
            border-collapse: collapse;
        }
        .info-row {
            display: table-row;
        }
        .info-cell {
            display: table-cell;
            padding: 8px;
            border: 1px solid #ddd;
            width: 50%;
        }
        .info-label {
            font-weight: bold;
            color: #666;
            font-size: 10px;
            margin-bottom: 3px;
        }
        .info-value {
            color: #1F2937;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 10px;
        }
        th {
            background-color: #4a5568;
            color: white;
            padding: 10px 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #2d3748;
        }
        td {
            padding: 8px;
            border: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .badge {
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            display: inline-block;
        }
        .badge-paid {
            background-color: #c6f6d5;
            color: #22543d;
        }
        .badge-partial {
            background-color: #fed7aa;
            color: #7c2d12;
        }
        .badge-unpaid {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .badge-admitted {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .badge-discharged {
            background-color: #d1fae5;
            color: #065f46;
        }
        .summary-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            color: white;
        }
        .summary-box table {
            background-color: white;
            border-radius: 4px;
            overflow: hidden;
        }
        .summary-box td {
            color: #1F2937;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 9px;
            color: #666;
        }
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
    </style>
@endsection

@section('content')
    <div class="header">
        <h1>🏥 Patient Admission Report</h1>
        <p>Hospital Management System</p>
        <p>Generated on: {{ date('F d, Y h:i A') }}</p>
    </div>

    <!-- Global Code and Daily # -->
    <div class="appointment-codes">
        @php
            $appointment = $admission->appointment;
            $globalCode = $admission->global_appointment_code;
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

    <!-- Status Banner - Prominent Display -->
    <div style="background: {{ $admission->status === 'Admitted' ? 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)' : ($admission->status === 'Discharged' ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' : ($admission->status === 'Under Observation' ? 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)' : 'linear-gradient(135deg, #6b7280 0%, #4b5563 100%)')) }}; 
                color: white; 
                padding: 20px; 
                border-radius: 8px; 
                margin-bottom: 20px; 
                text-align: center;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                border: 3px solid {{ $admission->status === 'Admitted' ? '#1e40af' : ($admission->status === 'Discharged' ? '#065f46' : '#92400e') }};">
        <div style="font-size: 28px; font-weight: bold; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px;">
            @if($admission->status === 'Admitted')
                🏥 CURRENTLY ADMITTED
            @elseif($admission->status === 'Discharged')
                ✅ DISCHARGED
            @elseif($admission->status === 'Under Observation')
                👁️ UNDER OBSERVATION
            @else
                {{ strtoupper($admission->status) }}
            @endif
        </div>
        <div style="font-size: 15px; opacity: 0.95; margin-bottom: 8px;">
            <strong>Admission ID:</strong> #{{ $admission->id }} | 
            <strong>Admission Date:</strong> {{ $admission->admission_date->format('M d, Y') }}
        </div>
        <div style="font-size: 14px; opacity: 0.95; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.3);">
            <strong>Payment Status:</strong> 
            <span style="background-color: rgba(255,255,255,0.25); padding: 4px 12px; border-radius: 6px; font-weight: bold; font-size: 15px;">
                {{ strtoupper($admission->payment_status) }}
            </span>
            @if(($canSeeFinancials ?? false) && $balance > 0)
                <span style="margin-left: 10px; background-color: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 6px;">
                    Balance: ${{ number_format($balance, 2) }}
                </span>
            @endif
        </div>
        @if($admission->discharge_date && $admission->status === 'Admitted')
        <div style="background-color: rgba(239, 68, 68, 0.2); padding: 8px; margin-top: 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.3);">
            ⚠️ <strong>Note:</strong> Discharge date is set ({{ $admission->discharge_date->format('M d, Y') }}) but status shows "Admitted"
        </div>
        @endif
    </div>

    <!-- Admission Information -->
    <div class="section">
        <div class="section-title">Admission Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Admission ID</div>
                    <div class="info-value">#{{ $admission->id }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Admission Date</div>
                    <div class="info-value">{{ $admission->admission_date->format('M d, Y h:i A') }}</div>
                </div>
            </div>
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Admission Status</div>
                    <div class="info-value">
                        @if($admission->status === 'Admitted')
                            <span class="badge badge-admitted" style="font-size: 12px; padding: 6px 12px;">🏥 ADMITTED</span>
                        @elseif($admission->status === 'Discharged')
                            <span class="badge badge-discharged" style="font-size: 12px; padding: 6px 12px;">✅ DISCHARGED</span>
                        @elseif($admission->status === 'Under Observation')
                            <span class="badge" style="background-color: #fef3c7; color: #92400e; font-size: 12px; padding: 6px 12px;">👁️ UNDER OBSERVATION</span>
                        @else
                            <span class="badge" style="font-size: 12px; padding: 6px 12px;">{{ strtoupper($admission->status) }}</span>
                        @endif
                    </div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Days Admitted</div>
                    <div class="info-value"><strong style="font-size: 14px; color: #1e40af;">{{ $daysAdmitted }} day(s)</strong></div>
                </div>
            </div>
            @if($admission->admittedBy)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Admitted By</div>
                    <div class="info-value">{{ $admission->admittedBy->name ?? 'N/A' }}</div>
                </div>
                @if($admission->dischargedBy)
                <div class="info-cell">
                    <div class="info-label">Discharged By</div>
                    <div class="info-value">{{ $admission->dischargedBy->name ?? 'N/A' }}</div>
                </div>
                @endif
            </div>
            @endif
            @if($admission->discharge_date)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Discharge Date</div>
                    <div class="info-value">{{ $admission->discharge_date->format('M d, Y h:i A') }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Duration</div>
                    <div class="info-value">{{ $admission->admission_date->diffForHumans($admission->discharge_date) }}</div>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Patient Information -->
    <div class="section">
        <div class="section-title">Patient Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Patient Name</div>
                    <div class="info-value"><strong>{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</strong></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Patient ID</div>
                    <div class="info-value">#{{ $admission->patient_id }}</div>
                </div>
            </div>
            @php
                $appointment = $admission->appointment;
                $globalCode = $admission->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            @if($globalCode)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Global Code</div>
                    <div class="info-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Daily #</div>
                    <div class="info-value"><strong style="color: #059669;">#{{ $dailyNumber ?? 'N/A' }}</strong></div>
                </div>
            </div>
            @endif
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Phone</div>
                    <div class="info-value">{{ $admission->patient->phone ?? 'N/A' }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Gender</div>
                    <div class="info-value">{{ $admission->patient->gender ?? 'N/A' }}</div>
                </div>
            </div>
            @if($admission->patient->date_of_birth)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Date of Birth</div>
                    <div class="info-value">{{ \Carbon\Carbon::parse($admission->patient->date_of_birth)->format('M d, Y') }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Age</div>
                    <div class="info-value">{{ \Carbon\Carbon::parse($admission->patient->date_of_birth)->age }} years</div>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Medical Information -->
    <div class="section">
        <div class="section-title">Medical Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Attending Doctor</div>
                    <div class="info-value">Dr. {{ $admission->doctor->first_name ?? 'N/A' }} {{ $admission->doctor->last_name ?? '' }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Ward</div>
                    <div class="info-value"><strong>{{ $admission->ward->name ?? 'N/A' }}</strong></div>
                </div>
            </div>
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Bed Number</div>
                    <div class="info-value">{{ $admission->bed_number ?? 'N/A' }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Nightly Rate</div>
                    <div class="info-value">${{ number_format($admission->nightly_rate, 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Equipment Usage -->
    @if(($canSeeFinancials ?? false) && $admission->equipmentUsages && $admission->equipmentUsages->count() > 0)
    <div class="section">
        <div class="section-title">Equipment Usage</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 30%;">Equipment</th>
                    <th style="width: 15%;">Usage Type</th>
                    <th style="width: 15%;">Quantity</th>
                    <th style="width: 20%;">Unit Price</th>
                    <th style="width: 20%;">Total Cost</th>
                </tr>
            </thead>
            <tbody>
                @foreach($admission->equipmentUsages as $usage)
                    <tr>
                        <td>{{ optional($usage->equipment)->name ?? 'N/A' }}</td>
                        <td>
                            @if($usage->usage_type === 'per_day')
                                Per Day
                            @elseif($usage->usage_type === 'per_hour')
                                Per Hour
                            @else
                                {{ ucfirst($usage->usage_type) }}
                            @endif
                        </td>
                        <td class="text-center">{{ $usage->quantity }}</td>
                        <td class="text-right">${{ number_format($usage->unit_price ?? 0, 2) }}</td>
                        <td class="text-right">${{ number_format($usage->total_cost ?? 0, 2) }}</td>
                    </tr>
                @endforeach
                <tr style="background-color: #F9FAFB; font-weight: bold;">
                    <td colspan="4" class="text-right">Total Equipment Charges:</td>
                    <td class="text-right">${{ number_format($equipmentTotal ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    @endif

    <!-- Payment Summary -->
    @if($canSeeFinancials ?? false)
    <div class="section">
        <div class="section-title">Payment Summary</div>
        <div class="summary-box">
            <table>
                <tr>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Ward Subtotal:</td>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #1F2937;">
                        ${{ number_format($wardSubtotal ?? 0, 2) }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Equipment Charges:</td>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #1F2937;">
                        ${{ number_format($equipmentTotal ?? 0, 2) }}
                    </td>
                </tr>
                @if(($discount ?? 0) > 0)
                <tr style="background-color: #FEF3C7;">
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #92400e;">Discount:</td>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #92400e;">
                        - ${{ number_format($discount, 2) }}
                    </td>
                </tr>
                @endif
                <tr>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Total Amount:</td>
                    <td style="padding: 12px; text-align: right; font-size: 16px; font-weight: bold; color: #1F2937;">${{ number_format($totalAmount, 2) }}</td>
                </tr>
                <tr style="background-color: #F0FDF4;">
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Amount Paid:</td>
                    <td style="padding: 12px; text-align: right; font-size: 16px; font-weight: bold; color: #059669;">${{ number_format($amountPaid, 2) }}</td>
                </tr>
                <tr style="background-color: {{ $balance > 0 ? '#FEF2F2' : '#F0FDF4' }};">
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Balance Due:</td>
                    <td style="padding: 12px; text-align: right; font-size: 16px; font-weight: bold; color: {{ $balance > 0 ? '#DC2626' : '#059669' }};">${{ number_format($balance, 2) }}</td>
                </tr>
                <tr style="background-color: {{ $admission->payment_status === 'Paid' ? '#F0FDF4' : ($admission->payment_status === 'Partial' ? '#FEF3C7' : '#FEE2E2') }};">
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151; font-size: 13px;">Payment Status:</td>
                    <td style="padding: 12px; text-align: right;">
                        @if($admission->payment_status === 'Paid')
                            <span class="badge badge-paid" style="font-size: 13px; padding: 6px 14px;">✓ FULLY PAID</span>
                        @elseif($admission->payment_status === 'Partial')
                            <span class="badge badge-partial" style="font-size: 13px; padding: 6px 14px;">⚠️ PARTIAL PAYMENT</span>
                        @else
                            <span class="badge badge-unpaid" style="font-size: 13px; padding: 6px 14px;">✗ UNPAID</span>
                        @endif
                    </td>
                </tr>
                @if($admission->paymentReceivedBy)
                <tr>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Payment Received By:</td>
                    <td style="padding: 12px; text-align: right; color: #1F2937;">{{ $admission->paymentReceivedBy->name ?? 'N/A' }}</td>
                </tr>
                @endif
                @if($admission->payment_date)
                <tr>
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Last Payment Date:</td>
                    <td style="padding: 12px; text-align: right; color: #1F2937;">{{ $admission->payment_date->format('M d, Y h:i A') }}</td>
                </tr>
                @endif
                @if($admission->financial_account_id)
                @php
                    $account = \App\Models\FinancialAccount::find($admission->financial_account_id);
                @endphp
                <tr style="background-color: #F9FAFB;">
                    <td style="padding: 12px; text-align: right; font-weight: bold; color: #374151;">Payment Account:</td>
                    <td style="padding: 12px; text-align: right; color: #1F2937;">
                        <strong>{{ $account->account_name ?? 'N/A' }}</strong>
                        @if($account)
                            (Balance: ${{ number_format($account->current_balance, 2) }})
                        @endif
                    </td>
                </tr>
                @endif
            </table>
        </div>
    </div>
    @endif

    <!-- Payment History -->
    @if(($canSeeFinancials ?? false) && $paymentHistory->count() > 0)
    <div class="section">
        <div class="section-title">Payment History</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 10%;">#</th>
                    <th style="width: 20%;">Payment Date</th>
                    <th style="width: 15%;">Payment For Date</th>
                    <th style="width: 15%;">Amount</th>
                    <th style="width: 15%;">Method</th>
                    <th style="width: 25%;">Received By</th>
                </tr>
            </thead>
            <tbody>
                @foreach($paymentHistory as $index => $payment)
                    @php
                        $receivedBy = \App\Models\User::find($payment->received_by);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y h:i A') }}</td>
                        <td>{{ \Carbon\Carbon::parse($payment->payment_for_date)->format('M d, Y') }}</td>
                        <td class="text-right" style="color: #059669; font-weight: bold;">${{ number_format($payment->amount, 2) }}</td>
                        <td>{{ $payment->payment_method ?? 'N/A' }}</td>
                        <td>{{ $receivedBy->name ?? 'N/A' }}</td>
                    </tr>
                @endforeach
                <tr style="background-color: #F0FDF4; font-weight: bold;">
                    <td colspan="3" class="text-right">Total Paid:</td>
                    <td class="text-right" style="color: #059669; font-size: 12px;">${{ number_format($amountPaid, 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>
    </div>
    @endif

    <!-- Notes -->
    @if($admission->admission_notes || $admission->discharge_notes)
    <div class="section">
        <div class="section-title">Notes</div>
        @if($admission->admission_notes)
        <div style="margin-bottom: 10px;">
            <div style="font-weight: bold; margin-bottom: 5px; color: #666;">Admission Notes:</div>
            <div style="background-color: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 4px; padding: 10px;">{{ $admission->admission_notes }}</div>
        </div>
        @endif
        @if($admission->discharge_notes)
        <div>
            <div style="font-weight: bold; margin-bottom: 5px; color: #666;">Discharge Notes:</div>
            <div style="background-color: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 4px; padding: 10px;">{{ $admission->discharge_notes }}</div>
        </div>
        @endif
    </div>
    @endif

@endsection

@section('footer')
    <p>This is a computer-generated report. No signature required.</p>
    <p>Page 1 of 1</p>
@endsection

