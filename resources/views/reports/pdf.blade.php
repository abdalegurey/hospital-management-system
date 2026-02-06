@extends('layouts.pdf')

@section('title', 'Hospital Analytics Report')

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
        }
        .report-header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-bottom: 20px;
        }
        .report-header h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .report-header p {
            font-size: 12px;
            opacity: 0.9;
        }
        .date-range {
            text-align: center;
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .date-range strong {
            color: #1f2937;
            font-size: 14px;
        }
        .summary-cards {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .summary-card {
            display: table-cell;
            width: 10%;
            padding: 12px;
            text-align: center;
            border: 2px solid #e5e7eb;
            background: #f9fafb;
        }
        .summary-card .label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-card .value {
            font-size: 20px;
            font-weight: bold;
            color: #111827;
        }
        .summary-card .sub-value {
            font-size: 9px;
            color: #9ca3af;
            margin-top: 3px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            margin: 25px 0 15px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #3b82f6;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th {
            background: #3b82f6;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 11px;
        }
        table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }
        table tr:nth-child(even) {
            background: #f9fafb;
        }
        .stats-grid {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .stats-item {
            display: table-cell;
            width: 50%;
            padding: 10px;
        }
        .stats-box {
            border: 1px solid #e5e7eb;
            padding: 10px;
            border-radius: 5px;
        }
        .stats-box h4 {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 8px;
        }
        .stats-row {
            display: table;
            width: 100%;
            padding: 5px 0;
        }
        .stats-label {
            display: table-cell;
            color: #4b5563;
        }
        .stats-value {
            display: table-cell;
            text-align: right;
            font-weight: bold;
            color: #111827;
        }
        .growth-positive {
            color: #10b981;
        }
        .growth-negative {
            color: #ef4444;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
            padding: 10px 0;
            border-top: 1px solid #e5e7eb;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
@endsection

@section('content')
    <!-- Header -->
    <div class="report-header">
        <h1>🏥 Hospital Analytics Report</h1>
        <p>Comprehensive Performance & Revenue Analysis</p>
    </div>

    <!-- Date Range -->
    <div class="date-range">
        <strong>Report Period:</strong> 
        {{ $dateRange['start']->format('F d, Y') }} - {{ $dateRange['end']->format('F d, Y') }}
        @if($filterType === 'today')
            (Today)
        @elseif($filterType === 'month')
            (This Month)
        @elseif($filterType === 'year')
            (This Year)
        @else
            (Custom Range)
        @endif
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card">
            <div class="label">Total Appointments</div>
            <div class="value">{{ $appointmentStats['total'] }}</div>
            @if($growthStats['appointments'] != 0)
                <div class="sub-value {{ $growthStats['appointments'] > 0 ? 'growth-positive' : 'growth-negative' }}">
                    {{ $growthStats['appointments'] > 0 ? '↑' : '↓' }} {{ abs($growthStats['appointments']) }}%
                </div>
            @endif
        </div>
        <div class="summary-card">
            <div class="label">New Patients</div>
            <div class="value">{{ $patientStats['total'] }}</div>
            @if($growthStats['patients'] != 0)
                <div class="sub-value {{ $growthStats['patients'] > 0 ? 'growth-positive' : 'growth-negative' }}">
                    {{ $growthStats['patients'] > 0 ? '↑' : '↓' }} {{ abs($growthStats['patients']) }}%
                </div>
            @endif
        </div>
        <div class="summary-card">
            <div class="label">Patient Income</div>
            <div class="value">₹{{ number_format($revenueStats['patient_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['patient_count'] ?? 0 }} transactions</div>
        </div>
        <div class="summary-card">
            <div class="label">TX Appointment</div>
            <div class="value">₹{{ number_format($revenueStats['transplant_appointment_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['transplant_appointment_count'] ?? 0 }} tx</div>
        </div>
        <div class="summary-card">
            <div class="label">TX Services</div>
            <div class="value">₹{{ number_format($revenueStats['transplant_service_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['transplant_service_count'] ?? 0 }} tx</div>
        </div>
        <div class="summary-card">
            <div class="label">Lab Income</div>
            <div class="value">₹{{ number_format($revenueStats['lab_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['lab_count'] ?? 0 }} tests</div>
        </div>
        <div class="summary-card">
            <div class="label">Surgery Income</div>
            <div class="value">₹{{ number_format($revenueStats['surgery_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['surgery_count'] ?? 0 }} surgeries</div>
        </div>
        <div class="summary-card">
            <div class="label">Radiology Income</div>
            <div class="value">₹{{ number_format($revenueStats['radiology_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['radiology_count'] ?? 0 }} tests</div>
        </div>
        <div class="summary-card">
            <div class="label">Admission Income</div>
            <div class="value">₹{{ number_format($revenueStats['admission_revenue'] ?? 0, 2) }}</div>
            <div class="sub-value">{{ $revenueStats['admission_count'] ?? 0 }} payments</div>
        </div>
        <div class="summary-card">
            <div class="label">Total Revenue</div>
            <div class="value">₹{{ number_format($revenueStats['total_revenue'] ?? 0, 2) }}</div>
            @if($growthStats['revenue'] != 0)
                <div class="sub-value {{ $growthStats['revenue'] > 0 ? 'growth-positive' : 'growth-negative' }}">
                    {{ $growthStats['revenue'] > 0 ? '↑' : '↓' }} {{ abs($growthStats['revenue']) }}%
                </div>
            @endif
        </div>
    </div>

    <!-- Detailed Statistics -->
    <h2 class="section-title">📊 Appointment Statistics</h2>
    <div class="stats-grid">
        <div class="stats-item">
            <div class="stats-box">
                <h4>Appointments by Status</h4>
                <div class="stats-row">
                    <span class="stats-label">✅ Completed</span>
                    <span class="stats-value">{{ $appointmentStats['completed'] }}</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">⏳ Scheduled</span>
                    <span class="stats-value">{{ $appointmentStats['pending'] }}</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">❌ Cancelled</span>
                    <span class="stats-value">{{ $appointmentStats['cancelled'] }}</span>
                </div>
            </div>
        </div>
        <div class="stats-item">
            <div class="stats-box">
                <h4>Patient Demographics</h4>
                <div class="stats-row">
                    <span class="stats-label">👨 Male</span>
                    <span class="stats-value">{{ $patientStats['male'] }}</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">👩 Female</span>
                    <span class="stats-value">{{ $patientStats['female'] }}</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">⚧ Other</span>
                    <span class="stats-value">{{ $patientStats['other'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Breakdown -->
    <h2 class="section-title">💰 Revenue Breakdown</h2>
    <table>
        <thead>
            <tr>
                <th>Revenue Source</th>
                <th>Transactions</th>
                <th>Total Amount</th>
                <th>Percentage</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Patient Payments</td>
                <td>{{ $revenueStats['patient_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['patient_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['patient_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Transplant Appointment</td>
                <td>{{ $revenueStats['transplant_appointment_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['transplant_appointment_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['transplant_appointment_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Transplant Services</td>
                <td>{{ $revenueStats['transplant_service_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['transplant_service_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['transplant_service_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Lab Test Payments</td>
                <td>{{ $revenueStats['lab_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['lab_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['lab_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Surgery Payments</td>
                <td>{{ $revenueStats['surgery_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['surgery_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['surgery_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Radiology Payments</td>
                <td>{{ $revenueStats['radiology_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['radiology_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['radiology_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Admission Payments</td>
                <td>{{ $revenueStats['admission_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['admission_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['admission_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Emergency Payments</td>
                <td>{{ $revenueStats['emergency_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['emergency_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['emergency_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Pharmacy Income</td>
                <td>{{ $revenueStats['pharmacy_count'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['pharmacy_revenue'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['total_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['pharmacy_revenue'] ?? 0) / ($revenueStats['total_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr>
                <td>Pharmacy Profit</td>
                <td>-</td>
                <td>₹{{ number_format($revenueStats['pharmacy_profit'] ?? 0, 2) }}</td>
                <td>
                    @if(($revenueStats['pharmacy_revenue'] ?? 0) > 0)
                        {{ number_format((($revenueStats['pharmacy_profit'] ?? 0) / ($revenueStats['pharmacy_revenue'] ?? 1)) * 100, 1) }}%
                    @else
                        0%
                    @endif
                </td>
            </tr>
            <tr style="background: #dbeafe; font-weight: bold;">
                <td>Total Revenue</td>
                <td>{{ $revenueStats['total_transactions'] ?? 0 }}</td>
                <td>₹{{ number_format($revenueStats['total_revenue'] ?? 0, 2) }}</td>
                <td>100%</td>
            </tr>
        </tbody>
    </table>

    <!-- Performance Summary -->
    <h2 class="section-title">📈 Performance vs Previous Period</h2>
    <div class="stats-box">
        <div class="stats-row">
            <span class="stats-label">Appointments Growth</span>
            <span class="stats-value {{ $growthStats['appointments'] >= 0 ? 'growth-positive' : 'growth-negative' }}">
                {{ $growthStats['appointments'] > 0 ? '+' : '' }}{{ $growthStats['appointments'] }}%
            </span>
        </div>
        <div class="stats-row">
            <span class="stats-label">Patient Growth</span>
            <span class="stats-value {{ $growthStats['patients'] >= 0 ? 'growth-positive' : 'growth-negative' }}">
                {{ $growthStats['patients'] > 0 ? '+' : '' }}{{ $growthStats['patients'] }}%
            </span>
        </div>
        <div class="stats-row">
            <span class="stats-label">Revenue Growth</span>
            <span class="stats-value {{ $growthStats['revenue'] >= 0 ? 'growth-positive' : 'growth-negative' }}">
                {{ $growthStats['revenue'] > 0 ? '+' : '' }}{{ $growthStats['revenue'] }}%
            </span>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        Generated on {{ now()->format('F d, Y h:i A') }} | Hospital Management System | Confidential Report
    </div>
@endsection

@section('footer')
    <p>Generated on {{ now()->format('F d, Y h:i A') }} | Hospital Management System | Confidential Report</p>
@endsection







