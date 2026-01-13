@extends('layouts.pdf')

@section('title', 'Monthly Revenue Breakdown - ' . $year)

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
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
            font-size: 11px;
            opacity: 0.9;
        }
        .summary-section {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .summary-section h2 {
            font-size: 14px;
            margin-bottom: 10px;
            color: #1f2937;
        }
        .summary-grid {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        .summary-item {
            display: table-cell;
            width: 11.11%;
            padding: 8px;
            text-align: center;
            background: white;
            border: 1px solid #e5e7eb;
        }
        .summary-item .label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .summary-item .value {
            font-size: 16px;
            font-weight: bold;
            color: #111827;
        }
        .summary-item .sub-value {
            font-size: 8px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #1f2937;
            margin: 20px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #3b82f6;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table th {
            background: #3b82f6;
            color: white;
            padding: 8px 6px;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
        }
        table td {
            padding: 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
            text-align: center;
        }
        table tr:nth-child(even) {
            background: #f9fafb;
        }
        table tr.total-row {
            background: #dbeafe;
            font-weight: bold;
        }
        .text-right {
            text-align: right !important;
        }
        .text-left {
            text-align: left !important;
        }
        .text-purple {
            color: #9333ea;
        }
        .text-orange {
            color: #ea580c;
        }
        .text-green {
            color: #16a34a;
        }
        .text-pink {
            color: #db2777;
        }
        .text-teal {
            color: #0d9488;
        }
        .text-indigo {
            color: #6366f1;
        }
        .text-red {
            color: #dc2626;
        }
        .text-emerald {
            color: #10b981;
        }
        .text-lime {
            color: #84cc16;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #9ca3af;
            padding: 8px 0;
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
        <h1>📅 Monthly Revenue Breakdown</h1>
        <p>Detailed Patient, Lab, Surgery, Radiology, and Admission Revenue Report for {{ $year }}</p>
        @if($month)
            <p style="font-size: 11px; margin-top: 5px;">
                {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }} - Daily Breakdown
            </p>
        @endif
    </div>

    <!-- Yearly Summary -->
    <div class="summary-section">
        <h2>📊 {{ $month ? \Carbon\Carbon::create($year, $month, 1)->format('F Y') . ' Summary' : 'Year ' . $year . ' Summary' }}</h2>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Patient Revenue</div>
                @if($month)
                    @php
                        $selectedMonthData = collect($monthlyData)->firstWhere('month', $month);
                        $displayPatientRevenue = $selectedMonthData['patient_revenue'];
                        $displayPatientCount = $selectedMonthData['patient_count'];
                    @endphp
                    <div class="value">₹{{ number_format($displayPatientRevenue, 2) }}</div>
                    <div class="sub-value">{{ $displayPatientCount }} patients</div>
                @else
                    <div class="value">₹{{ number_format($yearlyPatientRevenue, 2) }}</div>
                    <div class="sub-value">{{ $yearlyPatientCount }} patients</div>
                @endif
            </div>
            <div class="summary-item">
                <div class="label">Lab Revenue</div>
                @if($month)
                    @php
                        $displayLabRevenue = $selectedMonthData['lab_revenue'];
                        $displayLabCount = $selectedMonthData['lab_count'];
                        $displaySurgeryRevenue = $selectedMonthData['surgery_revenue'];
                        $displaySurgeryCount = $selectedMonthData['surgery_count'];
                        $displayRadiologyRevenue = $selectedMonthData['radiology_revenue'];
                        $displayRadiologyCount = $selectedMonthData['radiology_count'];
                        $displayEmergencyRevenue = $selectedMonthData['emergency_revenue'] ?? 0;
                        $displayEmergencyCount = $selectedMonthData['emergency_count'] ?? 0;
                        $displayPharmacyRevenue = $selectedMonthData['pharmacy_revenue'] ?? 0;
                        $displayPharmacyCount = $selectedMonthData['pharmacy_count'] ?? 0;
                        $displayPharmacyProfit = $selectedMonthData['pharmacy_profit'] ?? 0;
                    @endphp
                    <div class="value">₹{{ number_format($displayLabRevenue, 2) }}</div>
                    <div class="sub-value">{{ $displayLabCount }} tests</div>
                @else
                    <div class="value">₹{{ number_format($yearlyLabRevenue, 2) }}</div>
                    <div class="sub-value">{{ $yearlyLabCount }} tests</div>
                @endif
            </div>
            <div class="summary-item">
                <div class="label">Surgery Revenue</div>
                @if($month)
                    <div class="value">₹{{ number_format($displaySurgeryRevenue, 2) }}</div>
                    <div class="sub-value">{{ $displaySurgeryCount }} surgeries</div>
                @else
                    <div class="value">₹{{ number_format($yearlySurgeryRevenue, 2) }}</div>
                    <div class="sub-value">{{ $yearlySurgeryCount }} surgeries</div>
                @endif
            </div>
            <div class="summary-item">
                <div class="label">Radiology Revenue</div>
                @if($month)
                    <div class="value">₹{{ number_format($displayRadiologyRevenue, 2) }}</div>
                    <div class="sub-value">{{ $displayRadiologyCount }} tests</div>
                @else
                    <div class="value">₹{{ number_format($yearlyRadiologyRevenue, 2) }}</div>
                    <div class="sub-value">{{ $yearlyRadiologyCount }} tests</div>
                @endif
            </div>
            <div class="summary-item">
                <div class="label">Admission Revenue</div>
                @if($month)
                    @php
                        $displayAdmissionRevenue = $selectedMonthData['admission_revenue'] ?? 0;
                        $displayAdmissionCount = $selectedMonthData['admission_count'] ?? 0;
                    @endphp
                    <div class="value">₹{{ number_format($displayAdmissionRevenue, 2) }}</div>
                    <div class="sub-value">{{ $displayAdmissionCount }} payments</div>
                @else
                    <div class="value">₹{{ number_format($yearlyAdmissionRevenue ?? 0, 2) }}</div>
                    <div class="sub-value">{{ $yearlyAdmissionCount ?? 0 }} payments</div>
                @endif
            </div>
            <div class="summary-item">
                <div class="label">Total Revenue</div>
                @if($month)
                    @php
                        $displayTotal = $selectedMonthData['total_revenue'];
                    @endphp
                    <div class="value">₹{{ number_format($displayTotal, 2) }}</div>
                @else
                    <div class="value">₹{{ number_format($yearlyTotal, 2) }}</div>
                @endif
                <div class="sub-value">Combined Income</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Transactions</div>
                @if($month)
                    <div class="value">{{ $displayPatientCount + $displayLabCount + $displaySurgeryCount + $displayRadiologyCount + $displayAdmissionCount }}</div>
                @else
                    <div class="value">{{ $yearlyPatientCount + $yearlyLabCount + $yearlySurgeryCount + $yearlyRadiologyCount + ($yearlyAdmissionCount ?? 0) }}</div>
                @endif
                <div class="sub-value">All sources</div>
            </div>
        </div>
    </div>

    @if($month && !empty($dailyData))
        <!-- Daily Breakdown -->
        <h2 class="section-title">📆 Daily Breakdown - {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Patient Rev</th>
                    <th>Pat</th>
                    <th>Lab Rev</th>
                    <th>Lab</th>
                    <th>Surgery Rev</th>
                    <th>Surg</th>
                    <th>Radiology Rev</th>
                    <th>Rad</th>
                    <th>Admission Rev</th>
                    <th>Adm</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @php $totalDailyRevenue = 0; @endphp
                @foreach($dailyData as $day)
                    @php $totalDailyRevenue += $day['total_revenue']; @endphp
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</td>
                        <td>{{ $day['day_name'] }}</td>
                        <td class="text-purple">₹{{ number_format($day['patient_revenue'], 2) }}</td>
                        <td>{{ $day['patient_count'] }}</td>
                        <td class="text-orange">₹{{ number_format($day['lab_revenue'], 2) }}</td>
                        <td>{{ $day['lab_count'] }}</td>
                        <td class="text-pink">₹{{ number_format($day['surgery_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $day['surgery_count'] ?? 0 }}</td>
                        <td class="text-teal">₹{{ number_format($day['radiology_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $day['radiology_count'] ?? 0 }}</td>
                        <td class="text-indigo">₹{{ number_format($day['admission_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $day['admission_count'] ?? 0 }}</td>
                        <td class="text-green"><strong>₹{{ number_format($day['total_revenue'], 2) }}</strong></td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">MONTH TOTAL</td>
                    <td class="text-purple">₹{{ number_format($displayPatientRevenue, 2) }}</td>
                    <td>{{ $displayPatientCount }}</td>
                    <td class="text-orange">₹{{ number_format($displayLabRevenue, 2) }}</td>
                    <td>{{ $displayLabCount }}</td>
                    <td class="text-pink">₹{{ number_format($displaySurgeryRevenue, 2) }}</td>
                    <td>{{ $displaySurgeryCount }}</td>
                    <td class="text-teal">₹{{ number_format($displayRadiologyRevenue, 2) }}</td>
                    <td>{{ $displayRadiologyCount }}</td>
                    <td class="text-indigo">₹{{ number_format($displayAdmissionRevenue, 2) }}</td>
                    <td>{{ $displayAdmissionCount }}</td>
                    <td class="text-green">₹{{ number_format($displayTotal, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <!-- Monthly Summary Table -->
        <h2 class="section-title">📊 Monthly Summary - {{ $year }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Patient Rev</th>
                    <th>Pat</th>
                    <th>Lab Rev</th>
                    <th>Lab</th>
                    <th>Surgery Rev</th>
                    <th>Surg</th>
                    <th>Radiology Rev</th>
                    <th>Rad</th>
                    <th>Admission Rev</th>
                    <th>Adm</th>
                    <th>Emergency Rev</th>
                    <th>Emer</th>
                    <th>Pharmacy Rev</th>
                    <th>Pharm</th>
                    <th>Pharmacy Profit</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyData as $data)
                    <tr>
                        <td class="text-left">{{ $data['month_name'] }} {{ $year }}</td>
                        <td class="text-purple">₹{{ number_format($data['patient_revenue'], 2) }}</td>
                        <td>{{ $data['patient_count'] }}</td>
                        <td class="text-orange">₹{{ number_format($data['lab_revenue'], 2) }}</td>
                        <td>{{ $data['lab_count'] }}</td>
                        <td class="text-pink">₹{{ number_format($data['surgery_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $data['surgery_count'] ?? 0 }}</td>
                        <td class="text-teal">₹{{ number_format($data['radiology_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $data['radiology_count'] ?? 0 }}</td>
                        <td class="text-indigo">₹{{ number_format($data['admission_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $data['admission_count'] ?? 0 }}</td>
                        <td class="text-red">₹{{ number_format($data['emergency_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $data['emergency_count'] ?? 0 }}</td>
                        <td class="text-emerald">₹{{ number_format($data['pharmacy_revenue'] ?? 0, 2) }}</td>
                        <td>{{ $data['pharmacy_count'] ?? 0 }}</td>
                        <td class="text-lime">₹{{ number_format($data['pharmacy_profit'] ?? 0, 2) }}</td>
                        <td class="text-green"><strong>₹{{ number_format($data['total_revenue'], 2) }}</strong></td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td class="text-left">YEAR {{ $year }} TOTAL</td>
                    <td class="text-purple">₹{{ number_format($yearlyPatientRevenue, 2) }}</td>
                    <td>{{ $yearlyPatientCount }}</td>
                    <td class="text-orange">₹{{ number_format($yearlyLabRevenue, 2) }}</td>
                    <td>{{ $yearlyLabCount }}</td>
                    <td class="text-pink">₹{{ number_format($yearlySurgeryRevenue, 2) }}</td>
                    <td>{{ $yearlySurgeryCount }}</td>
                    <td class="text-teal">₹{{ number_format($yearlyRadiologyRevenue, 2) }}</td>
                    <td>{{ $yearlyRadiologyCount }}</td>
                    <td class="text-indigo">₹{{ number_format($yearlyAdmissionRevenue ?? 0, 2) }}</td>
                    <td>{{ $yearlyAdmissionCount ?? 0 }}</td>
                    <td class="text-red">₹{{ number_format($yearlyEmergencyRevenue ?? 0, 2) }}</td>
                    <td>{{ $yearlyEmergencyCount ?? 0 }}</td>
                    <td class="text-emerald">₹{{ number_format($yearlyPharmacyRevenue ?? 0, 2) }}</td>
                    <td>{{ $yearlyPharmacyCount ?? 0 }}</td>
                    <td class="text-lime">₹{{ number_format($yearlyPharmacyProfit ?? 0, 2) }}</td>
                    <td class="text-green">₹{{ number_format($yearlyTotal, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

@endsection

@section('footer')
    <p>Generated on {{ now()->format('F d, Y h:i A') }} | Hospital Management System | Confidential Financial Report</p>
@endsection







