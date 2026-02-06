@extends('layouts.pdf')

@section('title', 'Financial Report - ' . $periodLabel)

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #333;
        }
        .report-header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
            color: white;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .report-header h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .report-header p {
            font-size: 11px;
            opacity: 0.9;
        }
        .stats-grid {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .stats-card {
            display: table-cell;
            width: 33.33%;
            padding: 15px;
            vertical-align: top;
        }
        .card-header {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e5e7eb;
        }
        .stat-row {
            display: table;
            width: 100%;
            margin-bottom: 6px;
            font-size: 10px;
        }
        .stat-label {
            display: table-cell;
            width: 60%;
            color: #666;
        }
        .stat-value {
            display: table-cell;
            width: 40%;
            text-align: right;
            font-weight: bold;
            color: #1f2937;
        }
        .total-row {
            border-top: 2px solid #333;
            padding-top: 6px;
            margin-top: 6px;
            font-size: 12px;
            font-weight: bold;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .table th {
            background-color: #1f2937;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
        }
        .table th.text-right {
            text-align: right;
        }
        .table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .table td.text-right {
            text-align: right;
        }
        .table tfoot {
            background-color: #f3f4f6;
            font-weight: bold;
        }
        .table tfoot td {
            border-top: 2px solid #1f2937;
            padding: 10px;
            font-size: 11px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 9px;
        }
        .blue { color: #2563eb; }
        .green { color: #059669; }
        .purple { color: #7c3aed; }
        .teal { color: #0d9488; }
    </style>
</head>
<body>
    <div class="header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Financial Revenue Report - {{ $periodLabel }}</p>
        <p style="margin-top: 5px; font-size: 10px;">Generated on {{ $generatedAt }}</p>
    </div>

    <div class="stats-grid">
        <!-- Daily Revenue -->
        <div class="stats-card" style="border-right: 1px solid #e5e7eb;">
            <div class="card-header blue">Daily Revenue</div>
            <div class="stat-row">
                <div class="stat-label">Appointments:</div>
                <div class="stat-value">₹{{ number_format($dailyPatientRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Transplant Appointments:</div>
                <div class="stat-value">₹{{ number_format($dailyTransplantAppointmentRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Transplant Services:</div>
                <div class="stat-value">₹{{ number_format($dailyTransplantServiceRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Lab Payments:</div>
                <div class="stat-value green">₹{{ number_format($dailyLabRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Surgery Payments:</div>
                <div class="stat-value purple">₹{{ number_format($dailySurgeryRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Radiology Payments:</div>
                <div class="stat-value" style="color: #0d9488;">₹{{ number_format($dailyRadiologyRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Admission Payments:</div>
                <div class="stat-value" style="color: #6366f1;">₹{{ number_format($dailyAdmissionRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Emergency Payments:</div>
                <div class="stat-value" style="color: #dc2626;">₹{{ number_format($dailyEmergencyRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row total-row">
                <div class="stat-label">Total Daily:</div>
                <div class="stat-value">₹{{ number_format($dailyTotalRevenue, 2) }}</div>
            </div>
        </div>

        <!-- Monthly Revenue -->
        <div class="stats-card" style="border-right: 1px solid #e5e7eb;">
            <div class="card-header green">Monthly Revenue</div>
            <div class="stat-row">
                <div class="stat-label">Appointments:</div>
                <div class="stat-value">₹{{ number_format($monthlyPatientRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Transplant Appointments:</div>
                <div class="stat-value">₹{{ number_format($monthlyTransplantAppointmentRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Transplant Services:</div>
                <div class="stat-value">₹{{ number_format($monthlyTransplantServiceRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Lab Payments:</div>
                <div class="stat-value green">₹{{ number_format($monthlyLabRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Surgery Payments:</div>
                <div class="stat-value purple">₹{{ number_format($monthlySurgeryRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Radiology Payments:</div>
                <div class="stat-value" style="color: #0d9488;">₹{{ number_format($monthlyRadiologyRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Admission Payments:</div>
                <div class="stat-value" style="color: #6366f1;">₹{{ number_format($monthlyAdmissionRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Emergency Payments:</div>
                <div class="stat-value" style="color: #dc2626;">₹{{ number_format($monthlyEmergencyRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row total-row">
                <div class="stat-label">Total Monthly:</div>
                <div class="stat-value">₹{{ number_format($monthlyTotalRevenue, 2) }}</div>
            </div>
        </div>

        <!-- Yearly Revenue -->
        <div class="stats-card">
            <div class="card-header purple">Yearly Revenue</div>
            <div class="stat-row">
                <div class="stat-label">Appointments:</div>
                <div class="stat-value">₹{{ number_format($yearlyPatientRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Transplant Appointments:</div>
                <div class="stat-value">₹{{ number_format($yearlyTransplantAppointmentRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Transplant Services:</div>
                <div class="stat-value">₹{{ number_format($yearlyTransplantServiceRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Lab Payments:</div>
                <div class="stat-value green">₹{{ number_format($yearlyLabRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Surgery Payments:</div>
                <div class="stat-value purple">₹{{ number_format($yearlySurgeryRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Radiology Payments:</div>
                <div class="stat-value" style="color: #0d9488;">₹{{ number_format($yearlyRadiologyRevenue, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Admission Payments:</div>
                <div class="stat-value" style="color: #6366f1;">₹{{ number_format($yearlyAdmissionRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row">
                <div class="stat-label">Emergency Payments:</div>
                <div class="stat-value" style="color: #dc2626;">₹{{ number_format($yearlyEmergencyRevenue ?? 0, 2) }}</div>
            </div>
            <div class="stat-row total-row">
                <div class="stat-label">Total Yearly:</div>
                <div class="stat-value">₹{{ number_format($yearlyTotalRevenue, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Selected Period Revenue Summary -->
    <div style="background: #f3f4f6; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
        <h2 style="font-size: 16px; margin-bottom: 10px; color: #1f2937;">Period Revenue Summary: {{ $periodLabel }}</h2>
        <div style="display: table; width: 100%;">
            <div style="display: table-row;">
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>Appointments:</strong><br>
                    <span style="color: #059669; font-size: 14px;">₹{{ number_format($periodPatientRevenue, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>TX Appointments:</strong><br>
                    <span style="color: #4f46e5; font-size: 14px;">₹{{ number_format($periodTransplantAppointmentRevenue ?? 0, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>TX Services:</strong><br>
                    <span style="color: #0d9488; font-size: 14px;">₹{{ number_format($periodTransplantServiceRevenue ?? 0, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>Lab Payments:</strong><br>
                    <span style="color: #059669; font-size: 14px;">₹{{ number_format($periodLabRevenue, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>Surgery Payments:</strong><br>
                    <span style="color: #059669; font-size: 14px;">₹{{ number_format($periodSurgeryRevenue, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>Radiology Payments:</strong><br>
                    <span style="color: #0d9488; font-size: 14px;">₹{{ number_format($periodRadiologyRevenue, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>Admission Payments:</strong><br>
                    <span style="color: #6366f1; font-size: 14px;">₹{{ number_format($periodAdmissionRevenue ?? 0, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 14%; padding: 5px;">
                    <strong>Emergency Payments:</strong><br>
                    <span style="color: #dc2626; font-size: 14px;">₹{{ number_format($periodEmergencyRevenue ?? 0, 2) }}</span>
                </div>
                <div style="display: table-cell; width: 18%; padding: 5px;">
                    <strong>Total Revenue:</strong><br>
                    <span style="color: #1f2937; font-size: 16px; font-weight: bold;">₹{{ number_format($periodTotalRevenue, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointment Transactions -->
    @if(isset($appointmentTransactions) && count($appointmentTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Appointment Transactions ({{ count($appointmentTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Department</th>
                <th class="text-right">Fee</th>
            </tr>
        </thead>
        <tbody>
            @foreach($appointmentTransactions as $appointment)
            <tr>
                <td>{{ $appointment->appointment_date->format('M d, Y H:i') }}</td>
                <td>{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</td>
                <td>Dr. {{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }}</td>
                <td>{{ $appointment->department->name ?? 'N/A' }}</td>
                <td class="text-right green">₹{{ number_format($appointment->consultation_fee ?? 0, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodPatientRevenue, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Transplant Appointment Transactions -->
    @if(isset($transplantAppointmentTransactions) && count($transplantAppointmentTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Transplant Appointment Transactions ({{ count($transplantAppointmentTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Status</th>
                <th class="text-right">Fee</th>
                <th class="text-right">Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transplantAppointmentTransactions as $tx)
            <tr>
                <td>{{ optional($tx->appointment_date)->format('M d, Y H:i') ?? 'N/A' }}</td>
                <td>{{ $tx->patient->first_name ?? '' }} {{ $tx->patient->last_name ?? '' }}</td>
                <td>{{ $tx->transplantDoctor->name ?? 'N/A' }}</td>
                <td>{{ ucfirst($tx->payment_status ?? 'Unpaid') }}</td>
                <td class="text-right" style="color: #4f46e5;">₹{{ number_format($tx->consultation_fee ?? 0, 2) }}</td>
                <td class="text-right" style="color: #059669;">₹{{ number_format($tx->amount_paid ?? 0, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodTransplantAppointmentRevenue ?? 0, 2) }}</strong></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Transplant Service Transactions -->
    @if(isset($transplantServiceTransactions) && count($transplantServiceTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Transplant Service Transactions ({{ count($transplantServiceTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Status</th>
                <th class="text-right">Total</th>
                <th class="text-right">Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transplantServiceTransactions as $tx)
            <tr>
                <td>{{ optional($tx->created_at)->format('M d, Y H:i') ?? 'N/A' }}</td>
                <td>{{ $tx->patient->first_name ?? '' }} {{ $tx->patient->last_name ?? '' }}</td>
                <td>{{ $tx->transplantDoctor->name ?? 'N/A' }}</td>
                <td>{{ ucfirst($tx->payment_status ?? 'Unpaid') }}</td>
                <td class="text-right" style="color: #0d9488;">₹{{ number_format($tx->total_amount ?? 0, 2) }}</td>
                <td class="text-right" style="color: #059669;">₹{{ number_format($tx->amount_paid ?? 0, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodTransplantServiceRevenue ?? 0, 2) }}</strong></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Lab Payment Transactions -->
    @if(isset($labTransactions) && count($labTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Lab Payment Transactions ({{ count($labTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Payment Date</th>
                <th>Request ID</th>
                <th>Patient</th>
                <th>Tests</th>
                <th>Status</th>
                <th class="text-right">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach($labTransactions as $lab)
            @php
                $finalAmount = ($lab->total_amount ?? 0) - ($lab->discount ?? 0);
                $paidAmount = $lab->paid_amount ?? 0;
                $statusKey = $paidAmount >= $finalAmount - 0.01 && $paidAmount > 0 ? 'Paid' : ($paidAmount > 0 ? 'Partial' : 'Unpaid');
                $testNames = collect($lab->tests ?? [])->pluck('test_name')->take(2)->implode(', ');
            @endphp
            <tr>
                <td>{{ $lab->paid_at ? $lab->paid_at->format('M d, Y') : 'N/A' }}</td>
                <td>#{{ $lab->id }}</td>
                <td>{{ $lab->patient->first_name ?? '' }} {{ $lab->patient->last_name ?? '' }}</td>
                <td>{{ $testNames ?: ($lab->custom_test_name ?? 'N/A') }}</td>
                <td>{{ $statusKey }}</td>
                <td class="text-right green">₹{{ number_format($paidAmount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodLabRevenue, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Surgery Payment Transactions -->
    @if(isset($surgeryTransactions) && count($surgeryTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Surgery Payment Transactions ({{ count($surgeryTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Payment Date</th>
                <th>Surgery ID</th>
                <th>Patient</th>
                <th>Surgery Type</th>
                <th>Doctor</th>
                <th>Status</th>
                <th class="text-right">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach($surgeryTransactions as $surgery)
            @php
                $baseCost = $surgery->surgery_cost ?? $surgery->price ?? 0;
                $discount = $surgery->discount ?? 0;
                $finalAmount = max(0, $baseCost - $discount);
                $paidAmount = $surgery->amount_paid ?? 0;
                $statusKey = $paidAmount >= $finalAmount - 0.01 && $paidAmount > 0 ? 'Paid' : ($paidAmount > 0 ? 'Partial' : 'Unpaid');
            @endphp
            <tr>
                <td>{{ $surgery->payment_date ? $surgery->payment_date->format('M d, Y') : 'N/A' }}</td>
                <td>#{{ $surgery->id }}</td>
                <td>{{ $surgery->patient->first_name ?? '' }} {{ $surgery->patient->last_name ?? '' }}</td>
                <td>{{ $surgery->surgery_type }}</td>
                <td>Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</td>
                <td>{{ $statusKey }}</td>
                <td class="text-right purple">₹{{ number_format($paidAmount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodSurgeryRevenue, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Radiology Payment Transactions -->
    @if(isset($radiologyTransactions) && count($radiologyTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Radiology Payment Transactions ({{ count($radiologyTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Payment Date</th>
                <th>Request ID</th>
                <th>Patient</th>
                <th>Test Name</th>
                <th>Doctor</th>
                <th>Status</th>
                <th class="text-right">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach($radiologyTransactions as $radiology)
            @php
                $finalAmount = ($radiology->total_amount ?? 0) - ($radiology->discount ?? 0);
                $paidAmount = $radiology->amount_paid ?? 0;
                $statusKey = $paidAmount >= $finalAmount - 0.01 && $paidAmount > 0 ? 'Paid' : ($paidAmount > 0 ? 'Partial' : 'Unpaid');
            @endphp
            <tr>
                <td>{{ $radiology->payment_date ? $radiology->payment_date->format('M d, Y') : 'N/A' }}</td>
                <td>#{{ $radiology->id }}</td>
                <td>{{ $radiology->patient->first_name ?? '' }} {{ $radiology->patient->last_name ?? '' }}</td>
                <td>{{ $radiology->radiologyTest->name ?? 'N/A' }}</td>
                <td>Dr. {{ $radiology->doctor->first_name ?? '' }} {{ $radiology->doctor->last_name ?? '' }}</td>
                <td>{{ $statusKey }}</td>
                <td class="text-right" style="color: #0d9488;">₹{{ number_format($paidAmount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodRadiologyRevenue, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Monthly Breakdown Table -->
    @if(isset($monthlyBreakdown) && count($monthlyBreakdown) > 0)
    <h2 style="font-size: 16px; margin: 30px 0 15px 0; color: #1f2937;">Monthly Revenue Breakdown (Last 12 Months)</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Month</th>
                <th class="text-right">Appointments</th>
                <th class="text-right">TX Appointments</th>
                <th class="text-right">TX Services</th>
                <th class="text-right">Lab Payments</th>
                <th class="text-right">Surgery Payments</th>
                <th class="text-right">Radiology Payments</th>
                <th class="text-right">Admission Payments</th>
                <th class="text-right">Emergency Payments</th>
                <th class="text-right">Total Revenue</th>
            </tr>
        </thead>
        <tbody>
            @foreach($monthlyBreakdown as $month)
            <tr>
                <td>{{ $month['month'] }}</td>
                <td class="text-right">₹{{ number_format($month['patient_revenue'], 2) }}</td>
                <td class="text-right" style="color: #4f46e5;">₹{{ number_format($month['transplant_appointment_revenue'] ?? 0, 2) }}</td>
                <td class="text-right" style="color: #0d9488;">₹{{ number_format($month['transplant_service_revenue'] ?? 0, 2) }}</td>
                <td class="text-right green">₹{{ number_format($month['lab_revenue'], 2) }}</td>
                <td class="text-right purple">₹{{ number_format($month['surgery_revenue'], 2) }}</td>
                <td class="text-right" style="color: #0d9488;">₹{{ number_format($month['radiology_revenue'], 2) }}</td>
                <td class="text-right" style="color: #6366f1;">₹{{ number_format($month['admission_revenue'] ?? 0, 2) }}</td>
                <td class="text-right" style="color: #dc2626;">₹{{ number_format($month['emergency_revenue'] ?? 0, 2) }}</td>
                <td class="text-right"><strong>₹{{ number_format($month['total_revenue'], 2) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>Grand Total</strong></td>
                <td class="text-right"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('patient_revenue'), 2) }}</strong></td>
                <td class="text-right" style="color: #4f46e5;"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('transplant_appointment_revenue'), 2) }}</strong></td>
                <td class="text-right" style="color: #0d9488;"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('transplant_service_revenue'), 2) }}</strong></td>
                <td class="text-right green"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('lab_revenue'), 2) }}</strong></td>
                <td class="text-right purple"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('surgery_revenue'), 2) }}</strong></td>
                <td class="text-right" style="color: #0d9488;"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('radiology_revenue'), 2) }}</strong></td>
                <td class="text-right" style="color: #6366f1;"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('admission_revenue'), 2) }}</strong></td>
                <td class="text-right" style="color: #dc2626;"><strong>₹{{ number_format(collect($monthlyBreakdown)->sum('emergency_revenue'), 2) }}</strong></td>
                <td class="text-right"><strong style="font-size: 12px;">₹{{ number_format(collect($monthlyBreakdown)->sum('total_revenue'), 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Admission Payment Transactions -->
    @if(isset($admissionTransactions) && count($admissionTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Admission Payment Transactions ({{ count($admissionTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Payment Date</th>
                <th>Patient</th>
                <th>Ward/Bed</th>
                <th>Doctor</th>
                <th>Payment For</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($admissionTransactions as $payment)
            <tr>
                <td>{{ $payment->payment_date->format('M d, Y H:i') }}</td>
                <td>{{ $payment->admission->patient->first_name ?? '' }} {{ $payment->admission->patient->last_name ?? '' }}</td>
                <td>{{ $payment->admission->ward->name ?? 'N/A' }} / {{ $payment->admission->bed_number ?? 'N/A' }}</td>
                <td>Dr. {{ $payment->admission->doctor->first_name ?? '' }} {{ $payment->admission->doctor->last_name ?? '' }}</td>
                <td>{{ \Carbon\Carbon::parse($payment->payment_for_date)->format('M d, Y') }}</td>
                <td class="text-right" style="color: #6366f1;">₹{{ number_format($payment->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodAdmissionRevenue ?? 0, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- Emergency Billing Payment Transactions -->
    @if(isset($emergencyTransactions) && count($emergencyTransactions) > 0)
    <h2 style="font-size: 14px; margin: 20px 0 10px 0; color: #1f2937;">Emergency Billing Payment Transactions ({{ count($emergencyTransactions) }})</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Payment Date</th>
                <th>Billing ID</th>
                <th>Patient</th>
                <th>Services</th>
                <th>Status</th>
                <th class="text-right">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach($emergencyTransactions as $emergency)
            @php
                $totalAmount = (float)($emergency->total_amount ?? 0);
                $paidAmount = (float)($emergency->amount_paid ?? 0);
                $statusKey = $paidAmount >= $totalAmount - 0.01 && $paidAmount > 0 ? 'Paid' : ($paidAmount > 0 ? 'Partial' : 'Unpaid');
                $serviceNames = $emergency->services->pluck('service_name')->take(3)->implode(', ');
            @endphp
            <tr>
                <td>{{ $emergency->payment_date ? $emergency->payment_date->format('M d, Y') : 'N/A' }}</td>
                <td>#{{ $emergency->id }}</td>
                <td>{{ $emergency->patient->first_name ?? '' }} {{ $emergency->patient->last_name ?? '' }}</td>
                <td>{{ $serviceNames ?: 'N/A' }}{{ $emergency->services->count() > 3 ? '...' : '' }}</td>
                <td>{{ $statusKey }}</td>
                <td class="text-right" style="color: #dc2626;">₹{{ number_format($paidAmount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>₹{{ number_format($periodEmergencyRevenue ?? 0, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <div class="footer">
        <p><strong>Hospital Management System - Financial Report</strong></p>
        <p>This is a computer-generated report and does not require a signature.</p>
        <p>Report Period: {{ $periodLabel }} | Generated: {{ $generatedAt }}</p>
    </div>
@endsection

@section('footer')
    <p><strong>Hospital Management System - Financial Report</strong></p>
    <p>Report Period: {{ $periodLabel }} | Generated: {{ $generatedAt }}</p>
@endsection

