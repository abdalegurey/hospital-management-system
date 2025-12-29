@extends('layouts.pdf')

@section('title', 'Radiology Request #' . ($radiologyRequest->request_number ?? $radiologyRequest->id))

@section('styles')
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
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #4F46E5;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hospital-name {
            font-size: 20px;
            font-weight: bold;
            color: #4F46E5;
            margin: 0;
        }
        .hospital-info {
            font-size: 9px;
            color: #666;
            margin-top: 5px;
        }
        .document-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            color: #1F2937;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #4F46E5;
            border-bottom: 2px solid #4F46E5;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            color: #666;
            font-size: 11px;
            margin-bottom: 3px;
        }
        .info-value {
            color: #1F2937;
            font-size: 12px;
        }
        .full-width {
            grid-column: 1 / -1;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .status-paid {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-unpaid {
            background-color: #FEE2E2;
            color: #991B1B;
        }
        .status-partial {
            background-color: #FEF3C7;
            color: #92400E;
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
        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .notes-box {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
        }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1 class="hospital-name">Hospital Management System</h1>
        <div class="hospital-info">
            Radiology Department | Request Document
        </div>
    </div>

    <h2 class="document-title">RADIOLOGY REQUEST INVOICE</h2>

    <!-- Global Code and Daily # -->
    <div class="appointment-codes">
        @php
            $appointment = $radiologyRequest->appointment;
            $globalCode = $radiologyRequest->global_appointment_code;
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

    <!-- Request Information -->
    <div class="section">
        <div class="section-title">Request Information</div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Request Number</div>
                <div class="info-value">{{ $radiologyRequest->request_number ?? 'N/A' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Request Date</div>
                <div class="info-value">{{ $radiologyRequest->requested_at ? $radiologyRequest->requested_at->format('M d, Y h:i A') : 'N/A' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Priority</div>
                <div class="info-value">{{ $radiologyRequest->priority ?? 'N/A' }} @if($radiologyRequest->is_stat) <span style="color: red;">(STAT)</span> @endif</div>
            </div>
            <div class="info-item">
                <div class="info-label">Status</div>
                <div class="info-value">{{ $radiologyRequest->status ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    <!-- Patient Information -->
    <div class="section">
        <div class="section-title">Patient Information</div>
        <div class="info-grid">
            @if($radiologyRequest->patient)
            <div class="info-item">
                <div class="info-label">Patient Name</div>
                <div class="info-value">{{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Patient ID</div>
                <div class="info-value">#{{ $radiologyRequest->patient_id }}</div>
            </div>
            @php
                $appointment = $radiologyRequest->appointment;
                $globalCode = $radiologyRequest->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            @if($globalCode)
            <div class="info-item">
                <div class="info-label">Global Code</div>
                <div class="info-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></div>
            </div>
            @endif
            @if($dailyNumber && $appointment)
            <div class="info-item">
                <div class="info-label">Daily #</div>
                <div class="info-value"><strong style="color: #059669;">#{{ $dailyNumber }}</strong></div>
            </div>
            @endif
            <div class="info-item">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $radiologyRequest->patient->phone ?? 'N/A' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $radiologyRequest->patient->gender ?? 'N/A' }}</div>
            </div>
            @if($radiologyRequest->patient->date_of_birth)
            <div class="info-item">
                <div class="info-label">Date of Birth</div>
                <div class="info-value">{{ \Carbon\Carbon::parse($radiologyRequest->patient->date_of_birth)->format('M d, Y') }}</div>
            </div>
            @endif
            @else
            <div class="info-item full-width">
                <div class="info-value">Patient information not available</div>
            </div>
            @endif
        </div>
    </div>


    <!-- Requesting Doctor/Receptionist -->
    <div class="section">
        <div class="section-title">Requested By</div>
        <div class="info-grid">
            @if($radiologyRequest->doctor)
            <div class="info-item">
                <div class="info-label">Doctor</div>
                <div class="info-value">Dr. {{ $radiologyRequest->doctor->first_name }} {{ $radiologyRequest->doctor->last_name }}</div>
            </div>
            @if($radiologyRequest->doctor->specialization)
            <div class="info-item">
                <div class="info-label">Specialization</div>
                <div class="info-value">{{ $radiologyRequest->doctor->specialization }}</div>
            </div>
            @endif
            @elseif($radiologyRequest->receptionist)
            <div class="info-item">
                <div class="info-label">Receptionist</div>
                <div class="info-value">{{ $radiologyRequest->receptionist->name ?? 'N/A' }}</div>
            </div>
            @else
            <div class="info-item full-width">
                <div class="info-value">Requested by information not available</div>
            </div>
            @endif
            @if($radiologyRequest->appointment)
            <div class="info-item">
                <div class="info-label">Related Appointment</div>
                <div class="info-value">#{{ $radiologyRequest->appointment_id }} - {{ $radiologyRequest->appointment->appointment_date->format('M d, Y') }}</div>
            </div>
            @endif
        </div>
    </div>

    <!-- Clinical Information -->
    @if($radiologyRequest->clinical_history || $radiologyRequest->indication || $radiologyRequest->notes)
    <div class="section">
        <div class="section-title">Clinical Information</div>
        @if($radiologyRequest->clinical_history)
        <div class="info-item">
            <div class="info-label">Clinical History</div>
            <div class="notes-box">{{ $radiologyRequest->clinical_history }}</div>
        </div>
        @endif
        @if($radiologyRequest->indication)
        <div class="info-item">
            <div class="info-label">Indication</div>
            <div class="notes-box">{{ $radiologyRequest->indication }}</div>
        </div>
        @endif
        @if($radiologyRequest->notes)
        <div class="info-item">
            <div class="info-label">Notes</div>
            <div class="notes-box">{{ $radiologyRequest->notes }}</div>
        </div>
        @endif
    </div>
    @endif

    <!-- Test Items Table (Multi-Test Support) -->
    <div class="section">
        <div class="section-title">Test Items</div>
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
            <thead>
                <tr style="background-color: #4F46E5; color: white;">
                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">#</th>
                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Test Name</th>
                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Department</th>
                    <th style="padding: 10px; text-align: right; border: 1px solid #ddd;">Price</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $tests = $radiologyRequest->radiologyTests()->count() > 0 
                        ? $radiologyRequest->radiologyTests 
                        : ($radiologyRequest->radiologyTest ? collect([$radiologyRequest->radiologyTest]) : collect());
                    $subtotal = 0;
                @endphp
                @foreach($tests as $index => $test)
                    @php
                        $testPrice = $test->pivot->test_price ?? $test->price ?? $test->standard_price ?? 0;
                        $subtotal += $testPrice;
                    @endphp
                    <tr style="border-bottom: 1px solid #E5E7EB;">
                        <td style="padding: 8px; border: 1px solid #ddd;">{{ $index + 1 }}</td>
                        <td style="padding: 8px; border: 1px solid #ddd;">{{ $test->test_name ?? $test->name ?? 'N/A' }}</td>
                        <td style="padding: 8px; border: 1px solid #ddd;">{{ $test->department->name ?? 'N/A' }}</td>
                        <td style="padding: 8px; text-align: right; border: 1px solid #ddd;">${{ number_format($testPrice, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Payment Information / Invoice Summary -->
    <div class="section">
        <div class="section-title">Invoice Summary</div>
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 25px; margin-top: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <table style="width: 100%; border-collapse: collapse; background-color: white; border-radius: 8px; overflow: hidden;">
                <tr style="background-color: #F9FAFB;">
                    <td style="padding: 12px 15px; text-align: right; font-weight: bold; color: #374151; font-size: 13px; border-bottom: 1px solid #E5E7EB;">Subtotal:</td>
                    <td style="padding: 12px 15px; text-align: right; font-size: 15px; font-weight: 600; color: #1F2937; border-bottom: 1px solid #E5E7EB;">${{ number_format($subtotal, 2) }}</td>
                </tr>
                @if(($radiologyRequest->discount ?? 0) > 0)
                <tr style="background-color: #FEF2F2;">
                    <td style="padding: 12px 15px; text-align: right; font-weight: bold; color: #374151; font-size: 13px; border-bottom: 1px solid #E5E7EB;">Discount:</td>
                    <td style="padding: 12px 15px; text-align: right; color: #DC2626; font-size: 15px; font-weight: 600; border-bottom: 1px solid #E5E7EB;">-${{ number_format($radiologyRequest->discount, 2) }}</td>
                </tr>
                @endif
                <tr style="background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%); border-top: 3px solid #4F46E5; border-bottom: 3px solid #4F46E5;">
                    <td style="padding: 15px; text-align: right; font-weight: bold; font-size: 18px; color: white;">Total Amount:</td>
                    <td style="padding: 15px; text-align: right; font-weight: bold; font-size: 22px; color: white;">${{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</td>
                </tr>
                @if($radiologyRequest->amount_paid > 0)
                <tr style="background-color: #F0FDF4;">
                    <td style="padding: 12px 15px; text-align: right; font-weight: bold; color: #374151; font-size: 13px; border-bottom: 1px solid #E5E7EB;">Amount Paid:</td>
                    <td style="padding: 12px 15px; text-align: right; color: #059669; font-size: 15px; font-weight: 600; border-bottom: 1px solid #E5E7EB;">${{ number_format($radiologyRequest->amount_paid, 2) }}</td>
                </tr>
                @php
                    $balance = ($radiologyRequest->total_amount ?? 0) - ($radiologyRequest->amount_paid ?? 0);
                @endphp
                @if($balance > 0)
                <tr style="background-color: #FEF2F2;">
                    <td style="padding: 12px 15px; text-align: right; font-weight: bold; color: #374151; font-size: 13px;">Balance Due:</td>
                    <td style="padding: 12px 15px; text-align: right; color: #DC2626; font-size: 16px; font-weight: bold;">${{ number_format($balance, 2) }}</td>
                </tr>
                @else
                <tr style="background-color: #F0FDF4;">
                    <td colspan="2" style="padding: 12px 15px; text-align: center; color: #059669; font-size: 14px; font-weight: bold;">
                        ✓ Fully Paid
                    </td>
                </tr>
                @endif
                @endif
            </table>
        </div>
        <div class="info-grid" style="margin-top: 15px;">
            <div class="info-item">
                <div class="info-label">Payment Status</div>
                <div class="info-value">
                    <span class="status-badge 
                        {{ $radiologyRequest->payment_status === 'Paid' ? 'status-paid' : '' }}
                        {{ $radiologyRequest->payment_status === 'Unpaid' ? 'status-unpaid' : '' }}
                        {{ $radiologyRequest->payment_status === 'Partial' ? 'status-partial' : '' }}
                        {{ $radiologyRequest->payment_status === 'Pending Payment' ? 'status-partial' : '' }}">
                        {{ $radiologyRequest->payment_status ?? 'N/A' }}
                    </span>
                </div>
            </div>
            @if($radiologyRequest->payment_date)
            <div class="info-item">
                <div class="info-label">Payment Date</div>
                <div class="info-value">{{ $radiologyRequest->payment_date->format('M d, Y h:i A') }}</div>
            </div>
            @endif
            @if($radiologyRequest->paymentReceivedBy)
            <div class="info-item">
                <div class="info-label">Received By</div>
                <div class="info-value">{{ $radiologyRequest->paymentReceivedBy->name ?? 'N/A' }}</div>
            </div>
            @endif
        </div>
    </div>

    <div class="footer">
        <p>Generated on {{ now()->format('M d, Y h:i A') }}</p>
        <p>This is a system-generated document.</p>
    </div>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection

